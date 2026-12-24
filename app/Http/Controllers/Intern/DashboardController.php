<?php

namespace App\Http\Controllers\Intern;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Intern;
use App\Models\Certificate;
use App\Models\Logbook;
use App\Models\SharingSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private function makeOneTimeAttendancePhotoUrl(?string $photoPath): ?string
    {
        if (!$photoPath) {
            return null;
        }

        $filename = basename($photoPath);

        return route('intern.attendance.photo', [
            'filename' => $filename,
        ]);
    }

    public function showConsentForm()
    {
        $user = Auth::user();
        if ($user->intern && $user->intern->has_agreed_data_consent) {
            return redirect()->route('intern.dashboard');
        }

        return view('intern.consent');
    }

    public function submitConsentForm(Request $request)
    {
        $request->validate([
            'agree' => 'required|accepted'
        ]);

        $user = Auth::user();
        if ($user->intern) {
            $user->intern->update([
                'has_agreed_data_consent' => true
            ]);
        }

        return redirect()->route('intern.dashboard')->with('success', 'Terima kasih telah menyetujui persyaratan penggunaan data.');
    }

    public function index()
    {
        $user = Auth::user();
        $intern = $user->intern;

        if (!$intern) {
            Auth::logout();

            return redirect()
                ->route('login')
                ->with('error', 'Data profil Anda tidak lengkap. Hubungi pihak kampus atau sekolah Anda.');
        }

        // Today's attendance status
        $todayAttendance = Attendance::where('intern_id', $intern->id)
            ->whereDate('date', \App\Services\TimeService::now()->toDateString())
            ->first();

        if ($todayAttendance) {
            $todayAttendance->check_in_photo_url = $this->makeOneTimeAttendancePhotoUrl($todayAttendance->photo_path);
            $todayAttendance->check_out_photo_url = $this->makeOneTimeAttendancePhotoUrl($todayAttendance->photo_checkout);
        }

        // Statistics
        $totalHadir = Attendance::where('intern_id', $intern->id)
            ->where('status', 'hadir')
            ->count();

        $totalIzin = Attendance::where('intern_id', $intern->id)
            ->where('status', 'izin')
            ->count();

        $totalSakit = Attendance::where('intern_id', $intern->id)
            ->where('status', 'sakit')
            ->count();

        $totalTidakHadir = Attendance::where('intern_id', $intern->id)
            ->where('status', 'alfa')
            ->count();

        $hasFinalReport = $intern->finalReport !== null;

        // Micro skill summary
        $microSkillTotal = \App\Models\MicroSkill::count();

        $microSkillApproved = $intern->microSkills()
            ->where('status', 'approved')
            ->count();

        // Latest certificate for this intern
        $certificate = Certificate::where('intern_id', $intern->id)
            ->latest()
            ->first();

        // Latest approved logbook
        $latestApprovedLogbook = Logbook::where('intern_id', $intern->id)
            ->where('approval_status', 'approved')
            ->orderBy('approved_at', 'desc')
            ->first();

        // Leaderboard Micro Skill
        $topMicroSkills = Intern::join('users', 'interns.user_id', '=', 'users.id')
            ->leftJoin('micro_skill_submissions', 'interns.id', '=', 'micro_skill_submissions.intern_id')
            ->select(
                'interns.id as intern_id',
                'users.name',
                'interns.institution',
                'interns.photo_path',
                DB::raw('COUNT(micro_skill_submissions.id) as total')
            )
            ->groupBy(
                'interns.id',
                'users.name',
                'interns.institution',
                'interns.photo_path'
            )
            ->where('interns.is_active', true)
            ->orderByDesc('total')
            ->orderBy('users.name')
            ->limit(10)
            ->get()
            ->map(function ($row) {
                return [
                    'intern_id' => $row->intern_id,
                    'name' => $row->name,
                    'institution' => $row->institution,
                    'photo_path' => $row->photo_path,
                    'total' => (int) $row->total,
                ];
            });

        $cekaktif = $intern && $intern->is_active;

        // NULL pada hari kerja
        $namaLibur = \App\Services\HolidayService::getHolidayName(\App\Services\TimeService::now());

        // Sharing Session Hari Ini
        $todaySharingSessions = SharingSession::with(['speakerUser', 'moderatorUser'])
            ->whereDate('session_date', \App\Services\TimeService::now()->toDateString())
            ->orderBy('start_time')
            ->get();

                /*
        |--------------------------------------------------------------------------
        | Alert Narasumber Belum Lengkapi Materi
        |--------------------------------------------------------------------------
        */
        $mustFillSharingMaterial = false;
        $sharingSessionAlert = null;

        $allMySpeakerSessions = SharingSession::where('speaker_user_id', Auth::id())
            ->whereDate('session_date', '>=', \App\Services\TimeService::now()->toDateString())
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        foreach ($allMySpeakerSessions as $session) {
            $materialNotFilled =
                empty($session->title) ||
                empty($session->description);

            if ($materialNotFilled) {
                $mustFillSharingMaterial = true;
                $sharingSessionAlert = $session;
                break;
            }
        }
        /*
        |--------------------------------------------------------------------------
        | Alert Moderator Belum Upload Dokumentasi Gambar
        |--------------------------------------------------------------------------
        | Muncul kalau:
        | - user login adalah moderator
        | - sharing session sudah berlangsung hari ini / sebelumnya
        | - documentation_photo masih kosong
        */
        $sharingDocumentationAlert = SharingSession::with(['speakerUser', 'moderatorUser'])
            ->where('moderator_user_id', Auth::id())
            ->whereDate('session_date', '<=', \App\Services\TimeService::now()->toDateString())
            ->where(function ($query) {
                $query->whereNull('documentation_photo')
                    ->orWhere('documentation_photo', '');
            })
            ->orderBy('session_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->first();

        $mustUploadSharingDocumentation = $sharingDocumentationAlert ? true : false;

        return view('intern.dashboard', compact(
            'intern',
            'todayAttendance',
            'totalHadir',
            'totalIzin',
            'totalSakit',
            'totalTidakHadir',
            'hasFinalReport',
            'certificate',
            'microSkillTotal',
            'microSkillApproved',
            'topMicroSkills',
            'cekaktif',
            'namaLibur',
            'latestApprovedLogbook',
            'todaySharingSessions',
            'mustFillSharingMaterial',
            'sharingSessionAlert',
            'mustUploadSharingDocumentation',
            'sharingDocumentationAlert'
        ));
    }

    public function mobileApp()
    {
        $user = Auth::user();
        $intern = $user->intern;

        $apkInfo = $this->resolveApkFileInfo();
        $apkSize = $apkInfo['size'];
        $apkExists = $apkInfo['exists'];

        return view('intern.mobile-app', compact('intern', 'apkSize', 'apkExists'));
    }

    public function downloadApp()
    {
        $apkInfo = $this->resolveApkFileInfo();
        $apkPath = $apkInfo['path'];

        if (!$apkPath || !file_exists($apkPath)) {
            return redirect()
                ->route('intern.mobile-app.index')
                ->with('error', 'File APK aplikasi mobile belum tersedia atau sedang dalam proses pembaruan oleh admin.');
        }

        return response()->download($apkPath, 'simagang-mobile.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    private function resolveApkFileInfo(): array
    {
        $possiblePaths = [
            storage_path('app/releases/simagang-mobile.apk'),
            storage_path('app/public/apk/simagang-mobile.apk'),
            public_path('apk/simagang-mobile.apk'),
        ];

        $apkPath = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $apkPath = $path;
                break;
            }
        }

        if (!$apkPath) {
            $globApks = glob(storage_path('app/releases/*.apk'));
            if (!empty($globApks)) {
                $apkPath = $globApks[0];
            } else {
                $globPublic = glob(public_path('apk/*.apk'));
                if (!empty($globPublic)) {
                    $apkPath = $globPublic[0];
                }
            }
        }

        $apkSize = '~25 MB';
        $apkExists = false;

        if ($apkPath && file_exists($apkPath)) {
            $apkExists = true;
            $bytes = filesize($apkPath);
            if ($bytes >= 1073741824) {
                $apkSize = round($bytes / 1073741824, 2) . ' GB';
            } elseif ($bytes >= 1048576) {
                $apkSize = round($bytes / 1048576, 1) . ' MB';
            } elseif ($bytes >= 1024) {
                $apkSize = round($bytes / 1024, 0) . ' KB';
            } else {
                $apkSize = $bytes . ' B';
            }
        }

        return [
            'path' => $apkPath,
            'size' => $apkSize,
            'exists' => $apkExists,
        ];
    }
}