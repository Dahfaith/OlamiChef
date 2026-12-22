{{--
    Dish card with arched image. Use inside a [data-filter-list].
    <x-ui.dish-card name="Karoo lamb" region="Karoo" tags="karoo" :href="route('book', ['dish' => 'karoo-lamb'])" />
    `draft` adds a "Draft" badge and note (drafts never reach production).
--}}
@props([
    'name',
    'region' => null,
    'description' => null,
    'photo' => null,
    'image' => null,
    'imageAlt' => null,
    'href' => null,
    'tags' => '',
    'draft' => false,
])
<li data-filter-tags="{{ $tags }}" {{ $attributes->class('filter-item flex flex-col') }}>
    <div class="relative">
        <x-ui.arch-image
            :photo="$photo"
            :src="$image"
            :alt="$imageAlt"
            ratio="3/4"
            placeholder="Dish photo: {{ $name }}"
            sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 90vw"
        />
        @if ($draft)
            <span class="absolute bottom-4 left-4 rounded-full bg-aubergine px-3 py-1 text-xs font-semibold text-light ring-2 ring-light/90">Draft</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col pt-6">
        @if ($region)
            <p class="eyebrow mb-2 text-ember">{{ $region }}</p>
        @endif
        <h3 class="font-display text-2xl leading-tight">{{ $name }}</h3>
        @if ($description)
            <p class="mt-3 text-muted">{{ $description }}</p>
        @endif
        @if ($draft)
            <p class="mt-3 text-sm font-semibold text-muted">Draft – confirm with Chef Olami.</p>
        @endif
        @if ($href)
            <a href="{{ $href }}" class="link mt-5 inline-flex min-h-tap items-center self-start">
                Ask for this dish<span class="sr-only">: {{ $name }}</span>
            </a>
        @endif
    </div>
</li>
