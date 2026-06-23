@extends('portal.layout')

@section('title', 'Verify OTP - ViaNet Portal')

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <svg class="mx-auto h-16 w-16 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/>
            </svg>
            <h2 class="mt-6 text-3xl font-extrabold text-gray-900">Verify OTP</h2>
            <p class="mt-2 text-sm text-gray-600">Enter the code sent to your phone</p>
        </div>

        <div class="bg-white rounded-lg shadow-xl p-8">
            <form method="POST" action="{{ route('portal.verify.otp') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="phone" value="{{ $phone }}">
                
                <div>
                    <label for="otp" class="block text-sm font-medium text-gray-700">One-Time Password</label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/>
                            </svg>
                        </div>
                        <input 
                            type="text" 
                            name="otp" 
                            id="otp" 
                            required
                            maxlength="6"
                            pattern="[0-9]{6}"
                            placeholder="123456"
                            class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 sm:text-sm text-center text-2xl tracking-widest"
                            autofocus>
                    </div>
                    @error('otp')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
                        Verify & Connect
                    </button>
                </div>

                <div class="text-center">
                    <p class="text-sm text-gray-600">Didn't receive the code?</p>
                    <button type="button" onclick="resendOtp()" class="text-blue-600 hover:text-blue-500 font-medium text-sm transition">
                        Resend OTP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resendOtp() {
    window.location.href = "{{ route('portal.resend.otp', ['phone' => $phone]) }}";
}
</script>
@endsection
