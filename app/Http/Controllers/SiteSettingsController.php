<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Services\BrandingService;
use App\Services\PdfService;
use Illuminate\Http\Request;

class SiteSettingsController extends Controller
{
    public function edit(BrandingService $branding)
    {
        return view('admin.settings.branding', [
            'settings' => $branding->settings(),
            'branding' => $branding,
        ]);
    }

    public function update(Request $request, BrandingService $branding)
    {
        $rules = [
            'site_name' => 'nullable|string|max:255',
            'tagline_en' => 'nullable|string|max:255',
            'tagline_ar' => 'nullable|string|max:255',
            'hero_title_en' => 'nullable|string|max:255',
            'hero_title_ar' => 'nullable|string|max:255',
            'hero_lead_en' => 'nullable|string|max:500',
            'hero_lead_ar' => 'nullable|string|max:500',
            'collection_title_en' => 'nullable|string|max:255',
            'collection_title_ar' => 'nullable|string|max:255',
            'collection_lead_en' => 'nullable|string|max:500',
            'collection_lead_ar' => 'nullable|string|max:500',
            'support_email' => 'nullable|email|max:255',
            'support_phone' => 'nullable|string|max:50',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'favicon' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,ico|max:1024',
            'hero_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'hero_image_mobile' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'accent_color' => 'nullable|string|max:20',
            'pdf_footer_en' => 'nullable|string|max:500',
            'pdf_footer_ar' => 'nullable|string|max:500',
            'pdf_thank_you_en' => 'nullable|string|max:500',
            'pdf_thank_you_ar' => 'nullable|string|max:500',
            'invoice_notes_en' => 'nullable|string',
            'invoice_notes_ar' => 'nullable|string',
            'cart_policy_title_en' => 'nullable|string|max:255',
            'cart_policy_title_ar' => 'nullable|string|max:255',
            'cart_policy_body_en' => 'nullable|string',
            'cart_policy_body_ar' => 'nullable|string',
            'legal_terms_en' => 'nullable|string',
            'legal_terms_ar' => 'nullable|string',
            'legal_privacy_en' => 'nullable|string',
            'legal_privacy_ar' => 'nullable|string',
            'legal_cookies_en' => 'nullable|string',
            'legal_cookies_ar' => 'nullable|string',
        ];

        foreach (array_keys(config('branding.social_platforms', [])) as $platform) {
            $rules["{$platform}_url"] = 'nullable|string|max:500';
            $rules["{$platform}_hidden"] = 'nullable|boolean';
        }

        $validated = $request->validate($rules);
        $settings = SiteSetting::current();

        foreach (['invoice_notes_en', 'invoice_notes_ar', 'cart_policy_body_en', 'cart_policy_body_ar', 'legal_terms_en', 'legal_terms_ar', 'legal_privacy_en', 'legal_privacy_ar', 'legal_cookies_en', 'legal_cookies_ar'] as $notesField) {
            if (array_key_exists($notesField, $validated)) {
                $validated[$notesField] = trim(strip_tags($validated[$notesField] ?? '')) ?: null;
            }
        }

        foreach (['cart_policy_title_en', 'cart_policy_title_ar', 'tagline_en', 'tagline_ar', 'hero_title_en', 'hero_title_ar', 'hero_lead_en', 'hero_lead_ar', 'collection_title_en', 'collection_title_ar', 'collection_lead_en', 'collection_lead_ar'] as $titleField) {
            if (array_key_exists($titleField, $validated)) {
                $validated[$titleField] = trim(strip_tags($validated[$titleField] ?? '')) ?: null;
            }
        }

        foreach (array_keys(config('branding.social_platforms', [])) as $platform) {
            $field = "{$platform}_url";
            if (array_key_exists($field, $validated)) {
                $raw = trim($validated[$field] ?? '');
                $validated[$field] = $raw === '' ? null : $branding->normalizeSocialUrl($raw, $platform);
            }
            $hiddenField = "{$platform}_hidden";
            $validated[$hiddenField] = $request->boolean($hiddenField);
        }

        $scalarFields = [
            'site_name', 'tagline_en', 'tagline_ar',
            'hero_title_en', 'hero_title_ar', 'hero_lead_en', 'hero_lead_ar',
            'collection_title_en', 'collection_title_ar', 'collection_lead_en', 'collection_lead_ar',
            'accent_color', 'support_email', 'support_phone',
            'pdf_footer_en', 'pdf_footer_ar', 'pdf_thank_you_en', 'pdf_thank_you_ar',
            'invoice_notes_en', 'invoice_notes_ar',
            'cart_policy_title_en', 'cart_policy_title_ar',
            'cart_policy_body_en', 'cart_policy_body_ar',
            'legal_terms_en', 'legal_terms_ar',
            'legal_privacy_en', 'legal_privacy_ar',
            'legal_cookies_en', 'legal_cookies_ar',
        ];
        foreach (array_keys(config('branding.social_platforms', [])) as $platform) {
            $scalarFields[] = "{$platform}_url";
            $scalarFields[] = "{$platform}_hidden";
        }

        foreach ($scalarFields as $field) {
            if (array_key_exists($field, $validated)) {
                $settings->{$field} = $validated[$field];
            }
        }

        $fileMap = [
            'logo' => 'logo_path',
            'favicon' => 'favicon_path',
            'hero_image' => 'hero_image_path',
            'hero_image_mobile' => 'hero_image_mobile_path',
        ];

        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $branding->deleteStoredFile($settings->{$column});
                $settings->{$column} = $branding->uploadFile($request->file($input), $input);
            }
        }

        $settings->save();
        $branding->clearCache();

        return redirect()->route('admin.settings.branding')->with('success', __('branding.saved'));
    }

    public function shippingPolicy(BrandingService $branding)
    {
        return view('admin.settings.shipping-policy', [
            'settings' => $branding->settings(),
            'ready' => $branding->shippingPolicyReady(),
        ]);
    }

    public function updateShippingPolicy(Request $request, BrandingService $branding)
    {
        if (! $branding->shippingPolicyReady()) {
            return redirect()->route('admin.settings.shippingPolicy')->with('error', __('shipping_policy.not_ready'));
        }

        $validated = $request->validate([
            'shipping_policy_title_en' => 'nullable|string|max:255',
            'shipping_policy_title_ar' => 'nullable|string|max:255',
            'shipping_policy_body_en' => 'nullable|string|max:20000',
            'shipping_policy_body_ar' => 'nullable|string|max:20000',
        ]);

        $settings = SiteSetting::current();
        foreach (['shipping_policy_title_en', 'shipping_policy_title_ar', 'shipping_policy_body_en', 'shipping_policy_body_ar'] as $field) {
            $settings->{$field} = trim(strip_tags($validated[$field] ?? '')) ?: null;
        }
        $settings->save();
        $branding->clearCache();

        return redirect()->route('admin.settings.shippingPolicy')->with('success', __('shipping_policy.saved'));
    }

    public function pdfPreview(Request $request, PdfService $pdf)
    {
        return $pdf->previewSampleInvoice($request->get('lang'));
    }
}
