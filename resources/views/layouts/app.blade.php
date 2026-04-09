<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>XGate</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#15202b] text-[#e7e9ea] font-sans min-h-screen">

<div class="flex min-h-screen max-w-[1280px] mx-auto">

    {{-- LEFT SIDEBAR --}}
    <aside class="hidden lg:flex flex-col w-[275px] min-w-[275px] sticky top-0 h-screen
                  px-3 py-2 border-r border-[#2f3b46]">

        {{-- Logo --}}
        <div class="px-4 py-3 mb-2">
            <a href="{{ auth()->check() ? route('feed') : '/' }}">
                <span class="text-base font-black text-[#6d28d9]">Mini Social Media - MSM</span>
            </a>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 flex flex-col gap-1">
            @php $nav = [
                ['href' => route('feed'),                                                     'icon' => '🏠', 'label' => 'Home',     'active' => request()->is('feed*')],
                ['href' => auth()->check() ? route('profile.show', auth()->user()) : '#',     'icon' => '👤', 'label' => 'Profile',  'active' => request()->is('profile/' . (auth()->id() ?? '') . '*') && !request()->is('profile/edit*')],
                ['href' => auth()->check() ? route('profile.edit') : '#',                     'icon' => '⚙️',  'label' => 'Settings', 'active' => request()->is('profile/edit*')],
            ]; @endphp

            @foreach($nav as $item)
            <a href="{{ $item['href'] }}"
               class="flex items-center gap-4 px-4 py-3 rounded-full text-[15px] font-medium
                      text-[#e7e9ea] hover:bg-[#22303c] transition-colors duration-150
                      {{ $item['active'] ? 'font-bold' : '' }}">
                <span class="text-xl w-6 text-center">{{ $item['icon'] }}</span>
                <span>{{ $item['label'] }}</span>
            </a>
            @endforeach

            @guest
            <a href="{{ route('login') }}"
               class="flex items-center gap-4 px-4 py-3 rounded-full text-[15px] font-medium
                      text-[#e7e9ea] hover:bg-[#22303c] transition-colors duration-150">
                <span class="text-xl w-6 text-center">🔑</span>
                <span>Sign In</span>
            </a>
            @endguest
        </nav>

        {{-- Post Button --}}
        <a href="{{ route('posts.create') }}"
           class="block text-center bg-[#6d28d9] hover:bg-[#5b21b6] text-white
                  font-bold text-[15px] py-3 px-4 rounded-full my-3 transition-colors">
            Post
        </a>

        {{-- User info --}}
        @auth
        <div class="flex items-center gap-3 px-4 py-3 rounded-full hover:bg-[#22303c]
                    cursor-pointer transition-colors mt-auto">
            <div class="w-10 h-10 rounded-full bg-[#6d28d9] flex items-center
                        justify-center text-white font-bold text-base shrink-0">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-sm truncate">{{ auth()->user()->name }}</p>
                <p class="text-[#8b98a5] text-xs truncate">@{{ auth()->user()->username ?? '' }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit"
                        class="text-xs px-3 py-1.5 rounded-full border border-[#2f3b46]
                               text-[#8b98a5] hover:bg-[#22303c] transition-colors">
                    Out
                </button>
            </form>
        </div>
        @endauth
    </aside>

    {{-- CENTER --}}
    <main class="flex-1 max-w-[600px] min-h-screen border-r border-[#2f3b46]
                 lg:ml-0 pb-16 lg:pb-0">
        {{ $slot }}
    </main>

    {{-- RIGHT SIDEBAR --}}
    <aside class="hidden xl:block w-[350px] min-w-[350px] px-4 py-4">
        @auth
        @livewire('components.who-to-follow')
        @endauth
    </aside>

</div>

{{-- MOBILE BOTTOM NAV --}}
<nav class="lg:hidden fixed bottom-0 left-0 right-0 bg-[#1e2732] border-t
            border-[#2f3b46] flex justify-around items-center py-2 z-50">
    <a href="{{ route('feed') }}"
       class="flex flex-col items-center text-[#8b98a5] text-[10px] gap-1">
        <span class="text-xl">🏠</span>Home
    </a>
    <a href="{{ route('posts.create') }}"
       class="flex flex-col items-center text-[#6d28d9] text-[10px] gap-1">
        <span class="text-2xl font-bold">✚</span>Post
    </a>
    @auth
    <a href="{{ route('profile.show', auth()->user()) }}"
       class="flex flex-col items-center text-[#8b98a5] text-[10px] gap-1">
        <span class="text-xl">👤</span>Profile
    </a>
    <a href="{{ route('profile.edit') }}"
       class="flex flex-col items-center text-[#8b98a5] text-[10px] gap-1">
        <span class="text-xl">⚙️</span>Settings
    </a>
    @endauth
</nav>

@livewireScripts
</body>
</html>
