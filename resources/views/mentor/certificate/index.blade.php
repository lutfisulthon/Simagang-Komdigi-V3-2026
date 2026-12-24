@extends('layouts.app')

@section('title', 'Sertifikat Anak Bimbingan - Sistem Magang')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/mentor-report-index.css') }}?v={{ @filemtime(public_path('css/pages/mentor-report-index.css')) }}">
@endpush

@section('content')
<x-daftar-sertifikat judul="Sertifikat Anak Bimbingan" rute="mentor.certificates" :bisa-menilai="true"
    :interns="$interns" :jumlah="$jumlah" :hari-ini="$hariIni" :bisa-cetak="$bisaCetak" />
@endsection
