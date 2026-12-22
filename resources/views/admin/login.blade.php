<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Olami Chef Collective</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#18181B] text-white flex items-center justify-center p-5">
    <div class="w-full max-w-md bg-[#222226] border border-white/10 rounded-3xl p-8 sm:p-10 space-y-7 shadow-2xl">
        <div class="text-center space-y-2">
            <x-logo-primary variant="dark" class="w-48 h-auto mx-auto" />
            <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Administrative Portal</p>
        </div>

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/40 text-xs text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-5">
            @csrf
            <div>
                <label class="block text-xs uppercase tracking-wider text-white/70 mb-1.5">Email Address</label>
                <input type="email" name="email" required value="{{ old('email') }}" placeholder="owner@olamichef.co.za" class="w-full rounded-xl bg-[#18181B] border border-white/15 px-4 py-3 text-sm text-white focus:outline-none focus:border-[#F26422]">
            </div>
            <div>
                <label class="block text-xs uppercase tracking-wider text-white/70 mb-1.5">Password</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full rounded-xl bg-[#18181B] border border-white/15 px-4 py-3 text-sm text-white focus:outline-none focus:border-[#F26422]">
            </div>
            <button type="submit" class="w-full py-3.5 rounded-full bg-[#F26422] text-white text-sm font-semibold hover:bg-[#FF7E42] transition-colors">
                Sign In to Dashboard
            </button>
        </form>

        <div class="text-center pt-2 border-t border-white/10">
            <a href="{{ route('home') }}" class="text-xs text-white/60 hover:text-white">Return to Public Website</a>
        </div>
    </div>
</body>
</html>
