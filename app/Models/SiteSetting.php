<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $fillable = [
        'site_name',
        'tagline_en',
        'tagline_ar',
        'hero_title_en',
        'hero_title_ar',
        'hero_lead_en',
        'hero_lead_ar',
        'collection_title_en',
        'collection_title_ar',
        'collection_lead_en',
        'collection_lead_ar',
        'logo_path',
        'logo_dark_path',
        'favicon_path',
        'og_image_path',
        'footer_logo_path',
        'placeholder_product_path',
        'hero_image_path',
        'hero_image_mobile_path',
        'category_image_1_path',
        'category_image_2_path',
        'size_chart_path',
        'logo_alt_en',
        'logo_alt_ar',
        'primary_color',
        'accent_color',
        'support_email',
        'support_phone',
        'instagram_url',
        'facebook_url',
        'tiktok_url',
        'youtube_url',
        'whatsapp_url',
        'twitter_url',
        'linkedin_url',
        'telegram_url',
        'pinterest_url',
        'snapchat_url',
        'instagram_hidden',
        'facebook_hidden',
        'tiktok_hidden',
        'youtube_hidden',
        'whatsapp_hidden',
        'twitter_hidden',
        'linkedin_hidden',
        'telegram_hidden',
        'pinterest_hidden',
        'snapchat_hidden',
        'pdf_footer_en',
        'pdf_footer_ar',
        'pdf_thank_you_en',
        'pdf_thank_you_ar',
        'invoice_notes_en',
        'invoice_notes_ar',
        'cart_policy_title_en',
        'cart_policy_title_ar',
        'cart_policy_body_en',
        'cart_policy_body_ar',
        'shipping_policy_title_en',
        'shipping_policy_title_ar',
        'shipping_policy_body_en',
        'shipping_policy_body_ar',
        'legal_terms_en',
        'legal_terms_ar',
        'legal_privacy_en',
        'legal_privacy_ar',
        'legal_cookies_en',
        'legal_cookies_ar',
        'home_category_1_id',
        'home_category_2_id',
        'home_tile_1_title_en',
        'home_tile_1_title_ar',
        'home_tile_2_title_en',
        'home_tile_2_title_ar',
        'meta_title_en',
        'meta_title_ar',
        'meta_description_en',
        'meta_description_ar',
        'meta_keywords_en',
        'meta_keywords_ar',
        'og_title_en',
        'og_title_ar',
        'og_description_en',
        'og_description_ar',
        'twitter_card',
        'robots',
        'canonical_url',
        'free_shipping_min_amount',
    ];

    protected $casts = [
        'instagram_hidden' => 'boolean',
        'facebook_hidden' => 'boolean',
        'tiktok_hidden' => 'boolean',
        'youtube_hidden' => 'boolean',
        'whatsapp_hidden' => 'boolean',
        'twitter_hidden' => 'boolean',
        'linkedin_hidden' => 'boolean',
        'telegram_hidden' => 'boolean',
        'pinterest_hidden' => 'boolean',
        'snapchat_hidden' => 'boolean',
    ];

    public static function current(): self
    {
        if (! Schema::hasTable('site_settings')) {
            return new self(config('branding.defaults', []));
        }

        return static::query()->firstOrCreate([], []);
    }
}
