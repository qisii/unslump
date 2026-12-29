<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $mode = 'login';
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $remember = true;

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'register' ? 'register' : 'login';
        $this->reset('password', 'password_confirmation');
        $this->resetValidation();
    }

    public function login()
    {
        $request = $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        # Check number of attempts. Limit sign-ups from one IP address
        $key = 'login:'.request()->ip();

        if(RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if(!Auth::attempt($request, $this->remember)) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        } // Auth::attempt() checks the email and password, and if they match, it logs the user in right there. It then returns true.

        RateLimiter::clear($key);
        session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function register()
    {
        # Validate
        $request = $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|ends_with:@unslump.com|unique:users,email',
            'password' => ['required', 'confirmed', Password::defaults()],
        ],
        [
            'email.ends_with' => 'Only @unslump.com email addressed are allowed.'
        ]);

        # Check number of attempts. Limit sign-ups from one IP address
        $key = 'register:'.request()->ip();

        if(RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many sign-ups. Please try again later.']);
        }

        RateLimiter::hit($key, 3600);

        # Create user and login
        Auth::login(User::create($request));
        session()->regenerate();        

        return redirect()->route('dashboard');
    }

    public function demoLogin()
    {
        
    }
};
?>

<main class="min-h-screen items-center justify-center bg-paper px-4 py-12 text-ink">
    @php
        $label = 'text-xs font-semibold uppercase tracking-wider text-muted';
        $input = 'mt-1 w-full rounded-xl border border-sand bg-paper px-3 py-2 text-sm';
    @endphp

    <div class="flex w-full flex-col items-center motion-safe:animate-fade-up">
        <div class="flex size-14 items-center justify-center mx-auto rounded-2xl bg-charcoal text-paper shadow-md">
            <x-heroicon-o-book-open class="size-7" />
        </div>
        <h1 class="mt-4 text-center font-editorial text-4xl font-bold">Unslump</h1>
        <p class="mt-2 text-center text-sm text-muted">Your private reading sanctuary &amp; yearly book wrapped.</p>

        {{-- <div class="mx-auto mt-7 w-full max-w-md rounded-2xl border border-sand bg-cardbg p-7 shadow-xs sm:p-8"> --}}
            <div wire:key="card-{{ $mode }}"
     class="mx-auto mt-7 w-full max-w-md rounded-2xl border border-sand bg-cardbg p-7 shadow-xs sm:p-8 motion-safe:animate-fade-up">
            <div class="flex items-center justify-between gap-3 border-b border-hairline pb-4">
                <div>
                    <h2 class="font-semibold">{{ $mode === 'login' ? 'Reader Sign In' : 'Create Account' }}</h2>
                    <p class="text-xs text-muted">{{ $mode === 'login' ? 'Welcome back to your shelf' : 'Start your reading shelf' }}</p>
                </div>
                <span class="flex shrink-0 items-center gap-2 rounded-full border border-sand bg-cream px-3 py-1 text-xs text-muted">
                    <span class="size-1.5 rounded-full bg-sage"></span> Unslump Reader
                </span>
            </div>

            <form wire:submit="{{ $mode }}" wire:key="form-{{ $mode }}" class="mt-5 space-y-4">
                @if ($mode === 'register')
                    <div>
                        <label for="name" class="{{ $label }}">Full Name</label>
                        <input id="name" type="text" wire:model="name" autocomplete="name" required class="{{ $input }}">
                        @error('name') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label for="email" class="{{ $label }}">Email Address</label>
                    <input id="email" type="email" wire:model="email" autocomplete="username" required class="{{ $input }}" placeholder="email@unslump.com">
                    @error('email') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="{{ $label }}">Password</label>
                    <input id="password" type="password" wire:model="password" required class="{{ $input }}"
                        autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}">
                    @error('password') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                @if ($mode === 'register')
                    <div>
                        <label for="password_confirmation" class="{{ $label }}">Confirm Password</label>
                        <input id="password_confirmation" type="password" wire:model="password_confirmation"
                            autocomplete="new-password" required class="{{ $input }}">
                    </div>
                @else
                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" wire:model="remember" class="size-3.5"> Keep session active
                    </label>
                @endif

                <button type="submit" wire:loading.attr="disabled"
                        class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-charcoal py-2.5 text-sm font-semibold text-paper hover:bg-ink disabled:opacity-60">
                    {{ $mode === 'login' ? 'Enter Sanctuary' : 'Create Account' }}
                    <x-heroicon-o-arrow-right class="size-4" />
                </button>

                @if ($mode === 'login' && app()->isLocal())
                    <button type="button" wire:click="demoLogin"
                            class="w-full cursor-pointer rounded-xl border border-sand bg-cream py-2.5 text-sm font-medium">
                        One-Click Demo: Sign In as Reader
                    </button>
                @endif
            </form>

            <p class="mt-5 text-center text-xs text-muted">
                {{ $mode === 'login' ? 'New to Unslump?' : 'Already have an account?' }}
                <button type="button" wire:click="setMode('{{ $mode === 'login' ? 'register' : 'login' }}')"
                        class="cursor-pointer font-semibold text-ink underline">
                    {{ $mode === 'login' ? 'Create an account' : 'Sign in' }}
                </button>
            </p>
        </div>

        <p class="mt-5 text-center text-xs text-muted">One chapter a day keeps the slump away.</p>
    </div>
</main>