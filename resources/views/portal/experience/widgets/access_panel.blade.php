@php
    $renderer = app(\App\Domains\Portal\PortalBlockRenderer::class);
@endphp

<div class="{{ $renderer->cardClasses($block['style']) }} p-6 md:p-8" x-data="{ tab: '{{ ($policy['allows_guest_access'] ?? false) ? 'guest' : 'member' }}' }">
    <h2 class="text-xl font-semibold text-slate-900 mb-2">Connect to Internet</h2>
    <p class="text-sm text-slate-600 mb-6">Choose how you would like to access the network.</p>

    <div class="flex flex-wrap gap-2 mb-6">
        @if ($policy['allows_guest_access'] ?? false)
            <button type="button" @click="tab = 'guest'"
                    :class="tab === 'guest' ? 'portal-btn-primary text-white' : 'bg-slate-100 text-slate-700'"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition">
                Guest Access
            </button>
        @endif

        @if ($policy['allows_member_login'] ?? false)
            <button type="button" @click="tab = 'member'"
                    :class="tab === 'member' ? 'portal-btn-primary text-white' : 'bg-slate-100 text-slate-700'"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition">
                Member Login
            </button>
        @endif

        <button type="button" @click="tab = 'voucher'"
                :class="tab === 'voucher' ? 'portal-btn-primary text-white' : 'bg-slate-100 text-slate-700'"
                class="px-4 py-2 rounded-lg text-sm font-medium transition">
            Voucher Code
        </button>
    </div>

    @if ($policy['allows_guest_access'] ?? false)
        <div x-show="tab === 'guest'" x-cloak>
            <p class="text-sm text-slate-600 mb-4">Continue as a guest. You may need to accept terms or view a short advertisement.</p>
            <form method="POST" action="{{ route('portal.experience.start', $organization->slug) }}">
                @csrf
                <button type="submit" class="w-full portal-btn-primary text-white px-4 py-3 rounded-xl font-medium">
                    Continue as Guest
                </button>
            </form>
        </div>
    @endif

    @if ($policy['allows_member_login'] ?? false)
        <div x-show="tab === 'member'" x-cloak>
            <form method="POST" action="{{ route('portal.experience.login.member', $organization->slug) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="member_number" class="block text-sm font-medium text-slate-700 mb-1">Member Number</label>
                    <input type="text" name="member_number" id="member_number" value="{{ old('member_number') }}" required
                           class="w-full rounded-xl border-slate-300 focus:border-[color:var(--portal-primary)] focus:ring-[color:var(--portal-primary)]">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" id="password" required
                           class="w-full rounded-xl border-slate-300 focus:border-[color:var(--portal-primary)] focus:ring-[color:var(--portal-primary)]">
                </div>
                @error('credentials')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
                <button type="submit" class="w-full portal-btn-primary text-white px-4 py-3 rounded-xl font-medium">
                    Sign In
                </button>
            </form>
        </div>
    @endif

    <div x-show="tab === 'voucher'" x-cloak>
        <form method="POST" action="{{ route('portal.experience.login.voucher', $organization->slug) }}" class="space-y-4">
            @csrf
            <div>
                <label for="voucher" class="block text-sm font-medium text-slate-700 mb-1">Voucher Code</label>
                <input type="text" name="voucher" id="voucher" value="{{ old('voucher') }}" required
                       class="w-full rounded-xl border-slate-300 uppercase focus:border-[color:var(--portal-primary)] focus:ring-[color:var(--portal-primary)]"
                       placeholder="Enter voucher code">
            </div>
            @error('voucher')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
            <button type="submit" class="w-full portal-btn-primary text-white px-4 py-3 rounded-xl font-medium">
                Redeem Voucher
            </button>
        </form>
    </div>
</div>
