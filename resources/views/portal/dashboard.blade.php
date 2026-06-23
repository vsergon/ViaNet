@extends('portal.layout')

@section('title', 'Dashboard - ViaNet Portal')

@section('content')
<div class="min-h-[calc(100vh-16rem)] py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">
        <!-- Welcome Section -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Welcome back!</h1>
            <p class="mt-2 text-gray-600">You are connected to ViaNet WiFi</p>
        </div>

        <!-- Session Info Card -->
        <div class="bg-white rounded-lg shadow-xl p-6 mb-8">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900">Current Session</h2>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                    <span class="w-2 h-2 mr-2 bg-green-500 rounded-full animate-pulse"></span>
                    Active
                </span>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <p class="text-sm text-gray-500">Session Started</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $session->session_start ? $session->session_start->format('M d, Y - H:i') : 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Duration</p>
                    <p class="text-lg font-semibold text-gray-900" id="session_duration">--</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Data Used</p>
                    <p class="text-lg font-semibold text-gray-900">Unlimited</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="{{ route('portal.purchase') }}" class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition cursor-pointer">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-8 w-8 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-lg font-semibold text-gray-900">Purchase Voucher</p>
                        <p class="text-sm text-gray-500">Buy more time</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('portal.history') }}" class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition cursor-pointer">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-8 w-8 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-lg font-semibold text-gray-900">Session History</p>
                        <p class="text-sm text-gray-500">View past sessions</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('portal.support') }}" class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition cursor-pointer">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-8 w-8 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-lg font-semibold text-gray-900">Get Support</p>
                        <p class="text-sm text-gray-500">Need help?</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Active Advertisements -->
        @if($advertisements->count() > 0)
        <div class="bg-white rounded-lg shadow-xl p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Sponsored</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($advertisements->take(4) as $ad)
                <div class="border border-gray-200 rounded-lg overflow-hidden hover:shadow-lg transition">
                    @if($ad->image_url)
                    <img src="{{ $ad->image_url }}" alt="{{ $ad->title }}" class="w-full h-48 object-cover">
                    @endif
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900">{{ $ad->title }}</h3>
                        <p class="text-sm text-gray-600 mt-1">{{ Str::limit($ad->description, 100) }}</p>
                        @if($ad->link_url)
                        <a href="{{ $ad->link_url }}" target="_blank" class="mt-3 inline-block text-blue-600 hover:text-blue-500 text-sm font-medium">
                            Learn more →
                        </a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

<script>
// Update session duration every second
@if($session->session_start)
const sessionStart = new Date('{{ $session->session_start->toIso8601String() }}');

function updateDuration() {
    const now = new Date();
    const diff = Math.floor((now - sessionStart) / 1000);
    
    const hours = Math.floor(diff / 3600);
    const minutes = Math.floor((diff % 3600) / 60);
    const seconds = diff % 60;
    
    let duration = '';
    if (hours > 0) {
        duration += hours + 'h ';
    }
    if (minutes > 0 || hours > 0) {
        duration += minutes + 'm ';
    }
    duration += seconds + 's';
    
    document.getElementById('session_duration').textContent = duration;
}

updateDuration();
setInterval(updateDuration, 1000);
@endif
</script>
@endsection
