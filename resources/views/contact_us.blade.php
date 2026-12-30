<x-web.layout :seo="$seo ?? null" :title="__('web.title_contact')">

@push('styles')
<style>
    .contact-container {
        max-width: 600px;
        margin: 2rem auto 4rem;
        background: white;
        padding: 30px;
        border-radius: var(--radius-lg, 16px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        border: 1px solid var(--brand-border, #e5e7eb);
    }

    .contact-container h1 {
        text-align: center;
    }

    .contact-info {
        margin: 20px 0;
        text-align: center;
    }

    .social-icons {
        text-align: center;
        margin-top: 20px;
    }

    .social-icons .social-link {
        margin: 0 6px;
    }

    .contact-form {
        margin-top: 30px;
    }

    .contact-field {
        margin: 0 0 12px;
    }

    .contact-form input,
    .contact-form textarea {
        width: 100%;
        padding: 12px;
        margin: 0;
        border: 1px solid #ccc;
        border-radius: 6px;
        background: #fff;
    }

    .contact-form input.is-invalid,
    .contact-form textarea.is-invalid,
    .g-recaptcha.is-invalid {
        border-color: #dc3545;
    }

    .g-recaptcha.is-invalid {
        display: inline-block;
        padding: 4px;
        border: 1px solid #dc3545;
        border-radius: 6px;
    }

    .contact-field .text-danger.small {
        margin: 6px 0 0;
        display: block;
    }

    .contact-form button {
        width: 100%;
        padding: 12px;
        margin-top: 8px;
        background-color: #111;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    }

    .contact-form button:hover {
        background-color: #333;
    }

    .contact-hp {
        position: absolute;
        left: -10000px;
        width: 1px;
        height: 1px;
        overflow: hidden;
    }

    .g-recaptcha {
        margin: 4px 0 0;
    }

    [data-bs-theme="dark"] .contact-container {
        background: #161b22;
        border-color: #30363d;
    }

    [data-bs-theme="dark"] .contact-form input,
    [data-bs-theme="dark"] .contact-form textarea {
        background: #0d1117;
        border-color: #30363d;
        color: #e6edf3;
    }

    [data-bs-theme="dark"] .contact-form input.is-invalid,
    [data-bs-theme="dark"] .contact-form textarea.is-invalid,
    [data-bs-theme="dark"] .g-recaptcha.is-invalid {
        border-color: #f85149;
    }

    [data-bs-theme="dark"] .contact-field .text-danger {
        color: #ff7b72 !important;
    }
</style>
@endpush

<div class="contact-container">
    <h1>{{ __('web.title_contact') }}</h1>

    <div class="contact-info">
        <p>{{ __('web.location') }}: Cairo, Egypt</p>
    </div>

    <div class="social-icons">
        <x-web.social-links class="d-inline-flex gap-3 justify-content-center" />
    </div>

    <div class="contact-form">
        <x-alert-success />

        <form action="{{ route('contact.send') }}" method="post" autocomplete="off" novalidate>
            @csrf
            <div class="contact-field">
                <input type="text" name="name" placeholder="{{ __('web.name_placeholder') }}" value="{{ old('name') }}" class="@error('name') is-invalid @enderror" required>
                @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="contact-field">
                <input type="email" name="email" placeholder="{{ __('web.email_placeholder') }}" value="{{ old('email') }}" class="@error('email') is-invalid @enderror" required>
                @error('email')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="contact-field">
                <input type="tel" name="phone" placeholder="{{ __('web.contact_phone_placeholder') }}" value="{{ old('phone') }}" inputmode="tel" maxlength="20" class="@error('phone') is-invalid @enderror" required>
                @error('phone')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="contact-field">
                <textarea name="message" rows="5" placeholder="{{ __('web.message_placeholder') }}" class="@error('message') is-invalid @enderror @error('hp_token') is-invalid @enderror" required>{{ old('message') }}</textarea>
                @error('message')<div class="text-danger small">{{ $message }}</div>@enderror
                @error('hp_token')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="contact-hp" aria-hidden="true">
                <label for="hp_token">Leave blank</label>
                <input type="text" name="hp_token" id="hp_token" value="" tabindex="-1" autocomplete="off">
            </div>
            @if (filled(config('services.recaptcha.site_key')))
                <div class="contact-field">
                    <div class="g-recaptcha @error('g-recaptcha-response') is-invalid @enderror" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
                    @error('g-recaptcha-response')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            @endif
            <button type="submit">{{ __('web.send_button') }}</button>
        </form>
    </div>
</div>

@if (filled(config('services.recaptcha.site_key')))
    @push('scripts')
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
@endif

</x-web.layout>
