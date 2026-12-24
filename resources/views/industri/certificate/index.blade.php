@extends('layouts.app')

@section('title', 'Sertifikat Peserta Magang - Sistem Magang')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/mentor-report-index.css') }}?v={{ @filemtime(public_path('css/pages/mentor-report-index.css')) }}">
@endpush

@section('content')
<x-daftar-sertifikat judul="Sertifikat Peserta Magang" rute="industri.certificates"
    :interns="$interns" :jumlah="$jumlah" :hari-ini="$hariIni" :bisa-cetak="$bisaCetak" />
@endsection
