<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\FcmToken;
use App\Models\Logbook;
use App\Models\MicroSkillSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Autentikasi dan profil untuk aplikasi mobile SIMAGANG.
 * Aplikasi melayani dua peran: peserta magang (intern) dan mentor.
 */
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah',
            ], 401);
        }

        $role = $this->mobileRole($user);

        if (!$role) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya akun peserta magang dan mentor yang dapat login ke aplikasi mobile',
            ], 403);
        }

        if ($user->kantorDinonaktifkan()) {
            return response()->json([
                'success' => false,
                'message' => \App\Http\Middleware\Authenticate::PESAN_NONAKTIF,
            ], 403);
        }

        if (\App\Models\Persetujuan::kurang($user)) {
            return response()->json([
                'success' => false,
                'message' => \App\Http\Middleware\Authenticate::PESAN_PERSETUJUAN_MOBILE,
            ], 403);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role,
            ],
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $role = $this->mobileRole($user);

        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role ?? $user->role,
            'is_active' => $user->is_active,
        ];

        if ($role === 'mentor') {
            $mentor = $user->mentor;
            $data['mentor_data'] = $mentor;
            $data['summary'] = $this->mentorSummary($mentor);
        } else {
            $intern = $user->intern;
            $data['intern_data'] = $intern;
            $data['summary'] = $this->internSummary($intern);
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function logout(Request $request)
    {
        // Perangkat ini berhenti menerima push untuk akun yang logout.
        if ($fcmToken = $request->input('fcm_token')) {
            $request->user()->fcmTokens()->where('token', $fcmToken)->delete();
        }

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    public function updateFcmToken(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string|max:512',
        ]);

        // Token unik per perangkat: bila perangkat dipakai akun lain, pindahkan ke akun ini.
        FcmToken::updateOrCreate(
            ['token' => $request->fcm_token],
            ['user_id' => $request->user()->id],
        );

        return response()->json([
            'success' => true,
            'message' => 'FCM token tersimpan',
        ]);
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png|mimetypes:image/jpeg,image/png|max:5120',
        ]);

        $user = $request->user();
        $isMentor = $this->mobileRole($user) === 'mentor';
        // Foto mentor disimpan di folder yang sama dengan web (Mentor\ProfileController).
        $owner = $isMentor ? $user->mentor : $user->intern;
        $folder = $isMentor ? 'photos' : 'profile-photos';

        if (!$owner) {
            return response()->json(['success' => false, 'message' => 'Data profil tidak ditemukan.'], 404);
        }

        try {
            if ($owner->photo_path && Storage::disk('public')->exists($owner->photo_path)) {
                Storage::disk('public')->delete($owner->photo_path);
            }

            $path = $request->file('photo')->store($folder, 'public');
            $owner->photo_path = $path;
            $owner->save();

            return response()->json([
                'success' => true,
                'message' => 'Foto profil berhasil diperbarui.',
                'photo_path' => $path,
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'Gagal mengunggah foto.'], 500);
        }
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'old_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:8|confirmed',
        ]);

        // Cek kata sandi lama dulu supaya data lain tidak tersimpan bila gagal.
        $changePassword = !empty($validated['old_password']) && !empty($validated['new_password']);
        if ($changePassword && !Hash::check($validated['old_password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Kata sandi lama salah.'], 422);
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($this->mobileRole($user) === 'mentor') {
            if ($mentor = $user->mentor) {
                $mentor->name = $validated['name'];
                if (array_key_exists('phone', $validated)) {
                    $mentor->phone = $validated['phone'];
                }
                $mentor->save();
            }
        } elseif ($intern = $user->intern) {
            if (array_key_exists('phone', $validated)) {
                $intern->phone = $validated['phone'];
            }
            $intern->save();
        }

        if ($changePassword) {
            $user->update(['password' => Hash::make($validated['new_password'])]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
        ]);
    }

    /** Peran yang boleh memakai aplikasi mobile, atau null bila tidak boleh. */
    private function mobileRole(User $user): ?string
    {
        if ($user->isIntern()) {
            return 'intern';
        }
        if ($user->isMentor()) {
            return 'mentor';
        }

        return null;
    }

    private function internSummary($intern): array
    {
        $summary = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alfa' => 0,
            'alpha' => 0,
            'disiplin' => 0,
            'logbook' => 0,
            'micro_skill' => 0,
        ];

        if (!$intern) {
            return $summary;
        }

        $counts = Attendance::where('intern_id', $intern->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hadir = (int) ($counts['hadir'] ?? 0);
        $izin = (int) ($counts['izin'] ?? 0);
        $sakit = (int) ($counts['sakit'] ?? 0);
        // Status tidak hadir disimpan sebagai 'alfa' (lihat MarkAlfaCommand).
        $alfa = (int) ($counts['alfa'] ?? 0);
        $totalDays = $hadir + $izin + $sakit + $alfa;

        return [
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alfa' => $alfa,
            'alpha' => $alfa, // kunci lama, dipertahankan untuk aplikasi versi lama
            'disiplin' => $totalDays > 0 ? round(($hadir / $totalDays) * 100) : 0,
            'logbook' => Logbook::where('intern_id', $intern->id)->count(),
            'micro_skill' => MicroSkillSubmission::where('intern_id', $intern->id)->count(),
        ];
    }

    private function mentorSummary($mentor): array
    {
        if (!$mentor) {
            return ['active_interns' => 0, 'alumni' => 0, 'total_interns' => 0];
        }

        $active = $mentor->interns()->where('is_active', true)->count();
        $alumni = $mentor->interns()->where('is_active', false)->count();

        return [
            'active_interns' => $active,
            'alumni' => $alumni,
            'total_interns' => $active + $alumni,
        ];
    }
}
