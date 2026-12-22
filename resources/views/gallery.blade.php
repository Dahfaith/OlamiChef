@extends('layouts.app')

@section('title', 'Gallery | Olami Chef Collective')

@section('content')
<section class="py-14 px-5 sm:px-8 bg-sandstone border-b border-hairline">
    <div class="mx-auto max-w-6xl space-y-4">
        <span class="text-xs font-semibold uppercase tracking-widest text-gold">Visual Storytelling</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">Editorial Gallery</h1>
        <p class="text-base text-muted max-w-3xl leading-relaxed">
            A curated look at our culinary presentations, intimate table settings, chefs at work, and luxury dining environments across South Africa.
        </p>
    </div>
</section>

<section class="py-14 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl space-y-10">
        <div class="flex flex-wrap gap-2 pb-6 border-b border-hairline">
            <a href="{{ route('gallery') }}" class="px-4 py-2 rounded-full text-xs font-semibold border {{ $selectedCategory === 'all' ? 'bg-gold text-white border-gold' : 'border-hairline text-obsidian' }}">All</a>
            @foreach($categories as $key => $label)
                <a href="{{ route('gallery', ['category' => $key]) }}" class="px-4 py-2 rounded-full text-xs font-semibold border {{ $selectedCategory === $key ? 'bg-gold text-white border-gold' : 'border-hairline text-obsidian' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($items->isEmpty())
            <div class="rounded-3xl border border-hairline bg-sandstone p-12 text-center max-w-3xl mx-auto space-y-3">
                <h2 class="text-2xl font-bold text-obsidian">Editorial Portfolio Coming Soon</h2>
                <p class="text-sm text-muted">Our culinary photography and event highlights are curated by our team and published via the Olami Admin Portal.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($items as $item)
                    <div class="rounded-2xl border border-hairline bg-white overflow-hidden shadow-sm">
                        <div class="aspect-[4/3] relative bg-sandstone">
                            <img src="{{ $item->image_url }}" alt="{{ $item->alt_text }}" class="w-full h-full object-cover" />
                        </div>
                        <div class="p-5">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-gold mb-1">{{ $categories[$item->category] ?? $item->category }}</p>
                            <h3 class="text-lg font-bold text-obsidian">{{ $item->title }}</h3>
                            @if($item->caption)
                                <p class="text-xs text-muted mt-1">{{ $item->caption }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
