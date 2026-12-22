<x-layouts.app>
    <x-page-header :title="__('Reset your password')"
                   :lead="__('Enter the email address for your account and we will send you a link to choose a new password.')" />

    <section class="surface mx-auto max-w-lg p-6" aria-labelledby="forgot-heading">
        <h2 id="forgot-heading" class="font-serif text-2xl font-medium">{{ __('Email me a link') }}</h2>

        @if (session('status'))
            <p role="status" class="mt-4 text-sm" style="color: var(--text);">{{ session('status') }}</p>
        @endif

        <form class="mt-5 space-y-4" method="POST" action="{{ route('password.email') }}">
            @csrf

            <div>
                <label for="email" class="block text-sm" style="color: var(--muted);">{{ __('Email') }}</label>
                <input @error('email') aria-invalid="true" aria-describedby="email-error" @enderror id="email" name="email" type="email" required autofocus autocomplete="email" value="{{ old('email') }}"
                       class="mt-1 block w-full rounded-lg border px-3 py-2 text-sm"
                       style="border-color: var(--border); background-color: var(--bg-elevated); color: var(--text);">
                @error('email')
                    <p id="email-error" class="mt-2 text-sm" style="color: var(--error);">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="rounded-lg px-4 py-2 text-sm font-medium"
                    style="background-color: var(--accent-fill); color: var(--on-accent);">
                {{ __('Send reset link') }}
            </button>
        </form>

        <p class="mt-5 text-sm" style="color: var(--muted);">
            {{ __('Remembered it?') }} <a class="underline" style="color: var(--link);" href="{{ route('login') }}">{{ __('Sign in') }}</a>
        </p>
    </section>
</x-layouts.app>
