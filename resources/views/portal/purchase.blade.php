@extends('portal.layout')

@section('title', 'Purchase Voucher - ViaNet Portal')

@section('content')
<div class="min-h-[calc(100vh-16rem)] py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-extrabold text-gray-900">Purchase WiFi Voucher</h2>
            <p class="mt-2 text-sm text-gray-600">Choose a package that suits your needs</p>
        </div>

        <!-- Pricing Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <!-- 1 Hour Package -->
            <div class="bg-white rounded-lg shadow-lg p-6 border-2 border-transparent hover:border-blue-500 transition cursor-pointer" onclick="selectPackage('1_hour', 50)">
                <div class="text-center">
                    <h3 class="text-lg font-semibold text-gray-900">1 Hour</h3>
                    <p class="mt-4 text-4xl font-extrabold text-gray-900">KES 50</p>
                    <p class="mt-2 text-sm text-gray-500">Perfect for quick browsing</p>
                    <ul class="mt-6 space-y-3 text-sm text-gray-600">
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            60 minutes access
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Unlimited data
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            High-speed connection
                        </li>
                    </ul>
                </div>
            </div>

            <!-- 6 Hours Package -->
            <div class="bg-white rounded-lg shadow-xl p-6 border-2 border-blue-500 relative transform scale-105" onclick="selectPackage('6_hours', 200)">
                <div class="absolute top-0 right-0 bg-blue-500 text-white text-xs font-bold px-3 py-1 rounded-bl-lg">
                    POPULAR
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-semibold text-gray-900">6 Hours</h3>
                    <p class="mt-4 text-4xl font-extrabold text-gray-900">KES 200</p>
                    <p class="mt-2 text-sm text-gray-500">Best value for regular use</p>
                    <ul class="mt-6 space-y-3 text-sm text-gray-600">
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            6 hours access
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Unlimited data
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            High-speed connection
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Save KES 100
                        </li>
                    </ul>
                </div>
            </div>

            <!-- 24 Hours Package -->
            <div class="bg-white rounded-lg shadow-lg p-6 border-2 border-transparent hover:border-blue-500 transition cursor-pointer" onclick="selectPackage('24_hours', 500)">
                <div class="text-center">
                    <h3 class="text-lg font-semibold text-gray-900">24 Hours</h3>
                    <p class="mt-4 text-4xl font-extrabold text-gray-900">KES 500</p>
                    <p class="mt-2 text-sm text-gray-500">Full day unlimited access</p>
                    <ul class="mt-6 space-y-3 text-sm text-gray-600">
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            24 hours access
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Unlimited data
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            High-speed connection
                        </li>
                        <li class="flex items-center">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Save KES 700
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="bg-white rounded-lg shadow-xl p-8">
            <h3 class="text-xl font-semibold text-gray-900 mb-6">Complete Your Purchase</h3>
            
            <form method="POST" action="{{ route('portal.payment.initiate') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="package_type" id="package_type" value="">
                <input type="hidden" name="amount" id="amount" value="">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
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
                        <label for="email" class="block text-sm font-medium text-gray-700">Email (Optional)</label>
                        <div class="mt-1 relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                                </svg>
                            </div>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                placeholder="your@email.com"
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                value="{{ old('email') }}">
                        </div>
                        @error('email')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Selected Package Display -->
                <div id="selected_package" class="bg-blue-50 border border-blue-200 rounded-md p-4 hidden">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm font-medium text-blue-900">Selected Package</p>
                            <p class="text-lg font-bold text-blue-700" id="package_display">-</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-medium text-blue-900">Amount</p>
                            <p class="text-lg font-bold text-blue-700" id="amount_display">KES 0</p>
                        </div>
                    </div>
                </div>

                <div>
                    <button type="submit" id="pay_button" disabled class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        Pay with M-PESA
                    </button>
                    <p class="mt-2 text-xs text-gray-500 text-center">You will receive an M-PESA prompt on your phone</p>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function selectPackage(packageType, amount) {
    document.getElementById('package_type').value = packageType;
    document.getElementById('amount').value = amount;
    
    const packageNames = {
        '1_hour': '1 Hour Access',
        '6_hours': '6 Hours Access',
        '24_hours': '24 Hours Access'
    };
    
    document.getElementById('package_display').textContent = packageNames[packageType];
    document.getElementById('amount_display').textContent = 'KES ' + amount;
    document.getElementById('selected_package').classList.remove('hidden');
    document.getElementById('pay_button').disabled = false;
}
</script>
@endsection
