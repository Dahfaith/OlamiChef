{{--
    Marks draft text that still needs the owner's approval. Only rendered
    where drafts may show (never in production, where draft text is hidden).
--}}
@if (\App\Support\Content::drafts())
    <span {{ $attributes->class('ml-2 inline-flex items-center rounded-full bg-aubergine px-3 py-0.5 align-middle font-sans text-xs font-semibold text-light ring-2 ring-light/90') }}>Draft</span>
@endif
