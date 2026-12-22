<x-layouts.app>
    <x-page-header :title="__('Choose a new password')"
                   :lead="__('Your new password replaces the old one, and you will be signed in straight away.')" />

    <section class="surface mx-auto max-w-lg p-6" aria-labelledby="reset-heading">
        <h2 id="reset-heading" class="font-serif text-2xl font-medium">{{ __('New password') }}</h2>

        <form class="mt-5 space-y-4" method="POST" action="{{ route('password.update') }}">
            @csrf

            {{-- Shows which account the link was for, and tells a password manager the username. --}}
            <div>
                <label for="email" class="block text-sm" style="color: var(--muted);">{{ __('Email') }}</label>
                <input @error('email') aria-invalid="true" aria-describedby="email-error" @enderror id="email" name="email" type="email" readonly autocomplete="username" value="{{ $email }}"
                       class="mt-1 block w-full rounded-lg border px-3 py-2 text-sm"
                       style="border-color: var(--border); background-color: var(--bg-elevated); color: var(--muted);">
                @error('email')
                    <p id="email-error" class="mt-2 text-sm" style="color: var(--error);">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm" style="color: var(--muted);">{{ __('Password') }}</label>
                <input @error('password') aria-invalid="true" aria-describedby="password-error" @enderror id="password" name="password" type="password" required autofocus autocomplete="new-password"
                       class="mt-1 block w-full rounded-lg border px-3 py-2 text-sm"
                       style="border-color: var(--border); background-color: var(--bg-elevated); color: var(--text);">
                @error('password')
                    <p id="password-error" class="mt-2 text-sm" style="color: var(--error);">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm" style="color: var(--muted);">{{ __('Confirm password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="mt-1 block w-full rounded-lg border px-3 py-2 text-sm"
                       style="border-color: var(--border); background-color: var(--bg-elevated); color: var(--text);">
            </div>

            <button type="submit" class="rounded-lg px-4 py-2 text-sm font-medium"
                    style="background-color: var(--accent-fill); color: var(--on-accent);">
                {{ __('Save new password') }}
            </button>
        </form>
    </section>
</x-layouts.app>
