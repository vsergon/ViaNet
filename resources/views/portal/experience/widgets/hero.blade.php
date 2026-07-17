@php
    $renderer = app(\App\Domains\Portal\PortalBlockRenderer::class);
    $props = $block['props'] ?? [];
    $headline = $props['headline'] ?? 'Welcome';
    $subtitle = $props['subtitle'] ?? null;
    $buttonText = $props['primary_button_text'] ?? 'Get Connected';
    $supportText = $props['support_text'] ?? null;
@endphp

<div class="{{ $renderer->cardClasses($block['style']) }} p-8 md:p-10 overflow-hidden relative">
    @if (!empty($props['background_image']))
        <div class="absolute inset-0 opacity-10 bg-cover bg-center" style="background-image: url('{{ Storage::disk('public')->url($props['background_image']) }}')"></div>
    @endif

    <div class="relative">
        <p class="text-sm uppercase tracking-[0.2em] text-slate-500 mb-3">Welcome</p>
        <h1 class="text-3xl md:text-4xl font-bold text-slate-900 leading-tight">{{ $headline }}</h1>

        @if ($subtitle)
            <p class="mt-4 text-lg text-slate-600 max-w-2xl">{{ $subtitle }}</p>
        @endif

        @if ($supportText)
            <p class="mt-3 text-sm text-slate-500">{{ $supportText }}</p>
        @endif

        @if (($policy['allows_guest_access'] ?? false) && !($session && ($sessionStatus ?? null)?->hasAccess()))
            <form method="POST" action="{{ route('portal.experience.start', $organization->slug) }}" class="mt-8">
                @csrf
                <button type="submit" class="portal-btn-primary text-white px-6 py-3 rounded-xl font-medium shadow-lg">
                    {{ $buttonText }}
                </button>
            </form>
        @endif
    </div>
</div>
