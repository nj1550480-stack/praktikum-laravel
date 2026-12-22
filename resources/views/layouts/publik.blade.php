<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Peta Sekolah')</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        html, body { height: 100%; margin: 0; font-family: system-ui, -apple-system, sans-serif; }
        body { display: flex; flex-direction: column; }
        header { height: 56px; min-height: 56px; padding: 0 16px; display: flex; align-items: center; gap: 12px; background: #1e3a8a; color: #fff; box-sizing: border-box; }
        header .brand { font-size: 18px; font-weight: 700; margin-right: 8px; white-space: nowrap; }
        nav { display: flex; gap: 4px; flex-wrap: wrap; align-items: center; }
        nav a { color: #dbeafe; text-decoration: none; padding: 6px 10px; border-radius: 4px; font-size: 14px; white-space: nowrap; }
        nav a:hover { background: rgba(255,255,255,0.12); color: #fff; }
        nav a.aktif { background: rgba(255,255,255,0.22); color: #fff; font-weight: 600; }
        .auth-link { margin-left: auto; color: #bfdbfe; text-decoration: none; font-size: 14px; white-space: nowrap; padding-left: 12px; }
        .auth-link:hover { text-decoration: underline; color: #fff; }
        main { flex: 1; position: relative; min-height: 0; display: flex; flex-direction: column; }
        .toolbar { display: flex; align-items: center; gap: 10px; padding: 10px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; font-size: 14px; }
        .toolbar label { color: #334155; }
        .toolbar select, .toolbar input[type="text"], .toolbar input[type="search"] { padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 14px; }
        .toolbar button { padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; cursor: pointer; font-size: 14px; }
        .toolbar button:hover { background: #f1f5f9; }
        .toolbar .info { color: #475569; margin-left: auto; }
        .peta { flex: 1; min-height: 300px; }
        .panel { position: absolute; z-index: 1000; background: #fff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.15); padding: 12px 14px; font-size: 14px; max-height: calc(100% - 24px); overflow: auto; }
        .status-error { color: #b91c1c; }
    </style>
    @stack('styles')
</head>
<body>
    <header>
        <div class="brand">Peta Sekolah</div>
        <nav>
            @foreach ([
                'peta.index' => 'Peta Sekolah',
                'peta.cari' => 'Pencarian',
                'peta.klaster' => 'Klaster',
                'peta.panas' => 'Peta Panas',
                'peta.wilayah' => 'Wilayah',
                'peta.rute' => 'Rute',
                'peta.alamat' => 'Cek Lokasi',
            ] as $nama => $label)
                @if (Route::has($nama))
                    <a href="{{ route($nama) }}" class="{{ request()->routeIs($nama) ? 'aktif' : '' }}">{{ $label }}</a>
                @endif
            @endforeach
        </nav>
        @auth
            <a class="auth-link" href="{{ route('dashboard') }}">Dashboard</a>
        @else
            <a class="auth-link" href="{{ route('login') }}">Masuk</a>
        @endauth
    </header>
    <main>
        @yield('content')
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        window.PETA_URL = {
            data: @json(route('peta.data')),
            wilayah: @json(Route::has('peta.data.wilayah') ? route('peta.data.wilayah') : null)
        };
    </script>
    <script src="{{ asset('js/peta.js') }}"></script>
    @stack('scripts')
</body>
</html>
