{{--
    Team member with an arched portrait.
    <x-ui.chef-card :chef="$chef" />            a published chef
    <x-ui.chef-card placeholder />              labelled stand-in (drafts only)
--}}
@props([
    'chef' => null,
    'placeholder' => false,
])
<li {{ $attributes->class('flex flex-col') }}>
    @if ($chef)
        @if (filled($chef->photo_url))
            <x-ui.arch-image
                :src="$chef->photo_url"
                :alt="'Portrait of ' . $chef->name"
                ratio="4/5"
                sizes="(min-width: 1024px) 22vw, 45vw"
            />
        @else
            {{-- No photo uploaded yet: a plain initial, never a placeholder label. --}}
            <div aria-hidden="true" class="tone-saffron flex aspect-[4/5] items-center justify-center rounded-arch font-display text-display-lg">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($chef->name, 0, 1)) }}
            </div>
        @endif
        <h3 class="mt-6 break-words font-display text-xl leading-tight sm:text-2xl">{{ $chef->name }}</h3>
        @if ($chef->title)
            <p class="mt-1 text-muted">{{ $chef->title }}</p>
        @endif
        <div class="mt-4 flex flex-wrap gap-x-6">
            <a href="{{ route('chefs.show', $chef->slug) }}" class="link inline-flex min-h-tap items-center">
                View profile<span class="sr-only">: {{ $chef->name }}</span>
            </a>
            <a href="{{ route('book', ['chef' => $chef->id]) }}" class="link inline-flex min-h-tap items-center">
                Request this chef<span class="sr-only">: {{ $chef->name }}</span>
            </a>
        </div>
    @else
        <x-ui.placeholder label="Team member portrait" class="aspect-[4/5] rounded-arch" />
        <p class="mt-6 break-words font-display text-lg leading-tight sm:text-2xl">[PLACEHOLDER] Name</p>
        <p class="mt-1 break-words text-sm text-muted sm:text-base">[PLACEHOLDER] Role</p>
    @endif
</li>
