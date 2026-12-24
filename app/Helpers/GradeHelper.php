<?php

if (!function_exists('scoreToGrade')) {
    /** Skala huruf harus sama dengan "Bobot Nilai" yang tercetak di lembar nilai sertifikat. */
    function scoreToGrade($score)
    {
        if ($score >= 85) return 'A';
        if ($score >= 80) return 'B+';
        if ($score >= 70) return 'B';
        if ($score >= 65) return 'C+';
        if ($score >= 55) return 'C';
        if ($score >= 40) return 'D';
        return 'E';
    }
}
