@extends('portal.experience.layout')

@section('title', $branding->organizationName.' — Welcome')

@section('content')
<div class="space-y-8">
    @if ($branding->bannerUrl)
        <div class="rounded-2xl overflow-hidden shadow-lg">
            <img src="{{ $branding->bannerUrl }}" alt="{{ $branding->organizationName }}" class="w-full h-48 md:h-64 object-cover">
        </div>
    @endif

    @if ($session && $sessionStatus?->hasAccess())
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <p class="text-emerald-800 font-semibold">You are connected</p>
                <p class="text-emerald-700 text-sm mt-1">Your internet session is active.</p>
            </div>
            <a href="{{ route('portal.experience.dashboard', $organization->slug) }}"
               class="inline-flex justify-center portal-btn-primary text-white px-5 py-2.5 rounded-xl text-sm font-medium">
                View Session
            </a>
        </div>
    @endif

    <div class="grid grid-cols-12 gap-6">
        @foreach ($blocks as $block)
            @php
                $widgetView = 'portal.experience.widgets.'.$block['type'];
            @endphp

            @if (view()->exists($widgetView))
                <div class="{{ app(\App\Domains\Portal\PortalBlockRenderer::class)->sizeClasses($block['size']) }}">
                    @include($widgetView, [
                        'block' => $block,
                        'organization' => $organization,
                        'branding' => $branding,
                        'policy' => $policy,
                        'notices' => $notices,
                        'session' => $session,
                        'sessionStatus' => $sessionStatus,
                    ])
                </div>
            @endif
        @endforeach
    </div>
</div>
@endsection
