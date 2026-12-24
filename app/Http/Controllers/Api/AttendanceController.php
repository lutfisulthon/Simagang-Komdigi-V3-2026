<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesIntern;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Intern;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Services\HolidayService;
use App\Services\TimeService;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Support\SafeUpload;

class AttendanceController extends Controller
{
    use ResolvesIntern;

    public function today(Request $request)
    {
        $user = $request->user();
        $intern = $this->currentIntern($request);

        $nowWita = TimeService::now();
        $todayWita = $nowWita->toDateString();

        // Otomatis checkout untuk hari-hari sebelumnya yang terlewat
        $incompleteAttendances = Attendance::where('intern_id', $intern->id)
            ->where('status', 'hadir')
            ->whereNull('check_out')
            ->where('date', '<', $todayWita)
            ->get();

        foreach ($incompleteAttendances as $attendance) {
            $checkoutTime = Carbon::parse($attendance->date->format('Y-m-d') . ' 23:59:59', TimeService::zona());
            $attendance->update([
                'check_out' => $checkoutTime
            ]);
        }

        $todayAttendance = Attendance::where('intern_id', $intern->id)
            ->whereDate('date', $todayWita)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $todayAttendance,
            'is_holiday' => HolidayService::isHoliday($nowWita),
            'holiday_name' => HolidayService::getHolidayName($nowWita),
            'server_time' => $nowWita->toDateTimeString(),
        ]);
    }

    public function history(Request $request)
    {
        $intern = $this->currentIntern($request);

        $attendances = Attendance::where('intern_id', $intern->id)
            ->orderBy('date', 'desc')
            ->paginate(15);

        $totalHadir = Attendance::where('intern_id', $intern->id)->where('status', 'hadir')->count();
        $totalIzin = Attendance::where('intern_id', $intern->id)->where('status', 'izin')->count();
        $totalSakit = Attendance::where('intern_id', $intern->id)->where('status', 'sakit')->count();
        $totalAlfa = Attendance::where('intern_id', $intern->id)->where('status', 'alfa')->count();

        return response()->json([
            'success' => true,
            'data' => $attendances->items(),
            'meta' => [
                'current_page' => $attendances->currentPage(),
                'last_page' => $attendances->lastPage(),
                'total' => $attendances->total(),
            ],
            'summary' => [
                'hadir' => $totalHadir,
                'izin' => $totalIzin,
                'sakit' => $totalSakit,
                'alfa' => $totalAlfa,
            ]
        ]);
    }

    public function checkIn(Request $request)
    {
        $intern = $this->currentIntern($request);
        $nowWita = TimeService::now();
        $todayWita = $nowWita->toDateString();

        if (HolidayService::isWeekend($nowWita) || HolidayService::isNationalHoliday($nowWita)) {
            return response()->json(['success' => false, 'message' => 'Hari ini libur (' . HolidayService::getHolidayName($nowWita) . '), tidak perlu absensi.'], 400);
        }

        $todayAttendance = Attendance::where('intern_id', $intern->id)
            ->whereDate('date', $todayWita)
            ->first();

        if ($todayAttendance) {
            return response()->json(['success' => false, 'message' => 'Anda sudah melakukan absensi hari ini.'], 400);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:hadir,izin,sakit'],
            'photo' => ['nullable', 'image', 'max:5120'], // 5MB max
            'photo_data' => ['nullable', 'string'],
            'note' => ['required_if:status,izin,sakit', 'nullable', 'string'],
            // Surat izin/sakit (opsional), sama dengan web.
            'document' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
        ]);
        
        if (!$request->hasFile('photo') && empty($validated['photo_data'])) {
            return response()->json(['success' => false, 'message' => 'Foto wajib diisi.'], 400);
        }

        $data = [
            'intern_id' => $intern->id,
            'date' => $todayWita,
            'status' => $validated['status'],
        ];

        if ($validated['status'] === 'hadir') {
            $checkInStart = env('ATTENDANCE_CHECKIN_START', '08:00');
            $checkInEnd = env('ATTENDANCE_CHECKIN_END', '12:00');
            $currentTime = $nowWita->format('H:i');

            if ($currentTime < $checkInStart || $currentTime > $checkInEnd) {
                return response()->json(['success' => false, 'message' => 'Absensi hanya antara ' . $checkInStart . ' - ' . $checkInEnd], 400);
            }
            $data['check_in'] = $nowWita;
        } else {
            $data['note'] = $validated['note'] ?? null;
            $data['document_status'] = 'pending';

            if ($request->hasFile('document')) {
                $document = $request->file('document');

                if (!$document->isValid()) {
                    return response()->json(['success' => false, 'message' => 'File dokumen tidak valid.'], 400);
                }

                try {
                    $extension = SafeUpload::extension($document, SafeUpload::ATTENDANCE_DOCUMENT, 'pdf');
                    $documentPath = 'private/attendance-documents/' . Str::uuid() . '.' . $extension;
                    Storage::disk('local')->put($documentPath, file_get_contents($document->getRealPath()));
                    $data['document_path'] = $documentPath;
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => 'Gagal upload dokumen.'], 500);
                }
            }
        }

        try {
            $filename = Str::uuid() . '.jpg';
            $path = 'private/attendance-photos/' . $filename;
            $destinationPath = storage_path('app/private/attendance-photos');
            if (!file_exists($destinationPath)) mkdir($destinationPath, 0755, true);

            $manager = new ImageManager(new Driver());
            
            if ($request->hasFile('photo')) {
                $image = $manager->read($request->file('photo')->getRealPath())->toJpeg(80);
            } else {
                $imageData = $request->input('photo_data');
                if (preg_match('/^data:image\/(jpeg|jpg|png);base64,/', $imageData)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                }
                $imageData = base64_decode($imageData);
                if ($imageData === false) {
                    return response()->json(['success' => false, 'message' => 'Data gambar rusak.'], 400);
                }
                $image = $manager->read($imageData)->toJpeg(80);
            }

            Storage::disk('local')->put($path, (string) $image);
            
            $data['photo_path'] = $path;
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal upload foto: ' . $e->getMessage()], 500);
        }

        $attendance = Attendance::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Absensi berhasil disimpan.',
            'data' => $attendance
        ]);
    }

    public function checkOut(Request $request)
    {
        $nowWita = TimeService::now();
        $intern = $this->currentIntern($request);

        $validated = $request->validate([
            'photo' => ['nullable', 'image', 'max:5120'], // 5MB max
            'photo_data' => ['nullable', 'string'],
        ]);

        if (!$request->hasFile('photo') && empty($validated['photo_data'])) {
            return response()->json(['success' => false, 'message' => 'Foto wajib diisi.'], 400);
        }

        $todayAttendance = Attendance::where('intern_id', $intern->id)
            ->whereDate('date', $nowWita->toDateString())
            ->where('status', 'hadir')
            ->first();

        if (!$todayAttendance) {
            return response()->json(['success' => false, 'message' => 'Belum absen masuk hari ini.'], 400);
        }

        if ($todayAttendance->check_out) {
            return response()->json(['success' => false, 'message' => 'Sudah absen keluar.'], 400);
        }

        if ($nowWita->format('H:i') < '16:00') {
            return response()->json(['success' => false, 'message' => 'Absensi keluar mulai 16:00.'], 400);
        }

        try {
            $filename = Str::uuid() . '.jpg';
            $path = 'private/attendance-photos/' . $filename;
            $destinationPath = storage_path('app/private/attendance-photos');
            if (!file_exists($destinationPath)) mkdir($destinationPath, 0755, true);

            $manager = new ImageManager(new Driver());
            
            if ($request->hasFile('photo')) {
                $image = $manager->read($request->file('photo')->getRealPath())->toJpeg(80);
            } else {
                $imageData = $request->input('photo_data');
                if (preg_match('/^data:image\/(jpeg|jpg|png);base64,/', $imageData)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                }
                $imageData = base64_decode($imageData);
                if ($imageData === false) {
                    return response()->json(['success' => false, 'message' => 'Data gambar rusak.'], 400);
                }
                $image = $manager->read($imageData)->toJpeg(80);
            }
            Storage::disk('local')->put($path, (string) $image);
            
            $todayAttendance->update([
                'check_out' => $nowWita,
                'photo_checkout' => $path,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal upload foto.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Absensi keluar berhasil disimpan.',
            'data' => $todayAttendance
        ]);
    }

    public function servePhoto(Request $request, $filename)
    {
        $intern = $this->currentIntern($request);
        $path = 'private/attendance-photos/' . $filename;

        if (!Storage::disk('local')->exists($path)) {
            return response()->json(['success' => false, 'message' => 'Foto tidak ditemukan.'], 404);
        }

        $attendance = Attendance::where('intern_id', $intern->id)
            ->where(function ($query) use ($path) {
                $query->where('photo_path', $path)
                      ->orWhere('photo_checkout', $path);
            })->first();

        if (!$attendance) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->file(storage_path('app/' . $path));
    }

    /** Unduh dokumen izin/sakit milik peserta sendiri. */
    public function serveDocument(Request $request, $filename)
    {
        $intern = $this->currentIntern($request);

        if ($filename !== basename($filename) || str_starts_with($filename, '.')) {
            return response()->json(['success' => false, 'message' => 'Dokumen tidak ditemukan.'], 404);
        }

        $path = 'private/attendance-documents/' . $filename;

        if (!Storage::disk('local')->exists($path)) {
            return response()->json(['success' => false, 'message' => 'Dokumen tidak ditemukan.'], 404);
        }

        $owned = Attendance::where('intern_id', $intern->id)->where('document_path', $path)->exists();

        if (!$owned) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->download(storage_path('app/' . $path), null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
