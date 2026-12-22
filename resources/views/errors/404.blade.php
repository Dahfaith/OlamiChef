{{-- Not found. Same layout as the site, with routes back in. --}}
@extends('layouts.site')

@section('title', 'Page not found · Olami Chef Collective')
@section('whatsapp_page', 'a page that was not found')

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-ui.page-header tone="saffron" title="Page not found">
        <x-slot:intro>We couldn’t find that page. It may have moved, or the link may be mistyped.</x-slot:intro>
        <x-slot:action>
            <div class="flex flex-wrap items-center gap-x-8 gap-y-4">
                <x-ui.button :href="route('home')">Go to the homepage</x-ui.button>
                <a href="{{ route('experiences') }}" class="link inline-flex min-h-tap items-center">See the experiences</a>
                <a href="{{ route('book') }}" class="link inline-flex min-h-tap items-center">Plan an evening</a>
            </div>
        </x-slot:action>
    </x-ui.page-header>
@endsection
