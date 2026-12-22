<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Dashboard') | Olami Chef Collective</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#F4F7F9] text-[#18181B] flex">
    <!-- Sidebar -->
    <aside class="hidden lg:flex w-64 shrink-0 bg-[#18181B] text-white flex-col justify-between">
        <div>
            <div class="h-20 px-5 flex items-center border-b border-white/10">
                <a href="{{ route('admin.dashboard') }}">
                    <x-logo-horizontal variant="dark" class="h-9 w-auto" />
                </a>
            </div>
            <nav class="p-4 space-y-1 text-xs uppercase tracking-wider font-semibold">
                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Overview</a>
                <a href="{{ route('admin.bookings.index') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.bookings.*') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Bookings</a>
                <a href="{{ route('admin.enquiries.index') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.enquiries.*') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Enquiries</a>
                <a href="{{ route('admin.chefs.index') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.chefs.*') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Chefs</a>
                <a href="{{ route('admin.services.index') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.services.*') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Services</a>
                <a href="{{ route('admin.gallery.index') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.gallery.*') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Gallery</a>
                <a href="{{ route('admin.content.index') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.content.*') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Website Content</a>
                <a href="{{ route('admin.settings.index') }}" class="block px-4 py-3 rounded-xl {{ request()->routeIs('admin.settings.*') ? 'bg-[#F26422] text-white' : 'text-white/75 hover:bg-white/5' }}">Settings</a>
            </nav>
        </div>

        <div class="p-4 border-t border-white/10 space-y-3 text-xs">
            <a href="{{ route('home') }}" target="_blank" class="block px-3 py-2 rounded-lg border border-white/15 text-white/80 hover:text-white text-center">View Public Site ↗</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="w-full py-2 rounded-lg bg-rose-500/15 text-rose-300 hover:bg-rose-500/25">Sign Out</button>
            </form>
        </div>
    </aside>

    <!-- Main -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="lg:hidden bg-[#18181B] text-white px-4 py-3 flex items-center justify-between">
            <x-logo-horizontal variant="dark" class="h-8 w-auto" />
            <div class="flex items-center gap-3 text-xs">
                <a href="{{ route('admin.bookings.index') }}" class="underline">Bookings</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="text-rose-300">Logout</button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-5 sm:p-8 lg:p-10 max-w-7xl w-full mx-auto space-y-6">
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
