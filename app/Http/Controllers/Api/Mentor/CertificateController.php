<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CertificateScore;
use App\Models\Intern;
use App\Models\Mentor;
use App\Models\MicroSkill;
use App\Models\MicroSkillSubmission;
use App\Services\CertificatePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sertifikat dan nilai akhir anak bimbingan, setara Mentor\CertificateController di web.
 * Mentor hanya bisa mengelola sertifikat peserta bimbingannya sendiri, dan sertifikat
 * tidak bisa diubah lagi mulai tanggal terbitnya.
 */
class CertificateController extends MentorApiController
{
    /** Komponen nilai yang diisi mentor (0-100). Micro skill dihitung otomatis. */
    private const SCORE_FIELDS = [
        'discipline_attendance',
        'responsibility',
        'teamwork_communication',
        'technical_skill',
        'work_ethic',
        'initiative_creativity',
    ];

    public function index(Request $request)
    {
        $mentor = $this->mentor($request);

        $validated = $request->validate([
            'intern_id' => ['nullable', 'integer'],
        ]);

        $certificates = Certificate::with(['intern', 'score'])
            ->whereIn('intern_id', $this->internIds($mentor)->all() ?: [0])
            ->when($validated['intern_id'] ?? null, fn ($q, $id) => $q->where('intern_id', $id))
            ->latest()
            ->paginate(20);

        // Anak bimbingan yang belum punya sertifikat (untuk tombol "Buat sertifikat").
        $withoutCertificate = $mentor->interns()
            ->whereDoesntHave('certificate')
            ->orderByDesc('is_active')
            ->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'))
            ->get()
            ->map(fn ($i) => $this->internBrief($i))
            ->values();

        return response()->json([
            'success' => true,
            'data' => collect($certificates->items())->map(fn ($c) => $this->present($c))->values(),
            'meta' => $this->meta($certificates),
            'interns_without_certificate' => $withoutCertificate,
        ]);
    }

    /**
     * Data untuk form buat/ubah sertifikat seorang peserta: persentase kehadiran,
     * jumlah micro skill disetujui, dan sertifikat yang sudah ada (mode edit).
     */
    public function form(Request $request)
    {
        $mentor = $this->mentor($request);

        $validated = $request->validate([
            'intern_id' => ['required', 'integer'],
        ]);

        $intern = $this->ownIntern($mentor, $validated['intern_id']);
        $intern->load('certificate.score');

        $totalAttendance = Attendance::where('intern_id', $intern->id)->count();
        $totalPresent = Attendance::where('intern_id', $intern->id)->where('status', 'hadir')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'intern' => $this->internBrief($intern),
                'mode' => $intern->certificate ? 'edit' : 'create',
                'attendance_percentage' => $totalAttendance > 0 ? (int) round($totalPresent / $totalAttendance * 100) : 0,
                'micro_skill_completed' => $this->approvedMicroSkills($intern->id),
                'micro_skill_total' => MicroSkill::count(),
                'certificate' => $intern->certificate ? $this->present($intern->certificate) : null,
                'score_fields' => self::SCORE_FIELDS,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $mentor = $this->mentor($request);

        $validated = $request->validate([
            'intern_id' => ['required', 'integer'],
            'issue_date' => ['required', 'date'],
        ] + $this->scoreRules());

        $intern = $this->ownIntern($mentor, $validated['intern_id']);

        if (Certificate::where('intern_id', $intern->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta ini sudah memiliki sertifikat. Gunakan endpoint ubah.',
            ], 422);
        }

        $certificate = DB::transaction(function () use ($intern, $validated) {
            $certificate = Certificate::create([
                'intern_id' => $intern->id,
                'certificate_number' => $this->generateCertificateNumber(),
                'issue_date' => $validated['issue_date'],
            ]);

            CertificateScore::create(['certificate_id' => $certificate->id]
                + collect($validated)->only(self::SCORE_FIELDS)->all()
                + ['micro_skill' => $this->approvedMicroSkills($intern->id)]);

            return $certificate;
        });

        return response()->json([
            'success' => true,
            'message' => 'Sertifikat berhasil dibuat.',
            'data' => $this->present($certificate->fresh(['intern', 'score'])),
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $mentor = $this->mentor($request);

        return response()->json([
            'success' => true,
            'data' => $this->present($this->ownCertificate($mentor, $id)),
        ]);
    }

    public function update(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $certificate = $this->ownCertificate($mentor, $id);

        if (!$this->isEditable($certificate)) {
            return response()->json([
                'success' => false,
                'message' => 'Sertifikat tidak dapat diubah karena sudah diterbitkan.',
            ], 422);
        }

        $validated = $request->validate([
            'issue_date' => ['required', 'date'],
        ] + $this->scoreRules());

        DB::transaction(function () use ($certificate, $validated) {
            $certificate->update(['issue_date' => $validated['issue_date']]);

            CertificateScore::updateOrCreate(
                ['certificate_id' => $certificate->id],
                collect($validated)->only(self::SCORE_FIELDS)->all()
                    + ['micro_skill' => $this->approvedMicroSkills($certificate->intern_id)]
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Nilai sertifikat berhasil diperbarui.',
            'data' => $this->present($certificate->fresh(['intern', 'score'])),
        ]);
    }

    /** PDF sertifikat (application/pdf). Mentor boleh mencetak kapan saja, sama dengan web. */
    public function download(Request $request, $id, CertificatePdfService $pdf)
    {
        $mentor = $this->mentor($request);
        $certificate = $this->ownCertificate($mentor, $id);

        return $pdf->response($certificate)
            ->header('Content-Disposition', 'inline; filename="Sertifikat-' . $certificate->certificate_number . '.pdf"');
    }

    // ── Helper ──────────────────────────────────────────────────────────

    private function scoreRules(): array
    {
        return collect(self::SCORE_FIELDS)
            ->mapWithKeys(fn ($f) => [$f => ['required', 'integer', 'min:0', 'max:100']])
            ->all();
    }

    private function ownCertificate(Mentor $mentor, $id): Certificate
    {
        return Certificate::with(['intern', 'score'])
            ->whereKey($id)
            ->whereIn('intern_id', $this->internIds($mentor)->all() ?: [0])
            ->firstOr(fn () => $this->notFound('Sertifikat tidak ditemukan.'));
    }

    private function approvedMicroSkills(int $internId): int
    {
        return MicroSkillSubmission::where('intern_id', $internId)->where('status', 'approved')->count();
    }

    /** Bisa diubah hanya sebelum tanggal terbit (sama dengan web). */
    private function isEditable(Certificate $certificate): bool
    {
        return now()->startOfDay()->lessThan($certificate->issue_date->copy()->startOfDay());
    }

    /** Sama dengan web: CERT-{tahun}-{urutan 4 digit}. */
    private function generateCertificateNumber(): string
    {
        return 'CERT-' . date('Y') . '-' . str_pad(Certificate::count() + 1, 4, '0', STR_PAD_LEFT);
    }

    private function present(Certificate $certificate): array
    {
        $certificate->loadMissing(['intern', 'score']);
        $score = $certificate->score;

        return [
            'id' => $certificate->id,
            'certificate_number' => $certificate->certificate_number,
            'issue_date' => $certificate->issue_date?->toDateString(),
            'is_released' => !$this->isEditable($certificate),
            'is_editable' => $this->isEditable($certificate),
            'score' => $score ? collect(self::SCORE_FIELDS)
                ->mapWithKeys(fn ($f) => [$f => $score->{$f}])
                ->all() + ['micro_skill' => $score->micro_skill, 'average' => $score->average] : null,
            'download_url' => url('api/mentor/certificates/' . $certificate->id . '/download'),
            'intern' => $this->internBrief($certificate->intern),
            'created_at' => $certificate->created_at,
        ];
    }
}
