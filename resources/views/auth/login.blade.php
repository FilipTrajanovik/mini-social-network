<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h2 style="font-size:1.25rem;font-weight:700;margin-bottom:1.5rem;color:var(--text-1)">Sign in to your account</h2>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <label for="email" style="display:block;font-size:.875rem;font-weight:500;color:var(--text-2);margin-bottom:.375rem">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   style="width:100%;padding:.625rem .875rem;border-radius:.625rem;border:1px solid var(--border);background:var(--bg-input);color:var(--text-1);font-size:.875rem;outline:none;box-sizing:border-box;"
                   onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div style="margin-top:1rem">
            <label for="password" style="display:block;font-size:.875rem;font-weight:500;color:var(--text-2);margin-bottom:.375rem">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   style="width:100%;padding:.625rem .875rem;border-radius:.625rem;border:1px solid var(--border);background:var(--bg-input);color:var(--text-1);font-size:.875rem;outline:none;box-sizing:border-box;"
                   onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div style="margin-top:1rem;display:flex;align-items:center;gap:.5rem">
            <input id="remember_me" type="checkbox" name="remember"
                   style="width:1rem;height:1rem;accent-color:var(--accent)">
            <label for="remember_me" style="font-size:.875rem;color:var(--text-2)">Remember me</label>
        </div>

        <div style="margin-top:1.5rem">
            <button type="submit"
                    style="width:100%;padding:.75rem;border-radius:.625rem;background:var(--accent);color:#fff;font-weight:600;font-size:.875rem;border:none;cursor:pointer;"
                    onmouseover="this.style.background='var(--accent-h)'" onmouseout="this.style.background='var(--accent)'">
                Sign In
            </button>
        </div>

        <div style="margin-top:1.25rem;display:flex;justify-content:space-between;align-items:center;font-size:.8125rem;">
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" style="color:var(--text-2)" onmouseover="this.style.color='var(--text-1)'" onmouseout="this.style.color='var(--text-2)'">Forgot password?</a>
            @endif
            <a href="{{ route('register') }}" style="color:var(--accent);font-weight:600;" onmouseover="this.style.opacity='.8'" onmouseout="this.style.opacity='1'">Create an account →</a>
        </div>
    </form>
</x-guest-layout>
