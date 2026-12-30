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

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => $this->normalizePhone((string) $this->input('phone')),
        ]);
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

    protected function normalizePhone(string $phone): string
    {
        $phone = strtr($phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        $phone = preg_replace('/[^\d+]/', '', $phone) ?? '';

        if (str_starts_with($phone, '+20')) {
            $phone = substr($phone, 3);
        } elseif (str_starts_with($phone, '0020')) {
            $phone = substr($phone, 4);
        } elseif (str_starts_with($phone, '20') && strlen($phone) === 12) {
            $phone = substr($phone, 2);
        }

        $phone = ltrim($phone, '+');

        if (preg_match('/^1[0125][0-9]{8}$/', $phone)) {
            $phone = '0'.$phone;
        }

        return $phone;
    }
}
