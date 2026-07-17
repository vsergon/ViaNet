<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $branding->organizationName }} — WiFi Portal">
    <title>@yield('title', $branding->organizationName)</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --portal-primary: {{ $branding->primaryColor }};
            --portal-secondary: {{ $branding->secondaryColor }};
            --portal-accent: {{ $branding->accentColor }};
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
        }

        [x-cloak] { display: none !important; }

        .portal-gradient-bg {
            background:
                radial-gradient(circle at top right, color-mix(in srgb, var(--portal-primary) 18%, transparent), transparent 45%),
                radial-gradient(circle at bottom left, color-mix(in srgb, var(--portal-secondary) 14%, transparent), transparent 40%),
                #f8fafc;
        }

        .portal-header {
            background: linear-gradient(135deg, var(--portal-primary), var(--portal-secondary));
        }

        .portal-btn-primary {
            background: linear-gradient(135deg, var(--portal-primary), var(--portal-secondary));
        }

        .portal-btn-primary:hover {
            filter: brightness(1.05);
        }

        .portal-card {
            border-radius: 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .portal-card:hover {
            transform: translateY(-2px);
        }

        .portal-card-modern {
            background: #fff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }

        .portal-card-glass {
            background: rgba(255, 255, 255, 0.72);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.45);
            box-shadow: 0 12px 40px rgba(15, 23, 42, 0.08);
        }

        .portal-card-premium {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }

        .portal-card-minimal {
            background: #fff;
            border: 1px solid #edf2f7;
        }

        .portal-card-corporate {
            background: #fff;
            border-left: 4px solid var(--portal-primary);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }

        .portal-prose :where(p, ul, ol) {
            margin-bottom: 0.75rem;
            color: #475569;
            line-height: 1.7;
        }
    </style>

    @stack('styles')
</head>
<body class="portal-gradient-bg min-h-screen text-slate-900">
    <header class="portal-header text-white shadow-lg">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-3">
                    @if ($branding->logoUrl)
                        <img src="{{ $branding->logoUrl }}" alt="{{ $branding->organizationName }}" class="h-10 w-auto max-w-[140px] object-contain bg-white/10 rounded-lg p-1">
                    @else
                        <div class="h-10 w-10 rounded-xl bg-white/15 flex items-center justify-center">
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                            </svg>
                        </div>
                    @endif
                    <div>
                        <p class="font-semibold text-lg leading-tight">{{ $branding->organizationName }}</p>
                        <p class="text-xs text-white/80">Digital WiFi Experience</p>
                    </div>
                </div>

                @if(isset($session) && $session)
                    <a href="{{ route('portal.experience.dashboard', $organization->slug) }}"
                       class="text-sm bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg transition">
                        My Session
                    </a>
                @endif
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="rounded-xl border border-red-200 bg-red-50 text-red-800 px-4 py-3 text-sm">
                {{ $errors->first() }}
            </div>
        </div>
    @endif

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200/80 mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-sm text-slate-500">
            <p>&copy; {{ date('Y') }} {{ $branding->organizationName }}. Powered by ViaNet.</p>
        </div>
    </footer>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('scripts')
</body>
</html>
