<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIG Sekolah')</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans leading-normal tracking-normal text-gray-800">

    <!-- Navbar Atas yang Rapi dan Elegan -->
    <nav class="bg-blue-700 text-white shadow-md">
        <div class="max-w-6xl mx-auto px-6 py-3 flex items-center justify-between">
            <div class="flex items-center gap-6">
                <span class="font-bold text-lg tracking-wide">SIG Sekolah</span>
                <div class="flex items-center gap-4 text-sm font-medium">
                    <a href="{{ url('/') }}" class="hover:text-blue-200 transition">Peta Publik</a>

                    @auth
                        <a href="{{ route('dashboard') }}" class="hover:text-blue-200 transition">Dashboard</a>

                        @if(auth()->user()->isDinas())
                            <a href="{{ route('dinas.sekolah.index') }}" class="hover:text-blue-200 transition">Data Sekolah</a>
                        @endif

                        @if(auth()->user()->isSekolah() && auth()->user()->sekolah_id)
                            <a href="{{ route('sekolah.edit', auth()->user()->sekolah_id) }}" class="hover:text-blue-200 transition">Sekolah Saya</a>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Bagian Autentikasi / Tombol Keluar -->
            @auth
                <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-3">
                    @csrf
                    <span class="text-sm text-blue-100">Keluar sebagai: <strong>{{ auth()->user()->name }}</strong></span>
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded shadow transition">
                        Keluar
                    </button>
                </form>
            @endauth
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="max-w-6xl mx-auto px-6 py-6">
        @yield('content')
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @stack('scripts')
    @if (auth()->user()->isAdmin())
    <a href="{{ route('admin.users.index') }}">Pengguna</a>
@endif
</body>
</html>