@extends('portal.experience.layout')

@section('title', $branding->organizationName.' — Connected')

@section('content')
<div class="max-w-3xl mx-auto text-center">
    <div class="portal-card portal-card-premium p-10 md:p-12">
        <div class="mx-auto h-16 w-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-6">
            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <p class="text-sm uppercase tracking-[0.2em] text-slate-500 mb-3">Step 5 of 5</p>
        <h1 class="text-3xl font-bold text-slate-900 mb-3">
            {{ $page?->content['headline'] ?? 'You are connected!' }}
        </h1>
        <p class="text-slate-600 mb-8">
            {{ $page?->content['subtitle'] ?? 'Enjoy your internet access. You can browse freely now.' }}
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-left mb-8">
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-wide text-slate-500">Session started</p>
                <p class="font-medium text-slate-900 mt-1">{{ $session->session_start?->format('M j, Y g:i A') }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-wide text-slate-500">Expires</p>
                <p class="font-medium text-slate-900 mt-1">{{ $session->session_end?->format('M j, Y g:i A') ?? 'Open session' }}</p>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('portal.experience.dashboard', $organization->slug) }}"
               class="portal-btn-primary text-white px-6 py-3 rounded-xl font-medium">
                View Session Details
            </a>
            <form method="POST" action="{{ route('portal.experience.logout', $organization->slug) }}">
                @csrf
                <button type="submit" class="w-full sm:w-auto px-6 py-3 rounded-xl font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">
                    Disconnect
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
