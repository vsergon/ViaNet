@extends('portal.experience.layout')

@section('title', $branding->organizationName.' — Session')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="portal-card portal-card-modern p-8">
        <h1 class="text-2xl font-bold text-slate-900 mb-2">Your Session</h1>
        <p class="text-slate-600">Track your current WiFi connection details.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="portal-card portal-card-minimal p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">Status</p>
            <p class="text-lg font-semibold text-slate-900 mt-1">{{ $sessionStatus->label() }}</p>
        </div>
        <div class="portal-card portal-card-minimal p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">Login Method</p>
            <p class="text-lg font-semibold text-slate-900 mt-1">{{ ucfirst(str_replace('_', ' ', $session->login_method ?? 'guest')) }}</p>
        </div>
        <div class="portal-card portal-card-minimal p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">Device MAC</p>
            <p class="text-lg font-semibold text-slate-900 mt-1">{{ $session->device_mac ?? 'Unknown' }}</p>
        </div>
        <div class="portal-card portal-card-minimal p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">IP Address</p>
            <p class="text-lg font-semibold text-slate-900 mt-1">{{ $session->ip_address ?? 'Unknown' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('portal.experience.logout', $organization->slug) }}">
        @csrf
        <button type="submit" class="w-full px-4 py-3 rounded-xl font-medium border border-red-200 text-red-700 hover:bg-red-50">
            End Session
        </button>
    </form>
</div>
@endsection
