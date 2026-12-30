<?php

namespace App\Http\Requests;

use App\Services\ContactFormGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => ['required', 'string', 'regex:/^01[0125][0-9]{8}$/'],
            'message' => 'required|string|max:2000',
            'hp_token' => 'nullable|string|max:0',
            'g-recaptcha-response' => app(ContactFormGuard::class)->required($this) ? 'required|string' : 'nullable|string',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $guard = app(ContactFormGuard::class);

            if ($guard->looksLikeSpam((string) $this->input('message'))) {
                $validator->errors()->add('message', __('web.contact_rejected'));
            }

            if ($guard->required($this) && ! $guard->verify($this->input('g-recaptcha-response'), $this->ip())) {
                $validator->errors()->add('g-recaptcha-response', __('web.contact_captcha'));
            }
        });
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('web.contact_phone_invalid'),
            'phone.regex' => __('web.contact_phone_invalid'),
            'hp_token.max' => __('web.contact_rejected'),
            'g-recaptcha-response.required' => __('web.contact_captcha'),
        ];
    }
}
