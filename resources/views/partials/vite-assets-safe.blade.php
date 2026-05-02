@php
    $viteEntries = $entries ?? [];
    if (is_string($viteEntries)) {
        $viteEntries = [$viteEntries];
    }

    $viteManifest = public_path('build/manifest.json');
    $hasViteBuild = is_string($viteManifest) && file_exists($viteManifest);
@endphp

@if ($hasViteBuild && !empty($viteEntries))
    @viteReactRefresh
    @vite($viteEntries)
@else
    {{-- Keep pages usable when deploy misses frontend build artifacts. --}}
    <style>
        :root{
            --color-primary:#0d9488;
            --color-primary-hover:#0f766e;
            --color-accent-soft:#f0fdfa;
            --color-accent-mid:#ccfbf1;
            --color-accent-soft-text:#115e59;
            --color-border:#e5e7eb;
            --color-text:#111827;
            --color-muted:#6b7280;
            --color-warning-bg:#fff7ed;
            --color-warning-border:#fed7aa;
            --color-warning-text:#9a3412;
        }
        html,body{margin:0;padding:0;}
        body{
            font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,Arial,"Noto Sans","Apple Color Emoji","Segoe UI Emoji";
            color:var(--color-text);
            background:#fff;
        }
        a{color:inherit;}
    </style>
@endif
