{{--
    Aset Workspace di <head>. Harus di-include SEBELUM tag script Alpine supaya
    listener `alpine:init` (store notifikasi, toast) terdaftar sebelum Alpine start.
    Variabel $wsEnabled, $wsRole, $wsUser disiapkan di awal layouts/app.
--}}
@if ($wsEnabled || ($wsBellOnly ?? false))
    @php
        $wsAsset = fn (string $path) => asset($path) . '?v=' . @filemtime(public_path($path));
        $wsScripts = $wsEnabled ? [
            'js/workspace/core.js',
            'js/workspace/api.js',
            'js/workspace/realtime.js',
            'js/workspace/notifications.js',
            'js/workspace/tour.js',
        ] : [
            // Hanya lonceng (role tanpa Workspace)
            'js/workspace/core.js',
            'js/workspace/api.js',
            'js/workspace/notifications.js',
        ];
        // Realtime (Fase 3): aktif bila BROADCAST_DRIVER=reverb (lihat App\Support\Realtime).
        $wsRealtime = \App\Support\Realtime::clientConfig();
        $wsConfig = [
            'realtime' => $wsRealtime,
            'baseUrl' => url('/'),
            'user' => ['id' => $wsUser->id, 'name' => $wsUser->name, 'role' => $wsRole],
        ];
    @endphp
    <link rel="stylesheet" href="{{ $wsAsset('css/workspace-shell.css') }}">
    @if (request()->routeIs('workspace.*', 'notifications.*'))
        <x-workspace.page-css />
    @endif
    <script>
        window.SimagangWorkspace = @json($wsConfig);
    </script>
    @foreach ($wsScripts as $script)
        <script src="{{ $wsAsset($script) }}"></script>
    @endforeach
@endif
