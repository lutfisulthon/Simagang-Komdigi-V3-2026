<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Models\FinalReport;
use App\Models\Mentor;
use App\Services\MagangNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Laporan akhir anak bimbingan: lihat, unduh berkas, beri nilai. Setara Mentor\ReportController di web. */
class ReportController extends MentorApiController
{
    public function index(Request $request)
    {
        $mentor = $this->mentor($request);

        $validated = $request->validate([
            'intern_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:30'],
            'needs_revision' => ['nullable', 'boolean'],
        ]);

        $query = FinalReport::query()
            ->with('intern')
            ->whereIn('intern_id', $this->internIds($mentor)->all() ?: [0]);

        if (!empty($validated['intern_id'])) {
            $query->where('intern_id', $validated['intern_id']);
        }
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (array_key_exists('needs_revision', $validated) && $validated['needs_revision'] !== null) {
            $query->where('needs_revision', (bool) $validated['needs_revision']);
        }

        $reports = $query->orderByDesc('created_at')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($reports->items())->map(fn ($r) => [
                'id' => $r->id,
                'status' => $r->status,
                'score' => $r->score,
                'grade' => $r->grade,
                'needs_revision' => (bool) $r->needs_revision,
                'file_name' => $r->file_name,
                'submitted_at' => $r->submitted_at,
                'created_at' => $r->created_at,
                'intern' => $this->internBrief($r->intern),
            ])->values(),
            'meta' => $this->meta($reports),
            'interns' => $this->internOptions($mentor),
        ]);
    }

    public function show(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $report = $this->ownReport($mentor, $id);

        return response()->json([
            'success' => true,
            'data' => $this->presentDetail($report),
        ]);
    }

    public function grade(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $report = $this->ownReport($mentor, $id);

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'mentor_note' => ['nullable', 'string', 'max:5000'],
        ]);

        // Konversi nilai sama dengan web.
        $score = (int) $validated['score'];
        $grade = $score >= 85 ? 'A' : ($score >= 70 ? 'B' : 'C');

        $report->update([
            'score' => $score,
            'grade' => $grade,
            'admin_note' => $validated['mentor_note'] ?? null,
            'status' => 'approved',
            'needs_revision' => false,
        ]);
        app(MagangNotifier::class)->laporanDiperiksa($report);

        return response()->json([
            'success' => true,
            'message' => 'Nilai berhasil diberikan: ' . $grade . ' (Score: ' . $score . ')',
            'data' => $this->presentDetail($report->fresh()),
        ]);
    }

    /**
     * Unduh berkas laporan / proyek. ?path= harus salah satu berkas milik laporan
     * ini (file_path, project_file, atau project_files[].path).
     */
    public function download(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $report = $this->ownReport($mentor, $id);

        $path = ltrim(str_replace('\\', '/', (string) $request->query('path', '')), '/');

        if ($path === '' || Str::contains($path, '..') || !in_array($path, $this->filePaths($report), true)) {
            $this->notFound('Berkas tidak ditemukan.');
        }

        foreach (['app/private/', 'app/public/'] as $base) {
            $fullPath = storage_path($base . $path);
            if (is_file($fullPath)) {
                $name = $path === $report->file_path && $report->file_name ? $report->file_name : basename($path);

                return response()->download($fullPath, $name);
            }
        }

        $this->notFound('Berkas tidak ditemukan.');
    }

    private function ownReport(Mentor $mentor, $id): FinalReport
    {
        return FinalReport::whereKey($id)
            ->whereIn('intern_id', $this->internIds($mentor)->all() ?: [0])
            ->firstOr(fn () => $this->notFound('Laporan tidak ditemukan.'));
    }

    /** Semua path berkas yang tercatat pada laporan. */
    private function filePaths(FinalReport $report): array
    {
        $paths = array_filter([$report->file_path, $report->project_file]);

        foreach ((array) ($report->project_files ?? []) as $file) {
            if ($p = data_get($file, 'path')) {
                $paths[] = $p;
            }
        }

        return array_values(array_unique($paths));
    }

    private function presentDetail(FinalReport $report): array
    {
        $report->loadMissing('intern');

        $projectFiles = collect((array) ($report->project_files ?? []))
            ->filter(fn ($f) => data_get($f, 'path'))
            ->map(fn ($f) => [
                'path' => data_get($f, 'path'),
                'name' => data_get($f, 'name') ?? data_get($f, 'original_name') ?? basename(data_get($f, 'path')),
            ])->values();

        if ($projectFiles->isEmpty() && $report->project_file) {
            $projectFiles = collect([[
                'path' => $report->project_file,
                'name' => $report->project_file_name ?? basename($report->project_file),
            ]]);
        }

        $projectLinks = collect((array) ($report->project_links ?? []))->filter()->values();
        if ($projectLinks->isEmpty() && $report->project_link) {
            $projectLinks = collect([$report->project_link]);
        }

        return [
            'id' => $report->id,
            'status' => $report->status,
            'score' => $report->score,
            'grade' => $report->grade,
            'needs_revision' => (bool) $report->needs_revision,
            'mentor_note' => $report->admin_note,
            'submitted_at' => $report->submitted_at,
            'created_at' => $report->created_at,
            'file' => $report->file_path ? [
                'path' => $report->file_path,
                'name' => $report->file_name ?? basename($report->file_path),
            ] : null,
            'project_files' => $projectFiles,
            'project_links' => $projectLinks,
            'activities' => $report->activities ?? [],
            'intern' => $this->internBrief($report->intern),
        ];
    }
}
