{{--
    Short privacy line under a form. Shown only where the privacy notice
    can be shown (approved, or drafts locally), so production never links
    to a page that is still with legal review.
--}}
@if (\App\Support\Content::privacyVisible())
    <p {{ $attributes->class('text-sm text-muted') }}>
        We use your details only to reply to you and plan your event. See our <a href="{{ route('privacy') }}" class="link">privacy notice</a>.
        @unless (config('olami.privacy_approved'))<x-ui.draft-badge />@endunless
    </p>
@endif
