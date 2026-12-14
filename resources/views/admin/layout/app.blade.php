<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('page_title')@yield('page_title') · @endif Admin · PMJAY Audit System</title>

    <!-- IBM Plex Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Tailwind v4 browser build -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style type="text/tailwindcss">
        @theme {
            --font-sans: "IBM Plex Sans", ui-sans-serif, system-ui, sans-serif;
            --font-mono: "IBM Plex Mono", ui-monospace, monospace;

            /* single muted green accent (brand) */
            --color-accent-50:  #f0f7f4;
            --color-accent-100: #dcebe4;
            --color-accent-600: #2f6f5a;
            --color-accent-700: #275c4b;

            /* quiet per-audit-type hues — used only in small doses */
            --color-live-500:  #2f6f5a;   /* green  · live */
            --color-live-50:   #f0f7f4;
            --color-tele-500:  #3d6ea8;   /* blue   · telephonic */
            --color-tele-50:   #f0f5fa;
            --color-med-500:   #a07422;   /* amber  · medical */
            --color-med-50:    #faf6ec;
            --color-home-500:  #6d5aa8;   /* violet · home visit */
            --color-home-50:   #f4f2fa;
        }
        body { font-family: var(--font-sans); }
        .num { font-family: var(--font-mono); font-variant-numeric: tabular-nums; }

        /* ── Ambient backdrop: three soft tinted orbs drifting very slowly ── */
        .backdrop {
            position: fixed;
            inset: 0;
            z-index: -1;
            overflow: hidden;
            pointer-events: none;
        }
        .orb {
            position: absolute;
            border-radius: 9999px;
            filter: blur(90px);
            opacity: 0.5;
            will-change: transform;
        }
        .orb-green {
            width: 480px; height: 480px;
            top: -160px; left: -120px;
            background: radial-gradient(circle, #cfe6db 0%, transparent 70%);
            animation: drift-a 48s ease-in-out infinite;
        }
        .orb-blue {
            width: 420px; height: 420px;
            top: 30%; right: -160px;
            background: radial-gradient(circle, #d5e2f2 0%, transparent 70%);
            animation: drift-b 56s ease-in-out infinite;
        }
        .orb-amber {
            width: 380px; height: 380px;
            bottom: -140px; left: 35%;
            background: radial-gradient(circle, #f0e6cd 0%, transparent 70%);
            animation: drift-c 64s ease-in-out infinite;
        }
        @keyframes drift-a {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%      { transform: translate(90px, 60px) scale(1.12); }
        }
        @keyframes drift-b {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%      { transform: translate(-110px, -70px) scale(0.92); }
        }
        @keyframes drift-c {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%      { transform: translate(70px, -90px) scale(1.08); }
        }

        /* ── One quiet entrance: main content fades up on load ── */
        main {
            animation: rise-in 0.6s ease-out both;
        }
        @keyframes rise-in {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Respect users who prefer reduced motion */
        @media (prefers-reduced-motion: reduce) {
            .orb  { animation: none; }
            main  { animation: none; }
        }
    </style>
    @yield('pageCss')
</head>
<body class="bg-white text-slate-800 antialiased">
  <!-- Ambient animated backdrop (sits behind everything, ignores clicks) -->
    <div class="backdrop" aria-hidden="true">
        <div class="orb orb-green"></div>
        <div class="orb orb-blue"></div>
        <div class="orb orb-amber"></div>
    </div>
    @include('admin.layout.header')
    <main class="max-w-7xl mx-auto px-6 py-12">
    @yield('main_title')
    @yield('main_content')
    </main>

    <!-- ═══════════════════ FOOTER ═══════════════════ -->
    <footer class="border-t border-slate-200 mt-8">
        <div class="max-w-7xl mx-auto px-6 py-6 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
            <span>PMJAY Audit System · Admin Console</span>
        </div>
    </footer>
    @yield('pageJs')

</body>
</html>