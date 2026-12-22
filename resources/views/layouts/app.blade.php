@php
    $contactInfo = \App\Models\SiteSetting::getValue('contact_info', [
        'business_name' => 'Olami Chef Collective',
        'location' => 'South Africa',
        'concierge_email' => '',
        'concierge_phone' => '',
        'instagram_url' => '',
        'linkedin_url' => '',
        'operating_hours' => 'By Private Appointment · Monday to Sunday',
    ]);
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Olami Chef Collective | Luxury Private Dining & Culinary Staffing South Africa')</title>
    <meta name="description" content="@yield('meta_description', 'Exceptional Chefs. Extraordinary Experiences. Olami Chef Collective offers bespoke private dining, luxury villa culinary residencies, and private chef staffing in South Africa.')">
    <meta property="og:title" content="@yield('title', 'Olami Chef Collective')">
    <meta property="og:description" content="@yield('meta_description', 'Premium culinary staffing, private dining and bespoke culinary experiences in South Africa.')">
    <meta property="og:type" content="website">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ivory: '#FFFFFF',
                        sandstone: '#F4F7F9',
                        obsidian: '#18181B',
                        gold: '#F26422',
                        'gold-light': '#FF7E42',
                        olive: '#E6F2F5',
                        muted: '#64748B',
                        hairline: '#E2E8F0',
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen flex flex-col bg-white text-obsidian font-sans antialiased">

    <!-- Navbar -->
    <header class="fixed top-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-b border-hairline/80 shadow-sm">
        <div class="mx-auto max-w-6xl px-4 sm:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="Olami Chef Collective Home">
                <x-logo-horizontal variant="light" />
            </a>

            <!-- Desktop Nav -->
            <nav class="hidden lg:flex items-center gap-7" aria-label="Primary Navigation">
                <a href="{{ route('experiences') }}" class="text-sm font-medium {{ request()->routeIs('experiences') ? 'text-gold' : 'text-obsidian/80 hover:text-gold' }}">Experiences</a>
                <a href="{{ route('chefs.index') }}" class="text-sm font-medium {{ request()->routeIs('chefs.*') ? 'text-gold' : 'text-obsidian/80 hover:text-gold' }}">Our Chefs</a>
                <a href="{{ route('about') }}" class="text-sm font-medium {{ request()->routeIs('about') ? 'text-gold' : 'text-obsidian/80 hover:text-gold' }}">About</a>
                <a href="{{ route('gallery') }}" class="text-sm font-medium {{ request()->routeIs('gallery') ? 'text-gold' : 'text-obsidian/80 hover:text-gold' }}">Gallery</a>
                <a href="{{ route('contact') }}" class="text-sm font-medium {{ request()->routeIs('contact') ? 'text-gold' : 'text-obsidian/80 hover:text-gold' }}">Contact</a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-3">
                <a href="{{ route('book') }}" class="hidden sm:inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-gold text-white text-xs sm:text-sm font-semibold shadow-sm hover:bg-gold-light transition-colors">
                    Book Now
                </a>
                <button
                    id="mobile-menu-btn"
                    type="button"
                    aria-expanded="false"
                    aria-controls="mobile-menu-drawer"
                    aria-label="Open navigation menu"
                    class="lg:hidden p-2.5 rounded-lg border border-hairline bg-white text-obsidian hover:border-gold cursor-pointer"
                >
                    <svg id="icon-hamburger" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg id="icon-close" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Menu Drawer -->
    <div id="mobile-menu-drawer" class="hidden lg:hidden fixed inset-x-0 top-16 bottom-0 z-[60] bg-white border-t border-hairline px-5 py-6 flex flex-col justify-between overflow-y-auto shadow-2xl">
        <nav class="flex flex-col space-y-1" aria-label="Mobile Navigation">
            <a href="{{ route('experiences') }}" class="text-lg font-semibold py-3.5 px-2 border-b border-hairline/70 {{ request()->routeIs('experiences') ? 'text-gold' : 'text-obsidian' }}">Experiences</a>
            <a href="{{ route('chefs.index') }}" class="text-lg font-semibold py-3.5 px-2 border-b border-hairline/70 {{ request()->routeIs('chefs.*') ? 'text-gold' : 'text-obsidian' }}">Our Chefs</a>
            <a href="{{ route('about') }}" class="text-lg font-semibold py-3.5 px-2 border-b border-hairline/70 {{ request()->routeIs('about') ? 'text-gold' : 'text-obsidian' }}">About</a>
            <a href="{{ route('gallery') }}" class="text-lg font-semibold py-3.5 px-2 border-b border-hairline/70 {{ request()->routeIs('gallery') ? 'text-gold' : 'text-obsidian' }}">Gallery</a>
            <a href="{{ route('contact') }}" class="text-lg font-semibold py-3.5 px-2 border-b border-hairline/70 {{ request()->routeIs('contact') ? 'text-gold' : 'text-obsidian' }}">Contact</a>
        </nav>

        <div class="pt-6 space-y-3">
            <a href="{{ route('book') }}" class="block w-full text-center py-4 rounded-full bg-gold text-white text-sm font-semibold shadow-md">
                Book an Experience
            </a>
            <p class="text-center text-xs text-muted">Exceptional Chefs. Extraordinary Experiences.</p>
        </div>
    </div>

    <!-- Main Content -->
    <main class="flex-1 pt-16 sm:pt-20">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-gold text-white">
        <div class="mx-auto max-w-6xl px-5 sm:px-8 py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-white/20">
                <div class="space-y-4">
                    <x-logo-horizontal variant="dark" class="h-10 w-auto" />
                    <p class="text-sm leading-relaxed text-white/85 max-w-xs">
                        Premium culinary staffing, private dining, and bespoke culinary experiences across South Africa.
                    </p>
                </div>

                <div>
                    <h3 class="text-sm font-semibold mb-4 text-white">Explore</h3>
                    <ul class="space-y-2.5 text-sm text-white/85">
                        <li><a href="{{ route('experiences') }}" class="hover:text-white">Experiences &amp; Services</a></li>
                        <li><a href="{{ route('chefs.index') }}" class="hover:text-white">Our Chefs</a></li>
                        <li><a href="{{ route('about') }}" class="hover:text-white">About Olami</a></li>
                        <li><a href="{{ route('gallery') }}" class="hover:text-white">Gallery</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold mb-4 text-white">Concierge</h3>
                    <ul class="space-y-2.5 text-sm text-white/85">
                        <li><a href="{{ route('book') }}" class="hover:text-white">Book an Experience</a></li>
                        <li><a href="{{ route('track') }}" class="hover:text-white">Track Booking Enquiry</a></li>
                        <li><a href="{{ route('contact') }}" class="hover:text-white">Contact Us</a></li>
                        @if(!empty($contactInfo['concierge_email']))
                            <li><a href="mailto:{{ $contactInfo['concierge_email'] }}" class="hover:text-white">{{ $contactInfo['concierge_email'] }}</a></li>
                        @endif
                        @if(!empty($contactInfo['concierge_phone']))
                            <li><a href="tel:{{ $contactInfo['concierge_phone'] }}" class="hover:text-white">{{ $contactInfo['concierge_phone'] }}</a></li>
                        @endif
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold mb-4 text-white">Location</h3>
                    <p class="text-sm text-white/90 mb-1.5">{{ $contactInfo['location'] ?? 'South Africa' }}</p>
                    <p class="text-xs text-white/80 leading-relaxed mb-4">{{ $contactInfo['operating_hours'] ?? '' }}</p>
                    <div class="flex items-center gap-4 text-xs font-medium">
                        @if(!empty($contactInfo['instagram_url']))
                            <a href="{{ $contactInfo['instagram_url'] }}" target="_blank" rel="noopener noreferrer" class="hover:underline">Instagram</a>
                        @endif
                        @if(!empty($contactInfo['linkedin_url']))
                            <a href="{{ $contactInfo['linkedin_url'] }}" target="_blank" rel="noopener noreferrer" class="hover:underline">LinkedIn</a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="pt-7 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/85">
                <p>&copy; {{ date('Y') }} Olami Chef Collective. All rights reserved.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('admin.dashboard') }}" class="hover:underline">Admin Portal</a>
                    <span>·</span>
                    <p>Developed by <a href="https://www.visioreach.co" target="_blank" rel="noopener noreferrer" class="font-semibold underline">VisioReach Concepts</a></p>
                </div>
            </div>
        </div>
    </footer>

    @if(!empty($contactInfo['whatsapp_number']))
        @php $waDigits = preg_replace('/\D+/', '', $contactInfo['whatsapp_number']); @endphp
        @if($waDigits)
            <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" title="Chat on WhatsApp" class="fixed bottom-5 right-5 z-40 w-14 h-14 rounded-full bg-[#25D366] text-white flex items-center justify-center shadow-xl hover:scale-105 transition-transform">
                <svg class="w-7 h-7 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.141-.203-1.219-1.625-1.219-3.094 0-1.469.766-2.188 1.047-2.484.266-.297.594-.375.797-.375.203 0 .391.016.563.016.188 0 .422-.063.656.516.25.594.844 2.063.922 2.219.078.156.125.344.016.547-.094.203-.141.328-.297.516-.156.172-.313.391-.453.531-.141.156-.297.328-.125.625.172.297.766 1.266 1.641 2.047 1.125 1.016 2.078 1.328 2.375 1.469.297.156.469.125.641-.078.172-.203.75-.875.953-1.172.203-.297.406-.25.672-.141.281.094 1.766.828 2.063.984.297.156.5.219.578.344.078.125.078.734-.172 1.438z"/>
                </svg>
            </a>
        @endif
    @endif

    <script>
        (function () {
            const btn = document.getElementById('mobile-menu-btn');
            const drawer = document.getElementById('mobile-menu-drawer');
            const iconOpen = document.getElementById('icon-hamburger');
            const iconClose = document.getElementById('icon-close');
            if (!btn || !drawer) return;

            btn.addEventListener('click', function () {
                const isHidden = drawer.classList.contains('hidden');
                drawer.classList.toggle('hidden');
                iconOpen.classList.toggle('hidden', isHidden);
                iconClose.classList.toggle('hidden', !isHidden);
                btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            });
        })();
    </script>
</body>
</html>
