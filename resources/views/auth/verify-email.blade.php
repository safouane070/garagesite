<x-guest-layout>
    <h1 class="mb-3 font-display text-2xl font-bold text-cream">Bevestig je e-mailadres</h1>
    <div class="mb-4 text-sm text-cream/70">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-emerald-300">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Resend Verification Email') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-cream/70 hover:text-cream rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brass-500">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
