<x-guest-layout>
    <h2 style="font-size:1.25rem;font-weight:700;margin-bottom:1.5rem;color:var(--text-1)">Create your account</h2>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <label for="name" style="display:block;font-size:.875rem;font-weight:500;color:var(--text-2);margin-bottom:.375rem">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   style="width:100%;padding:.625rem .875rem;border-radius:.625rem;border:1px solid var(--border);background:var(--bg-input);color:var(--text-1);font-size:.875rem;outline:none;box-sizing:border-box;"
                   onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'">
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div style="margin-top:1rem">
            <label for="email" style="display:block;font-size:.875rem;font-weight:500;color:var(--text-2);margin-bottom:.375rem">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   style="width:100%;padding:.625rem .875rem;border-radius:.625rem;border:1px solid var(--border);background:var(--bg-input);color:var(--text-1);font-size:.875rem;outline:none;box-sizing:border-box;"
                   onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div style="margin-top:1rem">
            <label for="password" style="display:block;font-size:.875rem;font-weight:500;color:var(--text-2);margin-bottom:.375rem">Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   style="width:100%;padding:.625rem .875rem;border-radius:.625rem;border:1px solid var(--border);background:var(--bg-input);color:var(--text-1);font-size:.875rem;outline:none;box-sizing:border-box;"
                   onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div style="margin-top:1rem">
            <label for="password_confirmation" style="display:block;font-size:.875rem;font-weight:500;color:var(--text-2);margin-bottom:.375rem">Confirm Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   style="width:100%;padding:.625rem .875rem;border-radius:.625rem;border:1px solid var(--border);background:var(--bg-input);color:var(--text-1);font-size:.875rem;outline:none;box-sizing:border-box;"
                   onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'">
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div style="margin-top:1.5rem">
            <button type="submit"
                    style="width:100%;padding:.75rem;border-radius:.625rem;background:var(--accent);color:#fff;font-weight:600;font-size:.875rem;border:none;cursor:pointer;"
                    onmouseover="this.style.background='var(--accent-h)'" onmouseout="this.style.background='var(--accent)'">
                Register
            </button>
        </div>

        <div style="margin-top:1.25rem;text-align:center;font-size:.8125rem;">
            <a href="{{ route('login') }}" style="color:var(--text-2)" onmouseover="this.style.color='var(--text-1)'" onmouseout="this.style.color='var(--text-2)'">Already have an account? Sign in</a>
        </div>
    </form>
</x-guest-layout>
