<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Internet Access - {{ $organization->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: {{ $settings->primary_color ?? '#0D6EFD' }};
            --secondary-color: {{ $settings->secondary_color ?? '#0A58CA' }};
        }
        .bg-primary { background-color: var(--primary-color); }
        .text-primary { color: var(--primary-color); }
        .border-primary { border-color: var(--primary-color); }
        .hover\:bg-primary:hover { background-color: var(--primary-color); }
        .focus\:ring-primary:focus { --tw-ring-color: var(--primary-color); }
        
        .voucher-card {
            transition: all 0.3s ease;
        }
        .voucher-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .voucher-card.selected {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-color);
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .animate-pulse-custom {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    @if($settings->logo)
                        <img src="{{ $settings->logo }}" alt="{{ $organization->name }}" class="h-10 w-auto">
                    @else
                        <div class="h-10 w-10 bg-primary rounded-lg flex items-center justify-center">
                            <i class="fas fa-wifi text-white text-xl"></i>
                        </div>
                    @endif
                    <h1 class="text-xl font-bold text-gray-900">{{ $organization->name }}</h1>
                </div>
                <div class="text-sm text-gray-500">
                    <i class="fas fa-signal mr-1"></i> Fast & Reliable Internet
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Hero Section -->
        <div class="text-center mb-12">
            <h2 class="text-4xl font-bold text-gray-900 mb-4">Get Connected Instantly</h2>
            <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                Choose a plan that suits your needs. Pay securely with M-Pesa and enjoy instant internet access.
            </p>
        </div>

        <!-- Voucher Selection -->
        <div id="voucher-section" class="mb-8">
            <h3 class="text-2xl font-semibold text-gray-900 mb-6">Select Your Plan</h3>
            <div id="vouchers-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Vouchers will be loaded here -->
                <div class="col-span-full text-center py-12">
                    <div class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-primary"></div>
                    <p class="mt-4 text-gray-500">Loading available plans...</p>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div id="payment-section" class="hidden">
            <div class="max-w-md mx-auto bg-white rounded-2xl shadow-lg p-8">
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 rounded-full mb-4">
                        <i class="fas fa-check text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Complete Your Purchase</h3>
                    <p id="selected-voucher-name" class="text-gray-600 mt-1"></p>
                </div>

                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Amount to Pay:</span>
                        <span id="payment-amount" class="text-2xl font-bold text-primary"></span>
                    </div>
                </div>

                <form id="payment-form" class="space-y-4">
                    <div>
                        <label for="phone-number" class="block text-sm font-medium text-gray-700 mb-2">
                            M-Pesa Phone Number
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-phone text-gray-400"></i>
                            </div>
                            <input
                                type="tel"
                                id="phone-number"
                                name="phone_number"
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                                placeholder="07XXXXXXXX"
                                required
                            >
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Enter your M-Pesa registered phone number</p>
                    </div>

                    <button
                        type="submit"
                        id="pay-button"
                        class="w-full bg-primary text-white py-3 px-4 rounded-lg font-semibold hover:opacity-90 transition-opacity flex items-center justify-center space-x-2"
                    >
                        <i class="fas fa-mobile-alt"></i>
                        <span>Pay Now</span>
                    </button>
                </form>

                <div id="payment-processing" class="hidden text-center py-6">
                    <div class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-primary mb-4"></div>
                    <p class="text-gray-600">Initiating payment...</p>
                    <p class="text-sm text-gray-500 mt-2">Check your phone for the M-Pesa prompt</p>
                </div>
            </div>
        </div>

        <!-- Payment Status -->
        <div id="status-section" class="hidden">
            <div class="max-w-md mx-auto bg-white rounded-2xl shadow-lg p-8">
                <div id="status-content"></div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <p class="text-gray-500 text-sm">
                    &copy; {{ date('Y') }} {{ $organization->name }}. All rights reserved.
                </p>
                <div class="flex items-center space-x-4 mt-4 md:mt-0">
                    <div class="flex items-center text-gray-500 text-sm">
                        <i class="fas fa-lock mr-2"></i>
                        Secure Payment
                    </div>
                    <div class="flex items-center text-gray-500 text-sm">
                        <i class="fas fa-bolt mr-2"></i>
                        Instant Access
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script>
        const organizationSlug = '{{ $organization->slug }}';
        let selectedVoucher = null;
        let currentPaymentId = null;

        // Load available vouchers
        async function loadVouchers() {
            try {
                const response = await fetch(`/api/v1/portal/${organizationSlug}/vouchers`);
                const data = await response.json();
                
                if (data.success) {
                    renderVouchers(data.vouchers);
                } else {
                    showError('Failed to load vouchers');
                }
            } catch (error) {
                console.error('Error loading vouchers:', error);
                showError('Failed to load vouchers. Please refresh the page.');
            }
        }

        // Render voucher cards
        function renderVouchers(vouchers) {
            const container = document.getElementById('vouchers-container');
            
            if (vouchers.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full text-center py-12">
                        <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                        <p class="text-gray-500">No plans available at the moment</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = vouchers.map(voucher => `
                <div class="voucher-card bg-white rounded-2xl shadow-md overflow-hidden cursor-pointer border-2 border-transparent"
                     data-voucher-id="${voucher.id}"
                     data-allows-ad-discount="${voucher.allows_ad_discount || false}"
                     data-ad-discount-percentage="${voucher.ad_discount_percentage || 0}"
                     data-ad-discounted-price="${voucher.ad_discounted_price || voucher.final_price}"
                     onclick="selectVoucher(${JSON.stringify(voucher).replace(/"/g, '&quot;')})">
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h4 class="text-xl font-bold text-gray-900">${voucher.name}</h4>
                                <p class="text-gray-500 text-sm mt-1">${voucher.description || ''}</p>
                            </div>
                            <div class="text-right">
                                <div class="text-2xl font-bold text-primary">${voucher.formatted_price}</div>
                                ${voucher.discount_percentage ? `
                                    <div class="text-sm text-green-600 font-medium">
                                        ${voucher.discount_percentage}% OFF
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                        
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-clock w-5 text-gray-400"></i>
                                <span class="ml-2">${formatDuration(voucher.duration_minutes)}</span>
                            </div>
                            ${voucher.data_limit_mb ? `
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-database w-5 text-gray-400"></i>
                                    <span class="ml-2">${voucher.data_limit_mb} MB data</span>
                                </div>
                            ` : `
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-infinity w-5 text-gray-400"></i>
                                    <span class="ml-2">Unlimited data</span>
                                </div>
                            `}
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-laptop w-5 text-gray-400"></i>
                                <span class="ml-2">${voucher.device_limit} device${voucher.device_limit > 1 ? 's' : ''}</span>
                            </div>
                        </div>
                        
                        ${voucher.allows_ad_discount ? `
                            <div class="bg-purple-50 border border-purple-200 rounded-lg p-3 mb-4">
                                <div class="flex items-center text-purple-700">
                                    <i class="fas fa-video mr-2"></i>
                                    <span class="text-sm font-medium">Watch an ad for ${voucher.ad_discount_percentage}% discount</span>
                                </div>
                                <div class="text-purple-600 text-xs mt-1">
                                    Pay ${voucher.formatted_ad_discounted_price} instead of ${voucher.formatted_price}
                                </div>
                            </div>
                        ` : ''}
                        
                        <button class="w-full bg-primary text-white py-3 rounded-lg font-semibold hover:opacity-90 transition-opacity">
                            Select Plan
                        </button>
                    </div>
                </div>
            `).join('');
        }

        // Format duration
        function formatDuration(minutes) {
            if (minutes < 60) {
                return `${minutes} minute${minutes > 1 ? 's' : ''}`;
            }
            const hours = Math.floor(minutes / 60);
            const remainingMinutes = minutes % 60;
            if (remainingMinutes === 0) {
                return `${hours} hour${hours > 1 ? 's' : ''}`;
            }
            return `${hours}h ${remainingMinutes}m`;
        }

        // Select voucher
        function selectVoucher(voucher) {
            selectedVoucher = voucher;
            
            // Update UI
            document.querySelectorAll('.voucher-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelector(`[data-voucher-id="${voucher.id}"]`).classList.add('selected');
            
            // Show payment form
            document.getElementById('voucher-section').classList.add('hidden');
            document.getElementById('payment-section').classList.remove('hidden');
            document.getElementById('selected-voucher-name').textContent = voucher.name;
            document.getElementById('payment-amount').textContent = voucher.formatted_price;
        }

        // Handle payment form submission
        document.getElementById('payment-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const phoneNumber = document.getElementById('phone-number').value;
            
            // Validate phone number
            if (!/^07[0-9]{8}$/.test(phoneNumber)) {
                alert('Please enter a valid phone number (format: 07XXXXXXXX)');
                return;
            }
            
            // Show processing state
            document.getElementById('payment-form').classList.add('hidden');
            document.getElementById('payment-processing').classList.remove('hidden');
            
            try {
                const response = await fetch(`/api/v1/portal/${organizationSlug}/payment/initiate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                    body: JSON.stringify({
                        voucher_id: selectedVoucher.id,
                        phone_number: phoneNumber,
                    }),
                });
                
                const data = await response.json();
                
                if (data.success) {
                    currentPaymentId = data.payment.id;
                    await checkPaymentStatus();
                } else {
                    showError(data.error || 'Payment initiation failed');
                }
            } catch (error) {
                console.error('Payment error:', error);
                showError('Payment failed. Please try again.');
            }
        });

        // Check payment status
        async function checkPaymentStatus() {
            if (!currentPaymentId) return;
            
            try {
                const response = await fetch(`/api/v1/portal/${organizationSlug}/payment/${currentPaymentId}/status`);
                const data = await response.json();
                
                if (data.success) {
                    const status = data.status || data.payment.status;
                    
                    if (status === 'completed') {
                        await completePayment();
                    } else if (status === 'failed') {
                        showPaymentFailed();
                    } else {
                        // Still pending, check again in 3 seconds
                        setTimeout(checkPaymentStatus, 3000);
                    }
                } else {
                    showPaymentFailed();
                }
            } catch (error) {
                console.error('Status check error:', error);
                setTimeout(checkPaymentStatus, 3000);
            }
        }

        // Complete payment and activate
        async function completePayment() {
            try {
                const response = await fetch(`/api/v1/portal/${organizationSlug}/payment/${currentPaymentId}/complete`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess();
                } else {
                    showError(data.error || 'Failed to activate internet access');
                }
            } catch (error) {
                console.error('Completion error:', error);
                showError('Failed to activate internet access');
            }
        }

        // Show success
        function showSuccess() {
            document.getElementById('payment-section').classList.add('hidden');
            document.getElementById('status-section').classList.remove('hidden');
            document.getElementById('status-content').innerHTML = `
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 bg-green-100 rounded-full mb-6">
                        <i class="fas fa-check text-green-600 text-4xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Payment Successful!</h3>
                    <p class="text-gray-600 mb-6">Your internet access is now active.</p>
                    <div class="bg-green-50 rounded-lg p-4 mb-6">
                        <p class="text-green-800 font-medium">You can now browse the internet</p>
                        <p class="text-green-600 text-sm mt-1">Session expires in ${formatDuration(selectedVoucher.duration_minutes)}</p>
                    </div>
                    <button onclick="location.reload()" class="bg-primary text-white py-3 px-6 rounded-lg font-semibold hover:opacity-90">
                        Continue Browsing
                    </button>
                </div>
            `;
        }

        // Show payment failed
        function showPaymentFailed() {
            document.getElementById('payment-processing').classList.add('hidden');
            document.getElementById('payment-form').classList.remove('hidden');
            alert('Payment failed or was cancelled. Please try again.');
        }

        // Show error
        function showError(message) {
            document.getElementById('payment-section').classList.add('hidden');
            document.getElementById('status-section').classList.remove('hidden');
            document.getElementById('status-content').innerHTML = `
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 bg-red-100 rounded-full mb-6">
                        <i class="fas fa-times text-red-600 text-4xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Error</h3>
                    <p class="text-gray-600 mb-6">${message}</p>
                    <button onclick="location.reload()" class="bg-primary text-white py-3 px-6 rounded-lg font-semibold hover:opacity-90">
                        Try Again
                    </button>
                </div>
            `;
        }

        // Initialize
        loadVouchers();
    </script>
</body>
</html>
