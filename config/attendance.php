<?php

return [
    // Catat Tidak Hadir saat aplikasi dibuka, sehingga tidak bergantung pada cron schedule:run (lihat AlfaService).
    'alfa_saat_dibuka' => env('ATTENDANCE_ALFA_SAAT_DIBUKA', true),
];
