<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesIntern;
use App\Http\Controllers\Controller;
use App\Models\FinalReport;
use App\Models\Intern;
use App\Models\Testimonial;
use App\Support\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Laporan akhir peserta magang (API mobile): lihat, upload, revisi, testimoni,
 * dan unduh berkas sendiri. Aturannya sama dengan Intern\ReportController di web.
 */
class ReportController extends Controller
{
    use ResolvesIntern;

    /** Domain yang diizinkan untuk link project (sama dengan web). */
    private const ALLOWED_LINK_DOMAINS = [
        'github.com',
        'github.io',
        'drive.google.com',
        'youtube.com',
        'youtu.be',
        'canva.com',
        'tableau.com',
    ];

    public function index(Request $request)
    {
        $intern = $this->currentIntern($request);
        $report = FinalReport::where('intern_id', $intern->id)->latest('id')->first();

        return response()->json([
            'success' => true,
            'data' => $report ? $this->present($report) : null,
            'can_submit' => $report === null,
            'can_update' => $report ? $this->canUpdate($report) : false,
            'allowed_link_domains' => self::ALLOWED_LINK_DOMAINS,
        ]);
    }

    public function store(Request $request)
    {
        $intern = $this->currentIntern($request);

        if (FinalReport::where('intern_id', $intern->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Anda sudah mengupload laporan akhir.'], 422);
        }

        $request->validate($this->rules(true));

        if ($error = $this->invalidLinkMessage($request)) {
            return response()->json(['success' => false, 'message' => $error, 'errors' => ['project_links' => [$error]]], 422);
        }

        $file = $this->storeReportFile($request->file('file'));
        if (!$file) {
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan file laporan.'], 500);
        }

        $projectFiles = $this->storeProjectFiles((array) $request->file('project_files', []), []);

        $report = FinalReport::create([
            'intern_id' => $intern->id,
            'file_path' => $file['path'],
            'file_name' => $file['name'],
            'project_file' => $projectFiles[0]['path'] ?? null,
            'project_file_name' => $projectFiles[0]['name'] ?? null,
            'project_files' => $projectFiles ?: null,
            'project_link' => null,
            'project_links' => $this->links($request),
            'activities' => $request->input('activities'),
            'include_task_recap' => $request->boolean('include_task_recap', true),
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan akhir berhasil diupload.',
            'data' => $this->present($report),
        ], 201);
    }

    /** POST (bukan PUT) karena memakai multipart/form-data. */
    public function update(Request $request, $id)
    {
        $intern = $this->currentIntern($request);
        $report = $this->ownReport($intern, $id);

        if (!$this->canUpdate($report)) {
            return response()->json([
                'success' => false,
                'message' => 'Laporan yang sudah disetujui dan tidak perlu revisi tidak dapat diubah.',
            ], 422);
        }

        $request->validate($this->rules(false));

        if ($error = $this->invalidLinkMessage($request)) {
            return response()->json(['success' => false, 'message' => $error, 'errors' => ['project_links' => [$error]]], 422);
        }

        $filePath = $report->file_path;
        $fileName = $report->file_name;

        if ($request->hasFile('file')) {
            $file = $this->storeReportFile($request->file('file'));
            if (!$file) {
                return response()->json(['success' => false, 'message' => 'Gagal menyimpan file laporan.'], 500);
            }
            $this->deleteStoredFile($report->file_path);
            $filePath = $file['path'];
            $fileName = $file['name'];
        }

        // Berkas project lama dipertahankan; unggahan baru ditambahkan sampai maksimal 3 (sama dengan web).
        $projectFiles = is_array($report->project_files) ? array_values($report->project_files) : [];
        if ($report->project_file && empty($projectFiles)) {
            $projectFiles[] = ['path' => $report->project_file, 'name' => $report->project_file_name];
        }
        $projectFiles = $this->storeProjectFiles((array) $request->file('project_files', []), $projectFiles);

        $report->update([
            'file_path' => $filePath,
            'file_name' => $fileName,
            'project_file' => $projectFiles[0]['path'] ?? null,
            'project_file_name' => $projectFiles[0]['name'] ?? null,
            'project_files' => $projectFiles ?: null,
            'project_link' => null,
            'project_links' => $this->links($request),
            'activities' => $request->input('activities'),
            'include_task_recap' => $request->boolean('include_task_recap', true),
            'status' => 'pending',
            'needs_revision' => false,
            'submitted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan akhir berhasil diperbarui.',
            'data' => $this->present($report->fresh()),
        ]);
    }

    /** Hapus satu berkas project dari laporan (selama laporan masih boleh diubah). */
    public function destroyProjectFile(Request $request, $id)
    {
        $intern = $this->currentIntern($request);
        $report = $this->ownReport($intern, $id);

        if (!$this->canUpdate($report)) {
            return response()->json(['success' => false, 'message' => 'Laporan tidak dapat diubah.'], 422);
        }

        $path = $this->cleanPath((string) $request->input('path', ''));
        $projectFiles = collect((array) ($report->project_files ?? []))->values();

        if ($path === '' || !$projectFiles->contains(fn ($f) => data_get($f, 'path') === $path)) {
            return response()->json(['success' => false, 'message' => 'Berkas tidak ditemukan.'], 404);
        }

        $this->deleteStoredFile($path);
        $remaining = $projectFiles->reject(fn ($f) => data_get($f, 'path') === $path)->values()->all();

        $report->update([
            'project_files' => $remaining ?: null,
            'project_file' => $remaining[0]['path'] ?? null,
            'project_file_name' => $remaining[0]['name'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Berkas project berhasil dihapus.',
            'data' => $this->present($report->fresh()),
        ]);
    }

    public function storeTestimonial(Request $request, $id)
    {
        $intern = $this->currentIntern($request);
        $report = $this->ownReport($intern, $id);

        if (!$report->submitted_at) {
            return response()->json(['success' => false, 'message' => 'Laporan harus disubmit terlebih dahulu.'], 422);
        }

        $validated = $request->validate([
            'testimony' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        $testimonial = Testimonial::where('final_report_id', $report->id)->first();

        if ($testimonial) {
            $testimonial->update(['testimony' => $validated['testimony']]);
            $message = 'Testimoni berhasil diperbarui.';
        } else {
            $testimonial = Testimonial::create([
                'final_report_id' => $report->id,
                'intern_id' => $report->intern_id,
                'testimony' => $validated['testimony'],
            ]);
            $message = 'Testimoni berhasil disimpan.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'id' => $testimonial->id,
                'testimony' => $testimonial->testimony,
                'updated_at' => $testimonial->updated_at,
            ],
        ]);
    }

    /** Unduh berkas laporan sendiri. ?path= harus salah satu berkas yang tercatat di laporan. */
    public function download(Request $request, $id)
    {
        $intern = $this->currentIntern($request);
        $report = $this->ownReport($intern, $id);

        $path = $this->cleanPath((string) $request->query('path', $report->file_path ?? ''));

        if ($path === '' || !in_array($path, $this->filePaths($report), true)) {
            return response()->json(['success' => false, 'message' => 'Berkas tidak ditemukan.'], 404);
        }

        foreach (['app/private/', 'app/public/'] as $base) {
            $fullPath = storage_path($base . $path);
            if (is_file($fullPath)) {
                $name = $path === $report->file_path && $report->file_name ? $report->file_name : basename($path);

                return response()->download($fullPath, $name);
            }
        }

        return response()->json(['success' => false, 'message' => 'Berkas tidak ditemukan.'], 404);
    }

    // ── Helper ──────────────────────────────────────────────────────────

    private function rules(bool $fileRequired): array
    {
        return [
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'project_files' => ['nullable', 'array', 'max:3'],
            'project_files.*' => ['file', 'mimes:zip,rar,7z,tar,gz', 'max:102400'],
            'project_links' => ['nullable', 'array', 'max:3'],
            'project_links.*' => ['nullable', 'url', 'max:1024'],
            'activities' => ['nullable', 'array'],
            'activities.*.description' => ['nullable', 'string', 'max:2000'],
            'include_task_recap' => ['nullable', 'boolean'],
        ];
    }

    private function canUpdate(FinalReport $report): bool
    {
        return !($report->status === 'approved' && !$report->needs_revision);
    }

    private function ownReport(Intern $intern, $id): FinalReport
    {
        $report = FinalReport::whereKey($id)->where('intern_id', $intern->id)->first();

        if (!$report) {
            abort(response()->json(['success' => false, 'message' => 'Laporan tidak ditemukan.'], 404));
        }

        return $report;
    }

    private function links(Request $request): array
    {
        return array_values(array_filter(array_map(
            fn ($l) => is_string($l) ? trim($l) : null,
            (array) $request->input('project_links', [])
        )));
    }

    private function invalidLinkMessage(Request $request): ?string
    {
        foreach ($this->links($request) as $link) {
            $host = strtolower((string) parse_url($link, PHP_URL_HOST));
            $allowed = collect(self::ALLOWED_LINK_DOMAINS)
                ->contains(fn ($d) => $host === $d || str_ends_with($host, '.' . $d));

            if (!$allowed) {
                return 'Link project hanya boleh dari: ' . implode(', ', self::ALLOWED_LINK_DOMAINS) . '.';
            }
        }

        return null;
    }

    /** @return array{path: string, name: string}|null */
    private function storeReportFile(UploadedFile $file): ?array
    {
        if (!$file->isValid()) {
            return null;
        }

        $extension = SafeUpload::extension($file, SafeUpload::DOCUMENT, 'pdf');
        $filename = 'report_' . time() . '_' . uniqid() . '.' . $extension;
        $originalName = $file->getClientOriginalName();

        return $this->moveTo($file, 'final-reports', $filename)
            ? ['path' => 'final-reports/' . $filename, 'name' => $originalName]
            : null;
    }

    /** Tambahkan berkas project baru ke daftar yang ada, maksimal 3. */
    private function storeProjectFiles(array $uploads, array $existing): array
    {
        foreach ($uploads as $file) {
            if (count($existing) >= 3) {
                break;
            }
            if (!$file instanceof UploadedFile || !$file->isValid()) {
                continue;
            }

            $extension = SafeUpload::extension($file, SafeUpload::ARCHIVE, 'zip');
            $filename = 'project_' . time() . '_' . uniqid() . '.' . $extension;
            $originalName = $file->getClientOriginalName();

            if ($this->moveTo($file, 'projects', $filename)) {
                $existing[] = ['path' => 'projects/' . $filename, 'name' => $originalName];
            }
        }

        return array_values($existing);
    }

    private function moveTo(UploadedFile $file, string $folder, string $filename): bool
    {
        $destination = storage_path('app/private/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        try {
            $file->move($destination, $filename);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return is_file($destination . DIRECTORY_SEPARATOR . $filename);
    }

    private function deleteStoredFile(?string $path): void
    {
        $path = $this->cleanPath((string) $path);
        if ($path === '') {
            return;
        }

        foreach (['app/private/', 'app/public/'] as $base) {
            $full = storage_path($base . $path);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }

    private function cleanPath(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        return Str::contains($path, '..') ? '' : $path;
    }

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

    private function present(FinalReport $report): array
    {
        $report->loadMissing('testimonial');
        $downloadUrl = fn (string $path) => url('api/report/' . $report->id . '/download') . '?path=' . rawurlencode($path);

        $projectFiles = collect((array) ($report->project_files ?? []))
            ->filter(fn ($f) => data_get($f, 'path'))
            ->map(fn ($f) => [
                'path' => data_get($f, 'path'),
                'name' => data_get($f, 'name') ?? basename(data_get($f, 'path')),
                'download_url' => $downloadUrl(data_get($f, 'path')),
            ])->values();

        if ($projectFiles->isEmpty() && $report->project_file) {
            $projectFiles = collect([[
                'path' => $report->project_file,
                'name' => $report->project_file_name ?? basename($report->project_file),
                'download_url' => $downloadUrl($report->project_file),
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
            'include_task_recap' => (bool) ($report->include_task_recap ?? true),
            'submitted_at' => $report->submitted_at,
            'created_at' => $report->created_at,
            'updated_at' => $report->updated_at,
            'file' => $report->file_path ? [
                'path' => $report->file_path,
                'name' => $report->file_name ?? basename($report->file_path),
                'download_url' => $downloadUrl($report->file_path),
            ] : null,
            'project_files' => $projectFiles,
            'project_links' => $projectLinks,
            'activities' => $report->activities ?? [],
            'testimonial' => $report->testimonial ? [
                'id' => $report->testimonial->id,
                'testimony' => $report->testimonial->testimony,
                'updated_at' => $report->testimonial->updated_at,
            ] : null,
        ];
    }
}
