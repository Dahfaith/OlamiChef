{{--
    Booking enquiry, step by step: 1 Experience, 2 Date and place,
    3 Guests and food, 4 Your details, 5 Review and send.

    Works without JavaScript: each step is its own page and posts to
    book.step; answers are kept in the server-side session (never in
    browser storage or the URL). Continue comes first in the form so the
    Enter key moves forward; Back saves the answers without checking them.
    The questions follow the experience (BookingForm::kind): events,
    villa residencies and private chef placement ask different things.
--}}
@extends('layouts.site')

@php
    use App\Support\BookingForm;
    use App\Support\Content;
    $stepName = BookingForm::stepName($step, $draft);
    $title = BookingForm::title($draft);
    $first = BookingForm::firstIncomplete($draft) ?? 5;
    $slug = $draft['service_slug'] ?? null;
    $chosen = $services->firstWhere('slug', $slug);
    $today = BookingForm::today();
    $errorCount = count($errors->all());
@endphp

@section('title', ($step === 1 ? $title : "Step {$step} of 5: {$stepName} · {$title}") . ' · Olami Chef Collective')
@section('meta_description', 'Send a booking enquiry to Olami Chef Collective. Every request is reviewed before it is confirmed.')
@section('no_whatsapp', '1')

@push('head')
    @if ($step > 1)<meta name="robots" content="noindex">@endif
@endpush

@section('content')
    @if ($step === 1)
        <x-ui.page-header tone="ember" :title="$title" size="lg">
            <x-slot:intro>
                Tell us about your occasion. This sends an enquiry, not an instant reservation: we review every request and contact you to confirm.
            </x-slot:intro>
        </x-ui.page-header>
    @else
        <section class="tone-ember" aria-labelledby="page-title">
            <div class="container-page py-8 lg:py-10">
                <h1 id="page-title" class="font-display text-display-sm">{{ $title }}</h1>
            </div>
        </section>
    @endif

    <x-ui.section tone="light" labelledby="step-title" class="pt-10 sm:pt-12 lg:pt-16">
        {{-- Progress --}}
        <nav aria-label="Booking progress" class="mb-12 lg:mb-16">
            <p class="text-sm font-semibold lg:sr-only">Step {{ $step }} of 5</p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-aubergine/10 lg:hidden" aria-hidden="true">
                <div class="h-full rounded-full bg-ember" style="width: {{ $step * 20 }}%"></div>
            </div>
            <ol class="mt-4 hidden gap-3 lg:grid lg:grid-cols-5">
                @foreach (array_keys(BookingForm::STEPS) as $n)
                    @php $reachable = $n <= $first && $n !== $step; $name = BookingForm::stepName($n, $draft); @endphp
                    <li class="flex">
                        @if ($reachable)
                            <a href="{{ BookingForm::url('book', ['step' => $n]) }}" class="group flex min-h-tap w-full items-center gap-3 border-t-4 border-aubergine pt-3 font-semibold">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-aubergine text-sm text-light" aria-hidden="true">{{ $n }}</span>
                                <span class="group-hover:underline">{{ $name }}</span>
                                @if ($n < $step)<span class="sr-only">(done)</span>@endif
                            </a>
                        @else
                            <span @class([
                                'flex min-h-tap w-full items-center gap-3 border-t-4 pt-3',
                                'border-ember font-semibold' => $n === $step,
                                'border-aubergine/20 text-muted' => $n !== $step,
                            ]) @if ($n === $step) aria-current="step" @endif>
                                <span @class([
                                    'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm',
                                    'bg-ember text-white' => $n === $step,
                                    'border-2 border-aubergine/30' => $n !== $step,
                                ]) aria-hidden="true">{{ $n }}</span>
                                {{ $name }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="grid gap-16 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-20">
            <div class="min-w-0">
                <h2 id="step-title" class="text-display-sm lg:text-display-md">{{ $stepName }}</h2>

                @if ($limited)
                    <div class="mt-8 border-l-4 border-saffron bg-white p-5" role="status">
                        <p class="font-semibold">Please wait a little before trying again.</p>
                        <p class="mt-2">There have been a lot of enquiries from this connection in a short time. Your answers are saved: come back in about {{ $limited }} {{ $limited === 1 ? 'minute' : 'minutes' }} and carry on where you left off.</p>
                        <x-ui.whatsapp-link page="the booking page" class="mt-2">Or message us on WhatsApp now</x-ui.whatsapp-link>
                    </div>
                @endif

                @if ($errorCount)
                    <div class="mt-8 border-l-4 border-ember bg-white p-5" id="error-summary">
                        <p class="font-semibold">{{ $errorCount === 1 ? 'One answer needs a look.' : "{$errorCount} answers need a look." }}</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($errors->getMessages() as $field => $messages)
                                @php $target = in_array(strtok($field, '.'), ['service_slug', 'holiday_length', 'meals_needed', 'days_per_week', 'has_allergies'], true) ? 'group-' . strtok($field, '.') : ($field === 'privacy_consent' ? 'field-privacy_consent' : 'field-' . $field); @endphp
                                <li><a href="#{{ $target }}" class="link">{{ $messages[0] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($step < 5)
                    <form method="POST" action="{{ BookingForm::url('book.step') }}" class="mt-10 space-y-8" novalidate data-once>
                        @csrf
                        <input type="hidden" name="step" value="{{ $step }}">
                        @if ($fromReview)<input type="hidden" name="from" value="review">@endif
                        <div class="hidden" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>

                        @switch($step)
                            @case(1)
                                <x-ui.choice-group
                                    name="service_slug"
                                    legend="Which experience?"
                                    :options="$services->mapWithKeys(fn ($s) => [$s->slug => ['label' => $s->title, 'hint' => $s->subtitle]])->all()"
                                    :value="$slug"
                                    required
                                    large
                                    columns="md:grid-cols-2"
                                />
                                @if ($chefs->isNotEmpty())
                                    <x-ui.field name="preferred_chef_id" label="Preferred chef" type="select"
                                        :options="$chefs->mapWithKeys(fn ($c) => [$c->id => trim($c->name . ($c->title ? ' · ' . $c->title : ''))])->all()"
                                        :value="$draft['preferred_chef_id'] ?? null" placeholder="Suggest a chef for me" class="max-w-xl" />
                                @endif
                                @if ($dishes->isNotEmpty())
                                    <x-ui.field name="dish_slug" label="Dish you liked" type="select"
                                        :options="$dishes->pluck('name', 'slug')->all()"
                                        :value="$draft['dish_slug'] ?? null" placeholder="No particular dish" class="max-w-xl" />
                                @endif
                                @if ($menus->isNotEmpty())
                                    <x-ui.field name="menu_slug" label="Sample menu" type="select"
                                        :options="$menus->pluck('title', 'slug')->all()"
                                        :value="$draft['menu_slug'] ?? null" placeholder="No particular menu" class="max-w-xl" />
                                @endif
                                @break

                            @case(2)
                                @if (BookingForm::applies('holiday_length', $draft))
                                    {{-- Holiday culinary experiences: this first, then the matching date questions. --}}
                                    <x-ui.choice-group name="holiday_length" legend="Is this for one event or several days?"
                                        :options="['one' => ['label' => 'One event', 'hint' => 'A single meal or occasion'], 'several' => ['label' => 'Several days', 'hint' => 'A chef for part or all of your stay']]"
                                        :value="$draft['holiday_length'] ?? null" required columns="sm:grid-cols-2" class="max-w-2xl" />
                                @endif
                                @if ($kind !== 'holiday')
                                <div class="grid max-w-2xl gap-6 sm:grid-cols-2">
                                    <x-ui.field name="preferred_date" :label="$labels['preferred_date']" type="date" required :min="$today" :value="$draft['preferred_date'] ?? null" />
                                    @if (BookingForm::applies('preferred_time', $draft))
                                        <x-ui.field name="preferred_time" label="Time" type="time" required :value="$draft['preferred_time'] ?? null" hint="When guests arrive or the meal starts." />
                                    @elseif (BookingForm::applies('end_date', $draft))
                                        <x-ui.field name="end_date" label="Departure date" type="date" required :min="$draft['preferred_date'] ?? $today" :value="$draft['end_date'] ?? null" />
                                    @endif
                                    <x-ui.field name="event_location" :label="$labels['event_location']" required :value="$draft['event_location'] ?? null"
                                        :hint="$kind === 'residency' ? 'The villa name or the area, for example Camps Bay, Cape Town.' : 'The suburb and city are enough for now.'"
                                        :placeholder="$kind === 'residency' ? null : 'e.g. Constantia, Cape Town'" autocomplete="off" class="sm:col-span-2" />
                                </div>
                                @endif
                                @break

                            @case(3)
                                <div class="grid max-w-2xl gap-8">
                                    <x-ui.field name="guest_count" :label="$labels['guest_count']" type="number" required min="1" :max="$kind === 'placement' ? 50 : 2000" inputmode="numeric"
                                        :value="$draft['guest_count'] ?? null" class="max-w-xs"
                                        :hint="$kind === 'placement' ? 'Everyone the chef will cook for, including children.' : null" />
                                    @if ($kind === 'residency')
                                        <x-ui.choice-group name="meals_needed" type="checkbox" legend="Meals needed" hint="Tick all that apply."
                                            :options="BookingForm::MEALS" :value="$draft['meals_needed'] ?? []" required columns="sm:grid-cols-3" />
                                    @elseif ($kind === 'placement')
                                        <x-ui.choice-group name="days_per_week" legend="Days per week"
                                            :options="array_combine(range(1, 7), range(1, 7))" :value="$draft['days_per_week'] ?? null" required columns="grid-cols-4 sm:grid-cols-7" />
                                    @endif
                                    <x-ui.field name="dietary_requirements" label="Dietary preferences" :value="$draft['dietary_requirements'] ?? null"
                                        hint="For example halal, kosher, vegetarian, no pork." />
                                    <x-ui.choice-group name="has_allergies" legend="Does anyone have an allergy?"
                                        :options="BookingForm::ALLERGY_ANSWERS" :value="$draft['has_allergies'] ?? null" required columns="grid-cols-2 max-w-sm" />
                                    <x-ui.field name="allergies" label="If yes, list each allergy" type="textarea" :optional="false" :value="$draft['allergies'] ?? null"
                                        hint="Include how severe each one is, so the chef can plan safely. Needed if you answered yes." />
                                    <x-ui.field name="cuisine_preferences" label="Cuisine you’d like" :value="$draft['cuisine_preferences'] ?? null"
                                        placeholder="e.g. Modern South African, seafood" />
                                    @if (BookingForm::showBudget())
                                        @php $bands = BookingForm::budgetBands(); @endphp
                                        @if ($bands)
                                            <x-ui.field name="budget_band" label="Budget" type="select" :options="array_combine($bands, $bands)"
                                                :value="$draft['budget_band'] ?? null" placeholder="Prefer not to say" class="max-w-md" />
                                        @else
                                            <div class="max-w-md">
                                                <x-ui.field name="budget_band" label="Budget" type="select" disabled
                                                    :options="['[PLACEHOLDER] Band 1' => '[PLACEHOLDER] Band 1', '[PLACEHOLDER] Band 2' => '[PLACEHOLDER] Band 2']"
                                                    placeholder="Prefer not to say" />
                                                <p class="mt-2 text-sm text-muted">Draft view only: this question appears once budget bands are set in admin (Settings). <x-ui.draft-badge /></p>
                                            </div>
                                        @endif
                                    @endif
                                    <x-ui.field name="additional_info" :label="$labels['additional_info']" type="textarea" :value="$draft['additional_info'] ?? null" />
                                    <x-ui.field name="special_requests" label="Anything else we should know" type="textarea" :value="$draft['special_requests'] ?? null" />
                                </div>
                                @break

                            @case(4)
                                <div class="grid max-w-2xl gap-6 sm:grid-cols-[12rem_minmax(0,1fr)]">
                                    <x-ui.field name="full_name" label="Full name" required autocomplete="name" :value="$draft['full_name'] ?? null" class="sm:col-span-2" />
                                    <x-ui.field name="email" label="Email" type="email" required autocomplete="email" :value="$draft['email'] ?? null" class="sm:col-span-2" />
                                    <x-ui.field name="phone_country_code" label="Country code" type="select" required :options="BookingForm::CODES"
                                        :value="$draft['phone_country_code'] ?? '+27'" placeholder="Choose a code" autocomplete="tel-country-code" />
                                    <x-ui.field name="phone_number" label="Phone number" type="tel" required autocomplete="tel-national" inputmode="tel"
                                        :value="$draft['phone_number'] ?? null" placeholder="82 000 0000" />
                                </div>

                                @php
                                    $consentError = $errors->first('privacy_consent');
                                    $consentFocus = $consentError && array_key_first($errors->getMessages()) === 'privacy_consent';
                                @endphp
                                <div class="field max-w-2xl">
                                    <label for="field-privacy_consent" @class([
                                        'flex cursor-pointer items-start gap-4 rounded-2xl border-2 bg-white p-5',
                                        'border-ember' => $consentError,
                                        'border-line' => ! $consentError,
                                    ])>
                                        <input type="checkbox" id="field-privacy_consent" name="privacy_consent" value="1" required
                                            class="mt-1 h-5 w-5 shrink-0 accent-aubergine"
                                            @checked(! empty($draft['privacy_consent']))
                                            @if ($consentError) aria-invalid="true" aria-describedby="field-privacy_consent-error" @endif
                                            @if ($consentFocus) autofocus @endif>
                                        <span>
                                            I agree that Olami Chef Collective may use these details, including any dietary and allergy information, to reply to my enquiry and plan your booking{{ Content::privacyVisible() ? ', as described in the privacy notice' : '' }}.
                                            <span class="text-ember" aria-hidden="true">*</span>
                                            @if (Content::drafts())<x-ui.draft-badge />@endif
                                        </span>
                                    </label>
                                    @if ($consentError)
                                        <p id="field-privacy_consent-error" class="field-error">{{ $consentError }}</p>
                                    @endif
                                    {{-- Outside the label, so a tap on the link never ticks the box. --}}
                                    @if (Content::privacyVisible())
                                        <a href="{{ route('privacy') }}" class="link mt-2 inline-flex min-h-tap items-center" target="_blank" rel="noopener">Read the privacy notice<span class="sr-only"> (opens in a new tab)</span></a>
                                    @endif
                                </div>
                                @break
                        @endswitch

                        <div class="flex flex-col gap-4 pt-4 sm:flex-row-reverse sm:justify-end">
                            {{-- First in the form, so Enter means Continue. --}}
                            <x-ui.button type="submit" name="action" value="next" data-busy-label="Saving…">
                                <span data-label>{{ $fromReview ? 'Save and review' : ($step === 4 ? 'Review your enquiry' : 'Continue') }}</span>
                            </x-ui.button>
                            @if ($step > 1 && ! $fromReview)
                                <x-ui.button type="submit" name="action" value="back" variant="secondary" formnovalidate>Back</x-ui.button>
                            @endif
                        </div>
                    </form>
                @else
                    {{-- Review and send --}}
                    <p class="mt-6 max-w-prose text-lead">Check your answers. You can change anything before you send.</p>

                    <div class="mt-10 space-y-10">
                        @foreach ($summary as $n => $rows)
                            <section aria-labelledby="review-{{ $n }}" class="border-t-2 border-aubergine pt-6">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                                    <h3 id="review-{{ $n }}" class="font-display text-2xl">{{ BookingForm::stepName($n, $draft) }}</h3>
                                    <a href="{{ BookingForm::url('book', ['step' => $n, 'from' => 'review']) }}" class="link inline-flex min-h-tap items-center">
                                        Edit<span class="sr-only"> {{ mb_strtolower(BookingForm::stepName($n, $draft)) }}</span>
                                    </a>
                                </div>
                                <dl class="mt-4 divide-y divide-line">
                                    @foreach ($rows as [$label, $value])
                                        <div class="grid gap-1 py-3 sm:grid-cols-[14rem_minmax(0,1fr)] sm:gap-6">
                                            <dt class="text-muted">{{ $label }}</dt>
                                            <dd class="whitespace-pre-line break-words font-semibold">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </section>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ BookingForm::url('book.store') }}" class="mt-12 border-t-2 border-aubergine pt-8" data-once>
                        @csrf
                        <input type="hidden" name="token" value="{{ $draft['token'] }}">
                        <div class="hidden" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <p class="max-w-prose">This sends an enquiry, not a booking. We review every request and contact you to confirm.</p>
                        <div class="mt-8 flex flex-col gap-4 sm:flex-row-reverse sm:justify-end">
                            <x-ui.button type="submit" data-busy-label="Sending…"><span data-label>Send enquiry</span></x-ui.button>
                            <x-ui.button :href="BookingForm::url('book', ['step' => 4])" variant="secondary">Back</x-ui.button>
                        </div>
                    </form>
                @endif
            </div>

            <aside class="space-y-8 lg:pt-2" aria-label="About your enquiry">
                @if ($chosen && $step > 1)
                    <div class="tone-aubergine p-6">
                        <p class="text-sm text-muted-on-dark">Your experience</p>
                        <p class="mt-1 font-display text-xl">{{ $chosen->title }}</p>
                        @if ($step < 5)
                            <a href="{{ BookingForm::url('book', ['step' => 1]) }}" class="link mt-2 inline-flex min-h-tap items-center">Change</a>
                        @endif
                    </div>
                @endif
                <div class="space-y-3 text-base">
                    <p>Every enquiry is reviewed before it is confirmed. Your answers are kept as you go, so you can go back without losing them.</p>
                    <x-ui.whatsapp-link page="the booking page" />
                </div>
                @if (! empty(array_filter(\Illuminate\Support\Arr::except($draft, ['token']))))
                    <form method="POST" action="{{ BookingForm::url('book.reset') }}">
                        @csrf
                        <button type="submit" class="link inline-flex min-h-tap items-center text-sm">Clear my answers and start again</button>
                    </form>
                @endif
            </aside>
        </div>
    </x-ui.section>
@endsection
