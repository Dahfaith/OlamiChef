{{--
    Site footer. Shows only the contact details that are filled in admin,
    and the same links as the main navigation.
--}}
@php
    $contact = \App\Models\SiteSetting::getValue('contact_info');
    $links = \App\Support\Content::nav();
    $name = $contact['business_name'] ?? 'Olami Chef Collective';
    $phone = trim((string) ($contact['concierge_phone'] ?? ''));
    $email = trim((string) ($contact['concierge_email'] ?? ''));
    $social = array_filter([
        'Instagram' => $contact['instagram_url'] ?? null,
        'LinkedIn' => $contact['linkedin_url'] ?? null,
    ]);
@endphp
<footer class="tone-aubergine">
    <div class="container-page grid gap-12 py-16 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr] lg:py-20">
        <div>
            <a href="{{ route('home') }}" class="inline-flex min-h-tap items-center">
                <x-ui.logo on-dark class="h-11 w-auto" />
            </a>
        </div>

        <nav aria-label="Footer">
            <h2 class="font-display text-xl">Explore</h2>
            <ul class="mt-4">
                @foreach ($links as $link)
                    <li><a href="{{ route($link['route']) }}" class="inline-flex min-h-tap items-center hover:text-saffron">{{ $link['label'] }}</a></li>
                @endforeach
                <li><a href="{{ route('track') }}" class="inline-flex min-h-tap items-center hover:text-saffron">Track a booking</a></li>
            </ul>
        </nav>

        <div>
            <h2 class="font-display text-xl">Contact</h2>
            <ul class="mt-4 space-y-1 text-muted-on-dark">
                @if (filled($contact['location'] ?? null))
                    <li class="py-2.5">{{ $contact['location'] }}</li>
                @endif
                @if (filled($contact['operating_hours'] ?? null))
                    <li class="py-2.5">{{ $contact['operating_hours'] }}</li>
                @endif
                @if ($email)
                    <li><a href="mailto:{{ $email }}" class="inline-flex min-h-tap items-center text-light hover:text-saffron">{{ $email }}</a></li>
                @endif
                @if ($phone)
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex min-h-tap items-center text-light hover:text-saffron">{{ $phone }}</a></li>
                @endif
                @foreach ($social as $label => $url)
                    <li><a href="{{ $url }}" rel="noopener" class="inline-flex min-h-tap items-center text-light hover:text-saffron">{{ $label }}</a></li>
                @endforeach
                <li><a href="{{ route('contact') }}" class="inline-flex min-h-tap items-center text-light hover:text-saffron">Send us a message</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-line-on-dark">
        <div class="container-page flex flex-col gap-2 py-6 text-sm text-muted-on-dark sm:flex-row sm:justify-between">
            <p>&copy; {{ now(\App\Support\Format::TIMEZONE)->year }} {{ $name }}</p>
            @if (\App\Support\Content::privacyVisible())
                <a href="{{ route('privacy') }}" class="inline-flex min-h-tap items-center hover:text-saffron">Privacy notice</a>
            @endif
        </div>
    </div>
</footer>
