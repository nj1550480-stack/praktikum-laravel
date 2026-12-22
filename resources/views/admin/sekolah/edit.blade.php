@extends('layouts.app')

@section('title', 'Ubah Sekolah')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-3xl">
    <!-- Judul & Tombol Kembali -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">✏️ Edit Data Sekolah</h1>
        <a href="{{ auth()->user()->isDinas() ? route('dinas.sekolah.index') : route('dashboard') }}" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold px-4 py-2 rounded-lg shadow transition">
            ← Kembali
        </a>
    </div>

    <!-- Tab Navigasi Profil Sekolah (Disesuaikan dengan folder admin/sekolah) -->
    @include('admin.sekolah._tab', ['sekolah' => $sekolah])

    <!-- Tampilkan Error Validasi jika ada -->
    @if ($errors->any())
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow" role="alert">
            <p class="font-bold">Terjadi Kesalahan Validasi:</p>
            <ul class="list-disc ml-5 mt-1 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('sekolah.update', $sekolah) }}">
        @csrf
        @method('PUT')
        @include('admin.sekolah._form', ['sekolah' => $sekolah])
    </form>
</div>
@endsection