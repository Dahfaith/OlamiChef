@extends('admin.layout')

@section('title', 'Website Content')

@section('content')
<div class="border-b border-slate-200 pb-5">
    <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Editorial CMS</p>
    <h1 class="text-3xl font-bold">Website Content &amp; Testimonials</h1>
</div>

<form method="POST" action="{{ route('admin.content.homepage') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    @csrf
    <h2 class="text-xl font-bold">Homepage Content (current live homepage)</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Hero Eyebrow</label>
            <input type="text" name="hero_eyebrow" value="{{ $homepage['hero_eyebrow'] ?? '' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Hero Headline</label>
            <input type="text" name="hero_headline" value="{{ $homepage['hero_headline'] ?? '' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>
    <div>
        <label class="block text-xs uppercase text-slate-500 mb-1">Hero Subheadline</label>
        <textarea name="hero_subheadline" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $homepage['hero_subheadline'] ?? '' }}</textarea>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Intro Title</label>
            <input type="text" name="intro_title" value="{{ $homepage['intro_title'] ?? '' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Final CTA Title</label>
            <input type="text" name="final_cta_title" value="{{ $homepage['final_cta_title'] ?? '' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>
    <div>
        <label class="block text-xs uppercase text-slate-500 mb-1">Intro Body</label>
        <textarea name="intro_body" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $homepage['intro_body'] ?? '' }}</textarea>
    </div>
    <div>
        <label class="block text-xs uppercase text-slate-500 mb-1">Final CTA Body</label>
        <textarea name="final_cta_body" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $homepage['final_cta_body'] ?? '' }}</textarea>
    </div>
    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#18181B] text-white text-xs font-semibold hover:bg-[#F26422]">Save Homepage Content</button>
</form>

<form method="POST" action="{{ route('admin.content.homepage-copy') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
    @csrf
    <div>
        <h2 class="text-xl font-bold">New homepage copy (redesign)</h2>
        <p class="mt-1 text-sm text-slate-500">Shown on the redesigned homepage. Leave Chef Olami's story empty until it is ready: the section stays hidden on the live site while it is empty.</p>
    </div>
    @php $hp = $homepageCopy; @endphp
    <div class="grid grid-cols-1 gap-4">
        <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Hero headline</span>
            <input type="text" name="hero_title" value="{{ old('hero_title', $hp['hero_title'] ?? '') }}" required maxlength="120" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
        <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Hero line</span>
            <textarea name="hero_intro" rows="2" required maxlength="240" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('hero_intro', $hp['hero_intro'] ?? '') }}</textarea></label>
    </div>
    <fieldset class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <legend class="text-sm font-semibold mb-2">Experience panels</legend>
        @foreach (($hp['panels'] ?? []) as $i => $panel)
            <div class="rounded-xl bg-slate-50 p-4 space-y-2">
                <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Panel {{ $i + 1 }} title</span>
                    <input type="text" name="panels[{{ $i }}][title]" value="{{ old('panels.'.$i.'.title', $panel['title'] ?? '') }}" required maxlength="60" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></label>
                <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Panel {{ $i + 1 }} text</span>
                    <textarea name="panels[{{ $i }}][body]" rows="2" required maxlength="240" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">{{ old('panels.'.$i.'.body', $panel['body'] ?? '') }}</textarea></label>
                <p class="text-xs text-slate-500">Links to: {{ $panel['service'] ?? '' }}</p>
            </div>
        @endforeach
    </fieldset>
    <fieldset class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <legend class="text-sm font-semibold mb-2">How it works</legend>
        @foreach (($hp['steps'] ?? []) as $i => $step)
            <div class="rounded-xl bg-slate-50 p-4 space-y-2">
                <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Step {{ $i + 1 }} title</span>
                    <input type="text" name="steps[{{ $i }}][title]" value="{{ old('steps.'.$i.'.title', $step['title'] ?? '') }}" required maxlength="40" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></label>
                <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Step {{ $i + 1 }} text</span>
                    <textarea name="steps[{{ $i }}][body]" rows="2" required maxlength="200" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">{{ old('steps.'.$i.'.body', $step['body'] ?? '') }}</textarea></label>
            </div>
        @endforeach
    </fieldset>
    <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Enquiry heading</span>
        <input type="text" name="enquiry_title" value="{{ old('enquiry_title', $hp['enquiry_title'] ?? '') }}" required maxlength="120" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
    <fieldset class="space-y-3">
        <legend class="text-sm font-semibold mb-2">Chef Olami's story</legend>
        <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Story heading</span>
            <input type="text" name="story_title" value="{{ old('story_title', $hp['story_title'] ?? '') }}" maxlength="120" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
        <label class="block"><span class="block text-xs uppercase text-slate-500 mb-1">Story (leave a blank line between paragraphs)</span>
            <textarea name="story_body" rows="6" maxlength="4000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('story_body', $hp['story_body'] ?? '') }}</textarea></label>
    </fieldset>
    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#18181B] text-white text-xs font-semibold hover:bg-[#F26422]">Save new homepage copy</button>
</form>

<form method="POST" action="{{ route('admin.content.contact') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    @csrf
    <h2 class="text-xl font-bold">Contact Information</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <input type="text" name="business_name" value="{{ $contact['business_name'] ?? 'Olami Chef Collective' }}" required placeholder="Business Name" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="location" value="{{ $contact['location'] ?? 'South Africa' }}" required placeholder="Location" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="email" name="concierge_email" value="{{ $contact['concierge_email'] ?? '' }}" placeholder="Concierge Email" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="concierge_phone" value="{{ $contact['concierge_phone'] ?? '' }}" placeholder="Concierge Phone" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="whatsapp_number" value="{{ $contact['whatsapp_number'] ?? '' }}" placeholder="WhatsApp Number (e.g. +27820000000)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="url" name="instagram_url" value="{{ $contact['instagram_url'] ?? '' }}" placeholder="Instagram URL" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="url" name="linkedin_url" value="{{ $contact['linkedin_url'] ?? '' }}" placeholder="LinkedIn URL" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="operating_hours" value="{{ $contact['operating_hours'] ?? '' }}" required placeholder="Operating Hours" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
    </div>
    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#18181B] text-white text-xs font-semibold hover:bg-[#F26422]">Save Contact Details</button>
</form>

<div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
    <h2 class="text-xl font-bold">Client Testimonials (Approved Only Appear Publicly)</h2>
    <form method="POST" action="{{ route('admin.content.testimonials.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl">
        @csrf
        <input type="text" name="client_name" required placeholder="Client Name *" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
        <input type="text" name="client_context" placeholder="Occasion / Location" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
        <textarea name="quote" rows="2" required placeholder="Testimonial Quote *" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
        <button type="submit" class="px-5 py-2 rounded-full bg-[#F26422] text-white text-xs font-semibold w-fit">Add Testimonial</button>
    </form>

    <div class="divide-y divide-slate-100">
        @foreach($testimonials as $t)
            <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="italic text-sm">&ldquo;{{ $t->quote }}&rdquo;</p>
                    <p class="text-xs text-slate-500 mt-1">— {{ $t->client_name }} {{ $t->client_context ? "({$t->client_context})" : '' }}</p>
                </div>
                <div class="flex items-center gap-3 text-xs shrink-0">
                    <form method="POST" action="{{ route('admin.content.testimonials.toggle', $t) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="px-3 py-1.5 rounded-full font-semibold {{ $t->is_approved ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                            {{ $t->is_approved ? 'Approved ✓' : 'Approve' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.content.testimonials.destroy', $t) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-rose-600 font-semibold">Delete</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
