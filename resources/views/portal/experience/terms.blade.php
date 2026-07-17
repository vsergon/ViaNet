@extends('portal.experience.layout')

@section('title', $branding->organizationName.' — Terms')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="portal-card portal-card-premium p-8 md:p-10">
        <p class="text-sm uppercase tracking-[0.2em] text-slate-500 mb-3">Step 2 of 5</p>
        <h1 class="text-3xl font-bold text-slate-900 mb-2">Terms of Service</h1>
        <p class="text-slate-600 mb-8">Please review and accept our terms before connecting.</p>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6 max-h-80 overflow-y-auto portal-prose mb-8">
            {!! $termsBody !!}
        </div>

        <form method="POST" action="{{ route('portal.experience.terms.accept', $organization->slug) }}" class="space-y-4">
            @csrf
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" required class="mt-1 rounded border-slate-300 text-[color:var(--portal-primary)] focus:ring-[color:var(--portal-primary)]">
                <span>I have read and agree to the terms of service.</span>
            </label>

            <button type="submit" class="w-full portal-btn-primary text-white px-4 py-3 rounded-xl font-medium">
                Accept & Continue
            </button>
        </form>
    </div>
</div>
@endsection
