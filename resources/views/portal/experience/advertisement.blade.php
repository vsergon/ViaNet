@extends('portal.experience.layout')

@section('title', $branding->organizationName.' — Advertisement')

@section('content')
@php
    $mediaUrl = $advertisement->file_path
        ? (str_starts_with($advertisement->file_path, 'http')
            ? $advertisement->file_path
            : \Illuminate\Support\Facades\Storage::disk('public')->url($advertisement->file_path))
        : null;
@endphp

<div class="max-w-3xl mx-auto">
    <div class="portal-card portal-card-premium p-8 md:p-10" x-data="adViewer({{ $minimumWatchSeconds }})">
        <p class="text-sm uppercase tracking-[0.2em] text-slate-500 mb-3">Step 3 of 5</p>
        <h1 class="text-3xl font-bold text-slate-900 mb-2">{{ $advertisement->title }}</h1>

        @if ($advertisement->description)
            <p class="text-slate-600 mb-6">{{ $advertisement->description }}</p>
        @endif

        <div class="rounded-2xl overflow-hidden bg-slate-900 aspect-video flex items-center justify-center mb-6">
            @if ($mediaUrl && $advertisement->media_type === 'video')
                <video x-ref="video" class="w-full h-full object-cover" src="{{ $mediaUrl }}" muted playsinline @timeupdate="trackWatch"></video>
            @elseif ($mediaUrl)
                <img src="{{ $mediaUrl }}" alt="{{ $advertisement->title }}" class="w-full h-full object-cover">
            @else
                <div class="text-white/80 p-8 text-center">
                    <p class="text-lg font-medium">{{ $advertisement->title }}</p>
                    <p class="text-sm mt-2">Please wait while the advertisement loads.</p>
                </div>
            @endif
        </div>

        <div class="mb-6">
            <div class="flex justify-between text-sm text-slate-600 mb-2">
                <span>Watch progress</span>
                <span x-text="`${secondsWatched}s / ${minimumSeconds}s`"></span>
            </div>
            <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                <div class="h-full portal-btn-primary transition-all duration-300"
                     :style="`width: ${Math.min(100, (secondsWatched / minimumSeconds) * 100)}%`"></div>
            </div>
        </div>

        <form method="POST" action="{{ route('portal.experience.ad.complete', $organization->slug) }}">
            @csrf
            <input type="hidden" name="impression_id" value="{{ $impressionId }}">
            <input type="hidden" name="seconds_watched" :value="secondsWatched">

            <button type="submit"
                    :disabled="secondsWatched < minimumSeconds"
                    class="w-full px-4 py-3 rounded-xl font-medium transition disabled:opacity-50 disabled:cursor-not-allowed portal-btn-primary text-white">
                Continue to Internet Access
            </button>
        </form>

        @error('advertisement')
            <p class="text-sm text-red-600 mt-4">{{ $message }}</p>
        @enderror
    </div>
</div>
@endsection

@push('scripts')
<script>
    function adViewer(minimumSeconds) {
        return {
            minimumSeconds,
            secondsWatched: 0,
            interval: null,
            init() {
                this.interval = setInterval(() => {
                    if (this.secondsWatched < this.minimumSeconds) {
                        this.secondsWatched += 1;
                    }
                }, 1000);
            },
            trackWatch() {
                if (this.$refs.video) {
                    this.secondsWatched = Math.max(this.secondsWatched, Math.floor(this.$refs.video.currentTime));
                }
            }
        }
    }
</script>
@endpush
