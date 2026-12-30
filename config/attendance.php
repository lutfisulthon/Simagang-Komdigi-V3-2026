<?php

return [
    // Jam buka dan tutup absensi masuk (HH:MM), menurut zona waktu kantor. Baca lewat Attendance::jamCheckIn().
    'checkin_mulai' => env('ATTENDANCE_CHECKIN_START', '08:00'),
    'checkin_selesai' => env('ATTENDANCE_CHECKIN_END', '12:00'),

    // Catat Tidak Hadir saat aplikasi dibuka, sehingga tidak bergantung pada cron schedule:run (lihat AlfaService).
    'alfa_saat_dibuka' => env('ATTENDANCE_ALFA_SAAT_DIBUKA', true),
];
