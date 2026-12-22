@extends('layouts.app')

@section('title', 'Edit Sharing Session')

@section('content')
<div class="min-h-screen bg-[#F4F7FF] px-6 py-8">
    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
        <form action="{{ route('industri.sharing-session.update', $sharingSession) }}"
              method="POST"
              enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('industri.sharing-session.form')

            <div class="flex justify-end gap-3 mt-8">
                <a href="{{ route('industri.sharing-session.index') }}"
                   class="px-5 py-3 rounded-2xl bg-gray-100 text-gray-600 font-semibold">
                    Batal
                </a>

                <button type="submit"
                        class="px-6 py-3 rounded-2xl bg-blue-600 text-white font-semibold">
                    Update
                </button>
            </div>
        </form>
    </div>
</div>
@endsection