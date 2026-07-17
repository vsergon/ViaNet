@php
    $renderer = app(\App\Domains\Portal\PortalBlockRenderer::class);
    $props = $block['props'] ?? [];
@endphp

<div class="{{ $renderer->cardClasses($block['style']) }} p-6 portal-prose">
    @if (!empty($props['title']))
        <h2 class="text-lg font-semibold text-slate-900 mb-4">{{ $props['title'] }}</h2>
    @endif

    {!! $props['body'] ?? '' !!}
</div>
