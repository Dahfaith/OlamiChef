@extends('admin.layout')

@section('title', 'Homepage and contact')

@php $hp = $homepageCopy ?? []; @endphp

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="adm-h1">Homepage and contact</h1>
            <p class="mt-2 text-muted">Words on the homepage, your contact details and guest testimonials.</p>
        </div>
        <x-ui.button :href="route('home', ['preview' => 1])" variant="secondary" size="sm" target="_blank" rel="noopener">Preview the homepage<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
    </div>

    <form method="POST" action="{{ route('admin.content.homepage-copy') }}" class="adm-card space-y-6" data-once aria-labelledby="copy-title">
        @csrf
        <div>
            <h2 id="copy-title" class="adm-h2">Homepage copy</h2>
            <p class="mt-1 text-muted">Leave Chef Olami’s story empty until it is ready: the section stays hidden on the website while it is empty.</p>
        </div>
        <x-ui.field name="hero_title" label="Main heading" required maxlength="120" :value="$hp['hero_title'] ?? ''" />
        <x-ui.field name="hero_intro" label="Line under the heading" type="textarea" required maxlength="240" :value="$hp['hero_intro'] ?? ''" rows="2" />

        <fieldset>
            <legend class="field-label text-base">Experience panels</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (($hp['panels'] ?? []) as $i => $panel)
                    @php $svc = $services->firstWhere('slug', $panel['service'] ?? ''); @endphp
                    <x-ui.field :name="'panels[' . $i . '][body]'" :label="$svc?->title ?? ($panel['service'] ?? 'Panel ' . ($i + 1))" type="textarea" required maxlength="240" rows="3"
                        :value="$panel['body'] ?? ''" hint="The name comes from the experience (Experiences page)." />
                @endforeach
            </div>
        </fieldset>

        <fieldset>
            <legend class="field-label text-base">How it works</legend>
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach (($hp['steps'] ?? []) as $i => $step)
                    <div class="space-y-3 rounded-2xl bg-light p-4">
                        <x-ui.field :name="'steps[' . $i . '][title]'" :label="'Step ' . ($i + 1) . ' title'" required maxlength="40" :value="$step['title'] ?? ''" />
                        <x-ui.field :name="'steps[' . $i . '][body]'" :label="'Step ' . ($i + 1) . ' text'" type="textarea" required maxlength="200" rows="3" :value="$step['body'] ?? ''" />
                    </div>
                @endforeach
            </div>
        </fieldset>

        <x-ui.field name="enquiry_title" label="Heading above the booking button" required maxlength="120" :value="$hp['enquiry_title'] ?? ''" />

        <fieldset class="space-y-4">
            <legend class="field-label text-base">Chef Olami’s story</legend>
            <x-ui.field name="story_title" label="Story heading" maxlength="120" :value="$hp['story_title'] ?? ''" />
            <x-ui.field name="story_body" label="Story" type="textarea" maxlength="4000" rows="8" :value="$hp['story_body'] ?? ''" hint="Leave a blank line between paragraphs." />
        </fieldset>

        <x-ui.button type="submit" data-busy-label="Saving…"><span data-label>Save homepage copy</span></x-ui.button>
    </form>

    <form method="POST" action="{{ route('admin.content.contact') }}" class="adm-card space-y-6" data-once aria-labelledby="contact-title">
        @csrf
        <div>
            <h2 id="contact-title" class="adm-h2">Contact details</h2>
            <p class="mt-1 text-muted">Shown in the footer and on the Contact page. Anything still marked [PLACEHOLDER] is hidden on the website.</p>
        </div>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-ui.field name="business_name" label="Business name" required :value="$contact['business_name'] ?? 'Olami Chef Collective'" />
            <x-ui.field name="location" label="Where you are" required :value="$contact['location'] ?? ''" />
            <x-ui.field name="concierge_email" label="Email" type="email" :value="$contact['concierge_email'] ?? ''" />
            <x-ui.field name="concierge_phone" label="Phone" type="tel" :value="$contact['concierge_phone'] ?? ''" />
            <x-ui.field name="whatsapp_number" label="WhatsApp number" type="tel" :value="$contact['whatsapp_number'] ?? ''" hint="With the country code, e.g. +27 82 000 0000. Empty hides the WhatsApp buttons." />
            <x-ui.field name="operating_hours" label="Hours" required :value="$contact['operating_hours'] ?? ''" />
            <x-ui.field name="instagram_url" label="Instagram link" type="url" :value="$contact['instagram_url'] ?? ''" />
            <x-ui.field name="linkedin_url" label="LinkedIn link" type="url" :value="$contact['linkedin_url'] ?? ''" />
        </div>
        <x-ui.button type="submit" data-busy-label="Saving…"><span data-label>Save contact details</span></x-ui.button>
    </form>

    <section class="adm-card space-y-6" aria-labelledby="testimonials-title">
        <div>
            <h2 id="testimonials-title" class="adm-h2">Testimonials</h2>
            <p class="mt-1 text-muted">Only approved testimonials appear. Use only words a real guest wrote, with their permission.</p>
        </div>
        <form method="POST" action="{{ route('admin.content.testimonials.store') }}" class="space-y-4 rounded-2xl bg-light p-4" data-once>
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="client_name" label="Guest’s name as they want it shown" required />
                <x-ui.field name="client_context" label="Occasion or place" />
            </div>
            <x-ui.field name="quote" label="Their words" type="textarea" required rows="3" />
            <label class="adm-check" for="real"><input type="checkbox" id="real" name="real" value="1" required><span>These are a real guest’s words, and they agreed to them being published.</span></label>
            <x-ui.button type="submit" size="sm">Add as draft</x-ui.button>
        </form>
        <ul class="divide-y divide-line">
            @forelse ($testimonials as $t)
                <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <x-admin.state :approved="$t->is_approved" />
                        <p class="mt-2">“{{ $t->quote }}”</p>
                        <p class="mt-1 text-sm text-muted">{{ $t->client_name }}{{ $t->client_context ? ', ' . $t->client_context : '' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-start gap-2">
                        <form method="POST" action="{{ route('admin.content.testimonials.toggle', $t) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn-secondary btn-sm">{{ $t->is_approved ? 'Set to draft' : 'Approve' }}</button>
                        </form>
                        <x-admin.confirm-delete :action="route('admin.content.testimonials.destroy', $t)" label="Delete" />
                    </div>
                </li>
            @empty
                <li class="py-4 text-muted">No testimonials yet.</li>
            @endforelse
        </ul>
    </section>
@endsection
