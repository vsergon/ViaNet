@extends('portal.layout')

@section('title', 'Login - ViaNet Portal')

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <svg class="mx-auto h-16 w-16 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
            </svg>
            <h2 class="mt-6 text-3xl font-extrabold text-gray-900">Connect to WiFi</h2>
            <p class="mt-2 text-sm text-gray-600">Choose your preferred login method</p>
        </div>

        <!-- Login Method Tabs -->
        <div x-data="{ activeTab: 'phone' }" class="bg-white rounded-lg shadow-xl p-8">
            <!-- Tab Navigation -->
            <div class="flex border-b border-gray-200 mb-6">
                <button 
                    @click="activeTab = 'phone'"
                    :class="activeTab === 'phone' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="flex-1 py-2 px-4 text-center border-b-2 font-medium transition">
                    Phone Number
                </button>
                <button 
                    @click="activeTab = 'voucher'"
                    :class="activeTab === 'voucher' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="flex-1 py-2 px-4 text-center border-b-2 font-medium transition">
                    Voucher Code
                </button>
            </div>

            <!-- Phone Login Form -->
            <div x-show="activeTab === 'phone'" x-transition>
                <form method="POST" action="{{ route('portal.login.phone') }}" class="space-y-6">
                    @csrf
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                        <div class="mt-1 relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                                </svg>
                            </div>
                            <input 
                                type="tel" 
                                name="phone" 
                                id="phone" 
                                required
                                placeholder="07XXXXXXXX or 2547XXXXXXXX"
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                value="{{ old('phone') }}">
                        </div>
                        @error('phone')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
                            Send OTP
                        </button>
                    </div>
                </form>
            </div>

            <!-- Voucher Login Form -->
            <div x-show="activeTab === 'voucher'" x-transition style="display: none;">
                <form method="POST" action="{{ route('portal.login.voucher') }}" class="space-y-6">
                    @csrf
                    <div>
                        <label for="voucher" class="block text-sm font-medium text-gray-700">Voucher Code</label>
                        <div class="mt-1 relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M22 10V6a2 2 0 00-2-2H4c-1.1 0-2 .9-2 2v4c1.1 0 1.99.9 1.99 2s-.89 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2s.9-2 2-2zm-9 7.5h-2v-2h2v2zm0-4.5h-2v-2h2v2zm0-4.5h-2v-2h2v2z"/>
                                </svg>
                            </div>
                            <input 
                                type="text" 
                                name="voucher" 
                                id="voucher" 
                                required
                                placeholder="Enter your voucher code"
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 sm:text-sm uppercase"
                                value="{{ old('voucher') }}">
                        </div>
                        @error('voucher')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
                            Connect
                        </button>
                    </div>
                </form>
            </div>

            <!-- Purchase Voucher Link -->
            <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">Don't have a voucher?</p>
                <a href="{{ route('portal.purchase') }}" class="text-blue-600 hover:text-blue-500 font-medium text-sm transition">
                    Purchase one here
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
