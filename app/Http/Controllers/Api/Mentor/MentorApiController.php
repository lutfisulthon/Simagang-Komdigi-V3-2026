<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Intern;
use App\Models\Mentor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Dasar controller API mentor (aplikasi mobile). Logikanya mengikuti controller
 * web di App\Http\Controllers\Mentor; mentor hanya bisa melihat dan mengubah
 * data peserta yang menjadi anak bimbingannya sendiri.
 */
abstract class MentorApiController extends Controller
{
    protected function mentor(Request $request): Mentor
    {
        $mentor = $request->user()->mentor;

        if (!$mentor) {
            abort(response()->json([
                'success' => false,
                'message' => 'Data mentor tidak ditemukan.',
            ], 404));
        }

        return $mentor;
    }

    /** ID semua anak bimbingan mentor (aktif dan alumni). */
    protected function internIds(Mentor $mentor): Collection
    {
        return $mentor->interns()->pluck('id');
    }

    /** Anak bimbingan milik mentor ini, atau 404 bila bukan miliknya. */
    protected function ownIntern(Mentor $mentor, $id): Intern
    {
        return $mentor->interns()->whereKey($id)->firstOr(fn () => $this->notFound('Peserta tidak ditemukan.'));
    }

    protected function ownsIntern(Mentor $mentor, $internId): bool
    {
        return $mentor->interns()->whereKey($internId)->exists();
    }

    protected function notFound(string $message = 'Data tidak ditemukan.')
    {
        abort(response()->json(['success' => false, 'message' => $message], 404));
    }

    protected function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    /** Ringkasan peserta untuk daftar (tanpa data pribadi yang tidak perlu). */
    protected function internBrief(?Intern $intern): ?array
    {
        if (!$intern) {
            return null;
        }

        return [
            'id' => $intern->id,
            'name' => $intern->name,
            'institution' => $intern->institution,
            'major' => $intern->major,
            'photo_path' => $intern->photo_path,
            'is_active' => (bool) $intern->is_active,
        ];
    }

    /** Daftar pilihan peserta untuk filter di aplikasi. */
    protected function internOptions(Mentor $mentor): Collection
    {
        return $mentor->interns()
            ->orderByDesc('is_active')
            ->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'))
            ->with('user:id,name')->get(['interns.id', 'interns.user_id', 'interns.is_active'])
            ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'is_active' => (bool) $i->is_active])
            ->values();
    }

    /**
     * Kirim foto privat dari storage/app/private/{folder}. $allowed dipanggil
     * dengan path relatif dan harus memastikan foto milik anak bimbingan mentor.
     */
    protected function servePrivateFile(string $folder, string $filename, callable $allowed)
    {
        if ($filename !== basename($filename) || str_starts_with($filename, '.')) {
            $this->notFound('Foto tidak ditemukan.');
        }

        $relative = 'private/' . $folder . '/' . $filename;
        $fullPath = storage_path('app/' . $relative);

        if (!is_file($fullPath)) {
            $this->notFound('Foto tidak ditemukan.');
        }

        if (!$allowed($relative)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->file($fullPath, [
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
