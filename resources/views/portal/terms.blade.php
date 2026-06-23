@extends('portal.layout')

@section('title', 'Terms of Service - ViaNet Portal')

@section('content')
<div class="min-h-[calc(100vh-16rem)] py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-lg shadow-xl p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-6">Terms of Service</h1>
            
            <div class="prose prose-blue max-w-none">
                <p class="text-gray-600 mb-6">Last updated: {{ date('F j, Y') }}</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">1. Acceptance of Terms</h2>
                <p class="text-gray-600 mb-4">By accessing and using the ViaNet WiFi service, you agree to be bound by these Terms of Service. If you do not agree to these terms, please do not use our service.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">2. Description of Service</h2>
                <p class="text-gray-600 mb-4">ViaNet provides wireless internet access services to users through our captive portal system. The service is provided on an "as is" basis without warranties of any kind.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">3. User Responsibilities</h2>
                <ul class="list-disc pl-6 text-gray-600 mb-4 space-y-2">
                    <li>Users must comply with all applicable laws and regulations</li>
                    <li>Users shall not use the service for illegal activities</li>
                    <li>Users shall not attempt to compromise network security</li>
                    <li>Users shall not distribute malware or viruses</li>
                    <li>Users shall respect the privacy of other users</li>
                </ul>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">4. Privacy and Data Collection</h2>
                <p class="text-gray-600 mb-4">We collect and process user data in accordance with our Privacy Policy. By using our service, you consent to the collection and use of your data as described in our Privacy Policy.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">5. Payment Terms</h2>
                <p class="text-gray-600 mb-4">Payment for WiFi access is processed through M-PESA. All payments are non-refundable unless required by law. Users are responsible for ensuring they have sufficient funds before initiating a payment.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">6. Service Availability</h2>
                <p class="text-gray-600 mb-4">We do not guarantee uninterrupted service. We reserve the right to suspend or terminate service for maintenance, upgrades, or any other reason without prior notice.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">7. Limitation of Liability</h2>
                <p class="text-gray-600 mb-4">ViaNet shall not be liable for any indirect, incidental, special, or consequential damages arising from the use or inability to use our service.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">8. Modifications to Terms</h2>
                <p class="text-gray-600 mb-4">We reserve the right to modify these terms at any time. Continued use of the service after modifications constitutes acceptance of the updated terms.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">9. Contact Information</h2>
                <p class="text-gray-600 mb-4">For questions about these terms, please contact us at support@vianet.com</p>
            </div>

            <!-- Accept Terms Form -->
            @if($acceptanceRequired)
            <form method="POST" action="{{ route('portal.accept.terms') }}" class="mt-8 pt-8 border-t border-gray-200">
                @csrf
                <div class="flex items-start">
                    <div class="flex items-center h-5">
                        <input 
                            id="accept_terms" 
                            name="accept_terms" 
                            type="checkbox" 
                            required
                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded">
                    </div>
                    <div class="ml-3 text-sm">
                        <label for="accept_terms" class="font-medium text-gray-700">
                            I have read and agree to the Terms of Service
                        </label>
                    </div>
                </div>

                <div class="mt-6">
                    <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
                        Accept & Continue
                    </button>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
