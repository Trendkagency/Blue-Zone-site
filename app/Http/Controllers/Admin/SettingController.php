<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\View\ViewModels\SettingViewModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $fcmDefaults = [
            'fcm_server_key'          => config('fcm.server_key', ''),
            'fcm_project_id'          => config('fcm.project_id', ''),
            'fcm_api_key'             => config('fcm.api_key', ''),
            'fcm_messaging_sender_id' => config('fcm.messaging_sender_id', ''),
            'fcm_app_id'              => config('fcm.app_id', ''),
            'fcm_vapid_key'           => config('fcm.vapid_key', ''),
            'fcm_notify_low_stock'    => config('fcm.triggers.low_stock', true),
            'fcm_notify_out_stock'    => config('fcm.triggers.out_stock', true),
            'fcm_notify_transfers'    => config('fcm.triggers.transfers', true),
            'fcm_notify_issues'       => config('fcm.triggers.issues', true),
            'fcm_sound_enabled'       => config('fcm.sound_enabled', true),
        ];

        $defaults = SettingViewModel::all();
        $saved = Setting::getAll();
        $settings = array_merge($fcmDefaults, $defaults, $saved);


        $defaultOrder = $defaults['landing_sections_order'] ?? array_keys(SettingViewModel::landingSections());
        $configuredOrder = $settings['landing_sections_order'] ?? $defaultOrder;
        if (is_string($configuredOrder)) {
            $decoded = json_decode($configuredOrder, true);
            if (is_array($decoded)) {
                $configuredOrder = $decoded;
            }
        }
        if (!is_array($configuredOrder) || empty($configuredOrder)) {
            $configuredOrder = $defaultOrder;
        }

        $allKnownSections = array_keys(SettingViewModel::landingSections());
        $landingSectionsOrder = array_values(array_intersect($configuredOrder, $allKnownSections));
        $missingSections = array_diff($allKnownSections, $landingSectionsOrder);
        foreach ($missingSections as $missing) {
            $landingSectionsOrder[] = $missing;
        }

        return view('admin.settings.index', [
            'settings' => $this->scalarise($settings),
            'landingSectionsOrder' => $landingSectionsOrder,
            'landingSectionsMeta' => SettingViewModel::landingSections(),
            'invoiceTemplate' => $this->safeResolve('invoice template', fn () => \App\Services\InvoiceTemplateService::getTemplate(), []),
            'invoicePreviewOrder' => $this->safeResolve('invoice preview order', fn () => \App\Services\InvoiceTemplateService::getPreviewOrder(), []),
            'purchaseInvoiceTemplate' => $this->safeResolve('purchase invoice template', fn () => \App\Services\InvoiceTemplateService::getPurchaseTemplate(), []),
            'purchasePreviewInvoice' => $this->safeResolve('purchase invoice preview', fn () => \App\Services\InvoiceTemplateService::getPreviewPurchaseInvoice(), []),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // General
            'site_name' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'default_language' => ['nullable', 'string', 'in:en,ar'],
            'currency' => ['nullable', 'string', 'max:10'],
            'currency_symbol' => ['nullable', 'string', 'max:20'],
            'currency_position' => ['nullable', 'string', 'in:auto,before,after'],
            'currency_decimals' => ['nullable', 'integer', 'min:0', 'max:4'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'enable_whatsapp' => ['nullable', 'boolean'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'whatsapp_default_message' => ['nullable', 'string', 'max:255'],
            'whatsapp_position' => ['nullable', 'string', 'in:auto,bottom_right,bottom_left'],

            // Social Media Links (Dynamic Storefront Footer)
            'social_instagram' => ['nullable', 'string', 'max:500'],
            'social_x' => ['nullable', 'string', 'max:500'],
            'social_facebook' => ['nullable', 'string', 'max:500'],
            'social_linkedin' => ['nullable', 'string', 'max:500'],
            'social_youtube' => ['nullable', 'string', 'max:500'],
            'social_tiktok' => ['nullable', 'string', 'max:500'],
            'social_snapchat' => ['nullable', 'string', 'max:500'],
            'social_telegram' => ['nullable', 'string', 'max:500'],
            'social_whatsapp' => ['nullable', 'string', 'max:500'],
            'social_pinterest' => ['nullable', 'string', 'max:500'],

            // Typography & Fonts
            'font_family' => ['nullable', 'string', 'max:100'],
            'font_heading_family' => ['nullable', 'string', 'max:100'],
            'font_size_base' => ['nullable', 'string', 'max:20'],
            'font_weight_headings' => ['nullable', 'string', 'max:20'],
            'font_weight_body' => ['nullable', 'string', 'max:20'],
            'font_letter_spacing' => ['nullable', 'string', 'max:20'],

            // Store & Inventory
            'low_stock_threshold' => ['nullable', 'integer', 'min:1'],
            'zero_stock_behavior' => ['nullable', 'string', 'in:mark_out_of_stock,allow_backorders,hide_product'],
            'enable_reviews' => ['nullable', 'boolean'],
            'enable_coupons' => ['nullable', 'boolean'],

            // Payments & Tax Controls
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_number' => ['required', 'string', 'max:50'],
            'enable_tax' => ['nullable', 'boolean'],
            'prices_include_tax' => ['nullable', 'boolean'],
            'enable_online_payment' => ['nullable', 'boolean'],
            'enable_cod' => ['nullable', 'boolean'],

            // Payment Gateways & Webhooks
            'payment_stripe_enabled' => ['nullable', 'boolean'],
            'payment_stripe_mode' => ['nullable', 'string', 'in:test,live'],
            'payment_stripe_public_key' => ['nullable', 'string', 'max:255'],
            'payment_stripe_secret_key' => ['nullable', 'string', 'max:255'],
            'payment_stripe_webhook_secret' => ['nullable', 'string', 'max:255'],
            'payment_cod_enabled' => ['nullable', 'boolean'],
            'payment_cod_extra_fee' => ['nullable', 'numeric', 'min:0'],
            'payment_default_gateway' => ['nullable', 'string', 'in:stripe,cod'],

            // Shipping
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0'],
            'flat_shipping_rate' => ['nullable', 'numeric', 'min:0'],

            // Notifications & Audio
            'notify_low_stock' => ['nullable', 'boolean'],
            'notify_new_order' => ['nullable', 'boolean'],
            'toast_sound_enabled' => ['nullable', 'boolean'],

            // Product & Call-to-Action Buttons Customizer
            'btn_buy_now_text_en' => ['nullable', 'string', 'max:255'],
            'btn_buy_now_text_ar' => ['nullable', 'string', 'max:255'],
            'btn_buy_now_icon' => ['nullable', 'string', 'max:100'],
            'btn_buy_now_subtext_en' => ['nullable', 'string', 'max:255'],
            'btn_buy_now_subtext_ar' => ['nullable', 'string', 'max:255'],
            'btn_cart_text_en' => ['nullable', 'string', 'max:255'],
            'btn_cart_text_ar' => ['nullable', 'string', 'max:255'],
            'btn_quick_add_text_en' => ['nullable', 'string', 'max:255'],
            'btn_quick_add_text_ar' => ['nullable', 'string', 'max:255'],
            'btn_view_details_text_en' => ['nullable', 'string', 'max:255'],
            'btn_view_details_text_ar' => ['nullable', 'string', 'max:255'],
            'btn_out_of_stock_text_en' => ['nullable', 'string', 'max:255'],
            'btn_out_of_stock_text_ar' => ['nullable', 'string', 'max:255'],
            'btn_preorder_text_en' => ['nullable', 'string', 'max:255'],
            'btn_preorder_text_ar' => ['nullable', 'string', 'max:255'],
            'btn_bundle_buy_text_en' => ['nullable', 'string', 'max:255'],
            'btn_bundle_buy_text_ar' => ['nullable', 'string', 'max:255'],

            // Firebase Cloud Messaging (FCM) Configuration
            'fcm_server_key' => ['nullable', 'string', 'max:500'],
            'fcm_project_id' => ['nullable', 'string', 'max:255'],
            'fcm_api_key' => ['nullable', 'string', 'max:255'],
            'fcm_auth_domain' => ['nullable', 'string', 'max:255'],
            'fcm_storage_bucket' => ['nullable', 'string', 'max:255'],
            'fcm_messaging_sender_id' => ['nullable', 'string', 'max:255'],
            'fcm_app_id' => ['nullable', 'string', 'max:255'],
            'fcm_measurement_id' => ['nullable', 'string', 'max:255'],
            'fcm_vapid_key' => ['nullable', 'string', 'max:500'],
            'fcm_notify_low_stock' => ['nullable', 'boolean'],
            'fcm_notify_out_stock' => ['nullable', 'boolean'],
            'fcm_notify_transfers' => ['nullable', 'boolean'],
            'fcm_notify_issues' => ['nullable', 'boolean'],
            'fcm_sound_enabled' => ['nullable', 'boolean'],


            // Landing Page Section Order
            'landing_sections_order' => ['nullable'],

            // Master Section Switches
            'landing_hero_slider_enabled' => ['nullable', 'boolean'],
            'landing_who_we_are_enabled' => ['nullable', 'boolean'],
            'landing_philosophy_enabled' => ['nullable', 'boolean'],
            'landing_new_arrivals_enabled' => ['nullable', 'boolean'],
            'landing_featured_products_enabled' => ['nullable', 'boolean'],
            'landing_products_vertical_enabled' => ['nullable', 'boolean'],
            'landing_blue_mind_flagship_enabled' => ['nullable', 'boolean'],
            'landing_five_blue_zones_enabled' => ['nullable', 'boolean'],
            'landing_bluemint_preps_enabled' => ['nullable', 'boolean'],
            'landing_our_science_enabled' => ['nullable', 'boolean'],
            'landing_journal_news_enabled' => ['nullable', 'boolean'],
            'landing_final_cta_enabled' => ['nullable', 'boolean'],

            // Landing Page Detailed Elements
            'landing_announcement_enabled' => ['nullable', 'boolean'],
            'landing_announcement_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_announcement_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_announcement_text_en' => ['nullable', 'string', 'max:500'],
            'landing_announcement_text_ar' => ['nullable', 'string', 'max:500'],
            'landing_announcement_link' => ['nullable', 'string', 'max:255'],

            'landing_hero_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_hero_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_hero_title_en' => ['nullable', 'string', 'max:255'],
            'landing_hero_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_hero_subtitle_en' => ['nullable', 'string', 'max:1000'],
            'landing_hero_subtitle_ar' => ['nullable', 'string', 'max:1000'],
            'landing_hero_cta_primary_text_en' => ['nullable', 'string', 'max:100'],
            'landing_hero_cta_primary_text_ar' => ['nullable', 'string', 'max:100'],
            'landing_hero_cta_primary_link' => ['nullable', 'string', 'max:255'],
            'landing_hero_cta_secondary_text_en' => ['nullable', 'string', 'max:100'],
            'landing_hero_cta_secondary_text_ar' => ['nullable', 'string', 'max:100'],
            'landing_hero_cta_secondary_link' => ['nullable', 'string', 'max:255'],

            'landing_stats_enabled' => ['nullable', 'boolean'],
            'landing_stat_1_val' => ['nullable', 'string', 'max:50'],
            'landing_stat_1_label_en' => ['nullable', 'string', 'max:255'],
            'landing_stat_1_label_ar' => ['nullable', 'string', 'max:255'],
            'landing_stat_2_val' => ['nullable', 'string', 'max:50'],
            'landing_stat_2_label_en' => ['nullable', 'string', 'max:255'],
            'landing_stat_2_label_ar' => ['nullable', 'string', 'max:255'],
            'landing_stat_3_val' => ['nullable', 'string', 'max:50'],
            'landing_stat_3_label_en' => ['nullable', 'string', 'max:255'],
            'landing_stat_3_label_ar' => ['nullable', 'string', 'max:255'],
            'landing_stat_4_val' => ['nullable', 'string', 'max:50'],
            'landing_stat_4_label_en' => ['nullable', 'string', 'max:255'],
            'landing_stat_4_label_ar' => ['nullable', 'string', 'max:255'],

            'landing_philosophy_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_philosophy_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_philosophy_title_en' => ['nullable', 'string', 'max:255'],
            'landing_philosophy_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_philosophy_desc_en' => ['nullable', 'string', 'max:2000'],
            'landing_philosophy_desc_ar' => ['nullable', 'string', 'max:2000'],

            'landing_zones_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_zones_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_zones_title_en' => ['nullable', 'string', 'max:255'],
            'landing_zones_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_zones_desc_en' => ['nullable', 'string', 'max:2000'],
            'landing_zones_desc_ar' => ['nullable', 'string', 'max:2000'],

            'landing_products_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_products_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_products_title_en' => ['nullable', 'string', 'max:255'],
            'landing_products_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_products_subtitle_en' => ['nullable', 'string', 'max:1000'],
            'landing_products_subtitle_ar' => ['nullable', 'string', 'max:1000'],
            'landing_products_limit' => ['nullable', 'integer', 'min:1', 'max:24'],
            'landing_products_cta_text_en' => ['nullable', 'string', 'max:100'],
            'landing_products_cta_text_ar' => ['nullable', 'string', 'max:100'],

            'landing_quality_enabled' => ['nullable', 'boolean'],
            'landing_quality_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_quality_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_quality_title_en' => ['nullable', 'string', 'max:255'],
            'landing_quality_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_quality_desc_en' => ['nullable', 'string', 'max:2000'],
            'landing_quality_desc_ar' => ['nullable', 'string', 'max:2000'],

            'landing_testimonials_enabled' => ['nullable', 'boolean'],
            'landing_testimonials_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_testimonials_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_testimonials_title_en' => ['nullable', 'string', 'max:255'],
            'landing_testimonials_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_testimonials_subtitle_en' => ['nullable', 'string', 'max:1000'],
            'landing_testimonials_subtitle_ar' => ['nullable', 'string', 'max:1000'],

            'landing_faqs_enabled' => ['nullable', 'boolean'],
            'landing_faqs_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_faqs_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_faqs_title_en' => ['nullable', 'string', 'max:255'],
            'landing_faqs_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_faqs_subtitle_en' => ['nullable', 'string', 'max:1000'],
            'landing_faqs_subtitle_ar' => ['nullable', 'string', 'max:1000'],

            'landing_newsletter_enabled' => ['nullable', 'boolean'],
            'landing_newsletter_badge_en' => ['nullable', 'string', 'max:255'],
            'landing_newsletter_badge_ar' => ['nullable', 'string', 'max:255'],
            'landing_newsletter_title_en' => ['nullable', 'string', 'max:255'],
            'landing_newsletter_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_newsletter_desc_en' => ['nullable', 'string', 'max:2000'],
            'landing_newsletter_desc_ar' => ['nullable', 'string', 'max:2000'],
            'landing_newsletter_discount_badge' => ['nullable', 'string', 'max:50'],
            'landing_newsletter_btn_en' => ['nullable', 'string', 'max:100'],
            'landing_newsletter_btn_ar' => ['nullable', 'string', 'max:100'],

            'landing_meta_title_en' => ['nullable', 'string', 'max:255'],
            'landing_meta_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_meta_desc_en' => ['nullable', 'string', 'max:1000'],
            'landing_meta_desc_ar' => ['nullable', 'string', 'max:1000'],
            'landing_meta_keywords' => ['nullable', 'string', 'max:500'],

            // 6 Pillars Studio & Management
            'pillars_layout_format' => ['nullable', 'string', 'in:orbital_matrix,showcase_grid,interactive_accordion'],
            'pillars_accent_color' => ['nullable', 'string', 'in:green,cyan,navy,amber,purple'],
            'pillars_card_style' => ['nullable', 'string', 'in:adaptive,glassmorphism,elevated_card'],
            'pillars_show_orbital' => ['nullable', 'boolean'],
            'pillars_show_tags' => ['nullable', 'boolean'],
            'pillars_show_numbers' => ['nullable', 'boolean'],

            'pillars_eyebrow_en' => ['nullable', 'string', 'max:255'],
            'pillars_eyebrow_ar' => ['nullable', 'string', 'max:255'],
            'pillars_heading_prefix_en' => ['nullable', 'string', 'max:255'],
            'pillars_heading_prefix_ar' => ['nullable', 'string', 'max:255'],
            'pillars_heading_highlight_en' => ['nullable', 'string', 'max:255'],
            'pillars_heading_highlight_ar' => ['nullable', 'string', 'max:255'],
            'pillars_description_en' => ['nullable', 'string', 'max:2000'],
            'pillars_description_ar' => ['nullable', 'string', 'max:2000'],
            'pillars_center_title_en' => ['nullable', 'string', 'max:100'],
            'pillars_center_title_ar' => ['nullable', 'string', 'max:100'],
            'pillars_center_subtitle_en' => ['nullable', 'string', 'max:100'],
            'pillars_center_subtitle_ar' => ['nullable', 'string', 'max:100'],

            // Items 1 through 6
            'pillars_item_1_num' => ['nullable', 'string', 'max:20'],
            'pillars_item_1_icon' => ['nullable', 'string', 'max:100'],
            'pillars_item_1_menu_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_1_menu_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_1_title_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_1_title_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_1_tag_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_1_tag_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_1_desc_en' => ['nullable', 'string'],
            'pillars_item_1_desc_ar' => ['nullable', 'string'],

            'pillars_item_2_num' => ['nullable', 'string', 'max:20'],
            'pillars_item_2_icon' => ['nullable', 'string', 'max:100'],
            'pillars_item_2_menu_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_2_menu_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_2_title_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_2_title_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_2_tag_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_2_tag_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_2_desc_en' => ['nullable', 'string'],
            'pillars_item_2_desc_ar' => ['nullable', 'string'],

            'pillars_item_3_num' => ['nullable', 'string', 'max:20'],
            'pillars_item_3_icon' => ['nullable', 'string', 'max:100'],
            'pillars_item_3_menu_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_3_menu_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_3_title_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_3_title_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_3_tag_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_3_tag_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_3_desc_en' => ['nullable', 'string'],
            'pillars_item_3_desc_ar' => ['nullable', 'string'],

            'pillars_item_4_num' => ['nullable', 'string', 'max:20'],
            'pillars_item_4_icon' => ['nullable', 'string', 'max:100'],
            'pillars_item_4_menu_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_4_menu_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_4_title_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_4_title_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_4_tag_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_4_tag_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_4_desc_en' => ['nullable', 'string'],
            'pillars_item_4_desc_ar' => ['nullable', 'string'],

            'pillars_item_5_num' => ['nullable', 'string', 'max:20'],
            'pillars_item_5_icon' => ['nullable', 'string', 'max:100'],
            'pillars_item_5_menu_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_5_menu_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_5_title_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_5_title_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_5_tag_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_5_tag_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_5_desc_en' => ['nullable', 'string'],
            'pillars_item_5_desc_ar' => ['nullable', 'string'],

            'pillars_item_6_num' => ['nullable', 'string', 'max:20'],
            'pillars_item_6_icon' => ['nullable', 'string', 'max:100'],
            'pillars_item_6_menu_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_6_menu_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_6_title_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_6_title_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_6_tag_en' => ['nullable', 'string', 'max:255'],
            'pillars_item_6_tag_ar' => ['nullable', 'string', 'max:255'],
            'pillars_item_6_desc_en' => ['nullable', 'string'],
            'pillars_item_6_desc_ar' => ['nullable', 'string'],
        ]);

        // General settings
        if (isset($validated['site_name'])) Setting::set('site_name', $validated['site_name'], 'general');
        if (isset($validated['tagline'])) Setting::set('tagline', $validated['tagline'], 'general');
        if (isset($validated['default_language'])) Setting::set('default_language', $validated['default_language'], 'general');
        if (isset($validated['currency'])) Setting::set('currency', strtoupper(trim($validated['currency'])), 'general');
        if (array_key_exists('currency_symbol', $validated)) Setting::set('currency_symbol', trim($validated['currency_symbol'] ?? ''), 'general');
        if (isset($validated['currency_position'])) Setting::set('currency_position', $validated['currency_position'], 'general');
        if (isset($validated['currency_decimals'])) Setting::set('currency_decimals', (int) $validated['currency_decimals'], 'general', 'integer');
        if (isset($validated['timezone'])) Setting::set('timezone', $validated['timezone'], 'general');
        if (isset($validated['contact_email'])) Setting::set('contact_email', $validated['contact_email'], 'general');
        if (isset($validated['contact_phone'])) Setting::set('contact_phone', $validated['contact_phone'], 'general');
        Setting::set('enable_whatsapp', $request->boolean('enable_whatsapp'), 'general', 'boolean');
        if (isset($validated['whatsapp_number'])) Setting::set('whatsapp_number', $validated['whatsapp_number'], 'general');
        if (isset($validated['whatsapp_default_message'])) Setting::set('whatsapp_default_message', $validated['whatsapp_default_message'], 'general');

        // Social Media Links (Dynamic Storefront Footer)
        $socialFields = [
            'social_instagram',
            'social_x',
            'social_facebook',
            'social_linkedin',
            'social_youtube',
            'social_tiktok',
            'social_snapchat',
            'social_telegram',
            'social_whatsapp',
            'social_pinterest',
        ];
        foreach ($socialFields as $socialField) {
            if ($request->exists($socialField)) {
                Setting::set($socialField, trim((string) $request->input($socialField, '')), 'social');
            }
        }
        if (isset($validated['font_family'])) Setting::set('font_family', $validated['font_family'], 'general');
        if (isset($validated['font_heading_family'])) Setting::set('font_heading_family', $validated['font_heading_family'], 'general');
        if (isset($validated['font_size_base'])) Setting::set('font_size_base', $validated['font_size_base'], 'general');
        if (isset($validated['font_weight_headings'])) Setting::set('font_weight_headings', $validated['font_weight_headings'], 'general');
        if (isset($validated['font_weight_body'])) Setting::set('font_weight_body', $validated['font_weight_body'], 'general');
        if (isset($validated['font_letter_spacing'])) Setting::set('font_letter_spacing', $validated['font_letter_spacing'], 'general');

        // Store & Inventory
        if (isset($validated['low_stock_threshold'])) Setting::set('low_stock_threshold', (int) $validated['low_stock_threshold'], 'store', 'integer');
        if (isset($validated['zero_stock_behavior'])) Setting::set('zero_stock_behavior', $validated['zero_stock_behavior'], 'store');
        Setting::set('enable_reviews', $request->boolean('enable_reviews'), 'store', 'boolean');
        Setting::set('enable_coupons', $request->boolean('enable_coupons'), 'store', 'boolean');

        // Product & Call-to-Action Buttons
        $btnKeys = [
            'btn_buy_now_text_en', 'btn_buy_now_text_ar', 'btn_buy_now_icon',
            'btn_buy_now_subtext_en', 'btn_buy_now_subtext_ar',
            'btn_cart_text_en', 'btn_cart_text_ar',
            'btn_quick_add_text_en', 'btn_quick_add_text_ar',
            'btn_view_details_text_en', 'btn_view_details_text_ar',
            'btn_out_of_stock_text_en', 'btn_out_of_stock_text_ar',
            'btn_preorder_text_en', 'btn_preorder_text_ar',
            'btn_bundle_buy_text_en', 'btn_bundle_buy_text_ar',
        ];
        foreach ($btnKeys as $bKey) {
            if ($request->has($bKey) || isset($validated[$bKey])) {
                Setting::set($bKey, trim((string) $request->input($bKey, '')), 'product_buttons');
            }
        }

        // Taxes & Payments
        Setting::set('tax_percentage', (float) $validated['tax_percentage'], 'tax', 'float');
        Setting::set('tax_number', $validated['tax_number'], 'tax', 'string');
        Setting::set('enable_tax', $request->boolean('enable_tax', true), 'tax', 'boolean');
        Setting::set('prices_include_tax', $request->boolean('prices_include_tax', false), 'tax', 'boolean');
        Setting::set('enable_online_payment', $request->boolean('enable_online_payment', $request->boolean('payment_stripe_enabled')), 'commerce', 'boolean');
        Setting::set('enable_cod', $request->boolean('enable_cod', $request->boolean('payment_cod_enabled')), 'commerce', 'boolean');

        // Payment Gateways & Webhooks
        Setting::set('payment_stripe_enabled', $request->boolean('payment_stripe_enabled', $request->boolean('enable_online_payment')), 'payment', 'boolean');
        if (isset($validated['payment_stripe_mode'])) Setting::set('payment_stripe_mode', $validated['payment_stripe_mode'], 'payment');
        if (isset($validated['payment_stripe_public_key'])) Setting::set('payment_stripe_public_key', $validated['payment_stripe_public_key'], 'payment');
        // A blank secret field means "keep the stored key", never "erase it".
        if (! empty($validated['payment_stripe_secret_key'])) Setting::set('payment_stripe_secret_key', $validated['payment_stripe_secret_key'], 'payment');
        if (! empty($validated['payment_stripe_webhook_secret'])) Setting::set('payment_stripe_webhook_secret', $validated['payment_stripe_webhook_secret'], 'payment');
        Setting::set('payment_cod_enabled', $request->boolean('payment_cod_enabled', $request->boolean('enable_cod')), 'payment', 'boolean');
        if (isset($validated['payment_cod_extra_fee'])) Setting::set('payment_cod_extra_fee', (float) $validated['payment_cod_extra_fee'], 'payment', 'float');
        if (isset($validated['payment_default_gateway'])) Setting::set('payment_default_gateway', $validated['payment_default_gateway'], 'payment');

        // Shipping
        if (isset($validated['free_shipping_threshold'])) Setting::set('free_shipping_threshold', (float) $validated['free_shipping_threshold'], 'shipping', 'float');
        if (isset($validated['flat_shipping_rate'])) Setting::set('flat_shipping_rate', (float) $validated['flat_shipping_rate'], 'shipping', 'float');

        // Notifications & Audio
        Setting::set('notify_low_stock', $request->boolean('notify_low_stock'), 'alerts', 'boolean');
        Setting::set('notify_new_order', $request->boolean('notify_new_order'), 'alerts', 'boolean');
        Setting::set('toast_sound_enabled', $request->boolean('toast_sound_enabled', true), 'alerts', 'boolean');

        // Firebase Cloud Messaging (FCM) Configuration & Real-Time Triggers
        if (isset($validated['fcm_server_key'])) Setting::set('fcm_server_key', $validated['fcm_server_key'], 'fcm');
        if (isset($validated['fcm_project_id'])) Setting::set('fcm_project_id', $validated['fcm_project_id'], 'fcm');
        if (isset($validated['fcm_api_key'])) Setting::set('fcm_api_key', $validated['fcm_api_key'], 'fcm');
        if (isset($validated['fcm_auth_domain'])) Setting::set('fcm_auth_domain', $validated['fcm_auth_domain'], 'fcm');
        if (isset($validated['fcm_storage_bucket'])) Setting::set('fcm_storage_bucket', $validated['fcm_storage_bucket'], 'fcm');
        if (isset($validated['fcm_messaging_sender_id'])) Setting::set('fcm_messaging_sender_id', $validated['fcm_messaging_sender_id'], 'fcm');
        if (isset($validated['fcm_app_id'])) Setting::set('fcm_app_id', $validated['fcm_app_id'], 'fcm');
        if (isset($validated['fcm_measurement_id'])) Setting::set('fcm_measurement_id', $validated['fcm_measurement_id'], 'fcm');
        if (isset($validated['fcm_vapid_key'])) Setting::set('fcm_vapid_key', $validated['fcm_vapid_key'], 'fcm');
        Setting::set('fcm_notify_low_stock', $request->boolean('fcm_notify_low_stock', true), 'fcm', 'boolean');
        Setting::set('fcm_notify_out_stock', $request->boolean('fcm_notify_out_stock', true), 'fcm', 'boolean');
        Setting::set('fcm_notify_transfers', $request->boolean('fcm_notify_transfers', true), 'fcm', 'boolean');
        Setting::set('fcm_notify_issues', $request->boolean('fcm_notify_issues', true), 'fcm', 'boolean');
        Setting::set('fcm_sound_enabled', $request->boolean('fcm_sound_enabled', true), 'fcm', 'boolean');

        // Refresh FcmService singleton with the updated credentials
        \App\Services\FcmService::getInstance()->refreshConfig();


        // -------------------------------------------------------------
        // LANDING PAGE SECTIONS ORDER & MASTER ON/OFF SWITCHES
        // -------------------------------------------------------------
        $allSectionKeys = array_keys(SettingViewModel::landingSections());

        if ($request->filled('landing_sections_order')) {
            $rawOrder = $request->input('landing_sections_order');
            if (is_string($rawOrder)) {
                $decoded = json_decode($rawOrder, true);
                $orderList = is_array($decoded) ? $decoded : explode(',', $rawOrder);
            } elseif (is_array($rawOrder)) {
                $orderList = $rawOrder;
            } else {
                $orderList = [];
            }

            $cleanOrder = [];
            foreach ($orderList as $k) {
                $k = trim((string)$k);
                if (in_array($k, $allSectionKeys) && !in_array($k, $cleanOrder)) {
                    $cleanOrder[] = $k;
                }
            }
            foreach ($allSectionKeys as $k) {
                if (!in_array($k, $cleanOrder)) {
                    $cleanOrder[] = $k;
                }
            }
            Setting::set('landing_sections_order', $cleanOrder, 'landing', 'json');
        }

        // Master switches for all 12 sections
        foreach ($allSectionKeys as $key) {
            if ($request->has('landing_sections_builder_submitted') || $request->has("landing_{$key}_enabled")) {
                Setting::set("landing_{$key}_enabled", $request->boolean("landing_{$key}_enabled"), 'landing', 'boolean');
            }
        }

        // Landing Page Configuration (Announcements, Hero, Stats, Content)
        Setting::set('landing_announcement_enabled', $request->boolean('landing_announcement_enabled'), 'landing', 'boolean');
        if (isset($validated['landing_announcement_badge_en'])) Setting::set('landing_announcement_badge_en', $validated['landing_announcement_badge_en'], 'landing');
        if (isset($validated['landing_announcement_badge_ar'])) Setting::set('landing_announcement_badge_ar', $validated['landing_announcement_badge_ar'], 'landing');
        if (isset($validated['landing_announcement_text_en'])) Setting::set('landing_announcement_text_en', $validated['landing_announcement_text_en'], 'landing');
        if (isset($validated['landing_announcement_text_ar'])) Setting::set('landing_announcement_text_ar', $validated['landing_announcement_text_ar'], 'landing');
        if (isset($validated['landing_announcement_link'])) Setting::set('landing_announcement_link', $validated['landing_announcement_link'], 'landing');

        if (isset($validated['landing_hero_badge_en'])) Setting::set('landing_hero_badge_en', $validated['landing_hero_badge_en'], 'landing');
        if (isset($validated['landing_hero_badge_ar'])) Setting::set('landing_hero_badge_ar', $validated['landing_hero_badge_ar'], 'landing');
        if (isset($validated['landing_hero_title_en'])) Setting::set('landing_hero_title_en', $validated['landing_hero_title_en'], 'landing');
        if (isset($validated['landing_hero_title_ar'])) Setting::set('landing_hero_title_ar', $validated['landing_hero_title_ar'], 'landing');
        if (isset($validated['landing_hero_subtitle_en'])) Setting::set('landing_hero_subtitle_en', $validated['landing_hero_subtitle_en'], 'landing');
        if (isset($validated['landing_hero_subtitle_ar'])) Setting::set('landing_hero_subtitle_ar', $validated['landing_hero_subtitle_ar'], 'landing');
        if (isset($validated['landing_hero_cta_primary_text_en'])) Setting::set('landing_hero_cta_primary_text_en', $validated['landing_hero_cta_primary_text_en'], 'landing');
        if (isset($validated['landing_hero_cta_primary_text_ar'])) Setting::set('landing_hero_cta_primary_text_ar', $validated['landing_hero_cta_primary_text_ar'], 'landing');
        if (isset($validated['landing_hero_cta_primary_link'])) Setting::set('landing_hero_cta_primary_link', $validated['landing_hero_cta_primary_link'], 'landing');
        if (isset($validated['landing_hero_cta_secondary_text_en'])) Setting::set('landing_hero_cta_secondary_text_en', $validated['landing_hero_cta_secondary_text_en'], 'landing');
        if (isset($validated['landing_hero_cta_secondary_text_ar'])) Setting::set('landing_hero_cta_secondary_text_ar', $validated['landing_hero_cta_secondary_text_ar'], 'landing');
        if (isset($validated['landing_hero_cta_secondary_link'])) Setting::set('landing_hero_cta_secondary_link', $validated['landing_hero_cta_secondary_link'], 'landing');

        Setting::set('landing_stats_enabled', $request->boolean('landing_stats_enabled'), 'landing', 'boolean');
        if (isset($validated['landing_stat_1_val'])) Setting::set('landing_stat_1_val', $validated['landing_stat_1_val'], 'landing');
        if (isset($validated['landing_stat_1_label_en'])) Setting::set('landing_stat_1_label_en', $validated['landing_stat_1_label_en'], 'landing');
        if (isset($validated['landing_stat_1_label_ar'])) Setting::set('landing_stat_1_label_ar', $validated['landing_stat_1_label_ar'], 'landing');
        if (isset($validated['landing_stat_2_val'])) Setting::set('landing_stat_2_val', $validated['landing_stat_2_val'], 'landing');
        if (isset($validated['landing_stat_2_label_en'])) Setting::set('landing_stat_2_label_en', $validated['landing_stat_2_label_en'], 'landing');
        if (isset($validated['landing_stat_2_label_ar'])) Setting::set('landing_stat_2_label_ar', $validated['landing_stat_2_label_ar'], 'landing');
        if (isset($validated['landing_stat_3_val'])) Setting::set('landing_stat_3_val', $validated['landing_stat_3_val'], 'landing');
        if (isset($validated['landing_stat_3_label_en'])) Setting::set('landing_stat_3_label_en', $validated['landing_stat_3_label_en'], 'landing');
        if (isset($validated['landing_stat_3_label_ar'])) Setting::set('landing_stat_3_label_ar', $validated['landing_stat_3_label_ar'], 'landing');
        if (isset($validated['landing_stat_4_val'])) Setting::set('landing_stat_4_val', $validated['landing_stat_4_val'], 'landing');
        if (isset($validated['landing_stat_4_label_en'])) Setting::set('landing_stat_4_label_en', $validated['landing_stat_4_label_en'], 'landing');
        if (isset($validated['landing_stat_4_label_ar'])) Setting::set('landing_stat_4_label_ar', $validated['landing_stat_4_label_ar'], 'landing');

        if (isset($validated['landing_philosophy_badge_en'])) Setting::set('landing_philosophy_badge_en', $validated['landing_philosophy_badge_en'], 'landing');
        if (isset($validated['landing_philosophy_badge_ar'])) Setting::set('landing_philosophy_badge_ar', $validated['landing_philosophy_badge_ar'], 'landing');
        if (isset($validated['landing_philosophy_title_en'])) Setting::set('landing_philosophy_title_en', $validated['landing_philosophy_title_en'], 'landing');
        if (isset($validated['landing_philosophy_title_ar'])) Setting::set('landing_philosophy_title_ar', $validated['landing_philosophy_title_ar'], 'landing');
        if (isset($validated['landing_philosophy_desc_en'])) Setting::set('landing_philosophy_desc_en', $validated['landing_philosophy_desc_en'], 'landing');
        if (isset($validated['landing_philosophy_desc_ar'])) Setting::set('landing_philosophy_desc_ar', $validated['landing_philosophy_desc_ar'], 'landing');

        if (isset($validated['landing_zones_badge_en'])) Setting::set('landing_zones_badge_en', $validated['landing_zones_badge_en'], 'landing');
        if (isset($validated['landing_zones_badge_ar'])) Setting::set('landing_zones_badge_ar', $validated['landing_zones_badge_ar'], 'landing');
        if (isset($validated['landing_zones_title_en'])) Setting::set('landing_zones_title_en', $validated['landing_zones_title_en'], 'landing');
        if (isset($validated['landing_zones_title_ar'])) Setting::set('landing_zones_title_ar', $validated['landing_zones_title_ar'], 'landing');
        if (isset($validated['landing_zones_desc_en'])) Setting::set('landing_zones_desc_en', $validated['landing_zones_desc_en'], 'landing');
        if (isset($validated['landing_zones_desc_ar'])) Setting::set('landing_zones_desc_ar', $validated['landing_zones_desc_ar'], 'landing');

        if (isset($validated['landing_products_badge_en'])) Setting::set('landing_products_badge_en', $validated['landing_products_badge_en'], 'landing');
        if (isset($validated['landing_products_badge_ar'])) Setting::set('landing_products_badge_ar', $validated['landing_products_badge_ar'], 'landing');
        if (isset($validated['landing_products_title_en'])) Setting::set('landing_products_title_en', $validated['landing_products_title_en'], 'landing');
        if (isset($validated['landing_products_title_ar'])) Setting::set('landing_products_title_ar', $validated['landing_products_title_ar'], 'landing');
        if (isset($validated['landing_products_subtitle_en'])) Setting::set('landing_products_subtitle_en', $validated['landing_products_subtitle_en'], 'landing');
        if (isset($validated['landing_products_subtitle_ar'])) Setting::set('landing_products_subtitle_ar', $validated['landing_products_subtitle_ar'], 'landing');
        if (isset($validated['landing_products_limit'])) Setting::set('landing_products_limit', (int)$validated['landing_products_limit'], 'landing', 'integer');
        if (isset($validated['landing_products_cta_text_en'])) Setting::set('landing_products_cta_text_en', $validated['landing_products_cta_text_en'], 'landing');
        if (isset($validated['landing_products_cta_text_ar'])) Setting::set('landing_products_cta_text_ar', $validated['landing_products_cta_text_ar'], 'landing');

        Setting::set('landing_quality_enabled', $request->boolean('landing_quality_enabled'), 'landing', 'boolean');
        if (isset($validated['landing_quality_badge_en'])) Setting::set('landing_quality_badge_en', $validated['landing_quality_badge_en'], 'landing');
        if (isset($validated['landing_quality_badge_ar'])) Setting::set('landing_quality_badge_ar', $validated['landing_quality_badge_ar'], 'landing');
        if (isset($validated['landing_quality_title_en'])) Setting::set('landing_quality_title_en', $validated['landing_quality_title_en'], 'landing');
        if (isset($validated['landing_quality_title_ar'])) Setting::set('landing_quality_title_ar', $validated['landing_quality_title_ar'], 'landing');
        if (isset($validated['landing_quality_desc_en'])) Setting::set('landing_quality_desc_en', $validated['landing_quality_desc_en'], 'landing');
        if (isset($validated['landing_quality_desc_ar'])) Setting::set('landing_quality_desc_ar', $validated['landing_quality_desc_ar'], 'landing');

        Setting::set('landing_testimonials_enabled', $request->boolean('landing_testimonials_enabled'), 'landing', 'boolean');
        if (isset($validated['landing_testimonials_badge_en'])) Setting::set('landing_testimonials_badge_en', $validated['landing_testimonials_badge_en'], 'landing');
        if (isset($validated['landing_testimonials_badge_ar'])) Setting::set('landing_testimonials_badge_ar', $validated['landing_testimonials_badge_ar'], 'landing');
        if (isset($validated['landing_testimonials_title_en'])) Setting::set('landing_testimonials_title_en', $validated['landing_testimonials_title_en'], 'landing');
        if (isset($validated['landing_testimonials_title_ar'])) Setting::set('landing_testimonials_title_ar', $validated['landing_testimonials_title_ar'], 'landing');
        if (isset($validated['landing_testimonials_subtitle_en'])) Setting::set('landing_testimonials_subtitle_en', $validated['landing_testimonials_subtitle_en'], 'landing');
        if (isset($validated['landing_testimonials_subtitle_ar'])) Setting::set('landing_testimonials_subtitle_ar', $validated['landing_testimonials_subtitle_ar'], 'landing');

        Setting::set('landing_faqs_enabled', $request->boolean('landing_faqs_enabled'), 'landing', 'boolean');
        if (isset($validated['landing_faqs_badge_en'])) Setting::set('landing_faqs_badge_en', $validated['landing_faqs_badge_en'], 'landing');
        if (isset($validated['landing_faqs_badge_ar'])) Setting::set('landing_faqs_badge_ar', $validated['landing_faqs_badge_ar'], 'landing');
        if (isset($validated['landing_faqs_title_en'])) Setting::set('landing_faqs_title_en', $validated['landing_faqs_title_en'], 'landing');
        if (isset($validated['landing_faqs_title_ar'])) Setting::set('landing_faqs_title_ar', $validated['landing_faqs_title_ar'], 'landing');
        if (isset($validated['landing_faqs_subtitle_en'])) Setting::set('landing_faqs_subtitle_en', $validated['landing_faqs_subtitle_en'], 'landing');
        if (isset($validated['landing_faqs_subtitle_ar'])) Setting::set('landing_faqs_subtitle_ar', $validated['landing_faqs_subtitle_ar'], 'landing');

        Setting::set('landing_newsletter_enabled', $request->boolean('landing_newsletter_enabled'), 'landing', 'boolean');
        if (isset($validated['landing_newsletter_badge_en'])) Setting::set('landing_newsletter_badge_en', $validated['landing_newsletter_badge_en'], 'landing');
        if (isset($validated['landing_newsletter_badge_ar'])) Setting::set('landing_newsletter_badge_ar', $validated['landing_newsletter_badge_ar'], 'landing');
        if (isset($validated['landing_newsletter_title_en'])) Setting::set('landing_newsletter_title_en', $validated['landing_newsletter_title_en'], 'landing');
        if (isset($validated['landing_newsletter_title_ar'])) Setting::set('landing_newsletter_title_ar', $validated['landing_newsletter_title_ar'], 'landing');
        if (isset($validated['landing_newsletter_desc_en'])) Setting::set('landing_newsletter_desc_en', $validated['landing_newsletter_desc_en'], 'landing');
        if (isset($validated['landing_newsletter_desc_ar'])) Setting::set('landing_newsletter_desc_ar', $validated['landing_newsletter_desc_ar'], 'landing');
        if (isset($validated['landing_newsletter_discount_badge'])) Setting::set('landing_newsletter_discount_badge', $validated['landing_newsletter_discount_badge'], 'landing');
        if (isset($validated['landing_newsletter_btn_en'])) Setting::set('landing_newsletter_btn_en', $validated['landing_newsletter_btn_en'], 'landing');
        if (isset($validated['landing_newsletter_btn_ar'])) Setting::set('landing_newsletter_btn_ar', $validated['landing_newsletter_btn_ar'], 'landing');

        if (isset($validated['landing_meta_title_en'])) Setting::set('landing_meta_title_en', $validated['landing_meta_title_en'], 'landing');
        if (isset($validated['landing_meta_title_ar'])) Setting::set('landing_meta_title_ar', $validated['landing_meta_title_ar'], 'landing');
        if (isset($validated['landing_meta_desc_en'])) Setting::set('landing_meta_desc_en', $validated['landing_meta_desc_en'], 'landing');
        if (isset($validated['landing_meta_desc_ar'])) Setting::set('landing_meta_desc_ar', $validated['landing_meta_desc_ar'], 'landing');
        if (isset($validated['landing_meta_keywords'])) Setting::set('landing_meta_keywords', $validated['landing_meta_keywords'], 'landing');

        // 6 Pillars Studio & Management Persistence
        if ($request->has('pillars_layout_format')) {
            Setting::set('pillars_layout_format', $request->input('pillars_layout_format', 'orbital_matrix'), 'pillars');
        }
        if ($request->has('pillars_accent_color')) {
            Setting::set('pillars_accent_color', $request->input('pillars_accent_color', 'green'), 'pillars');
        }
        if ($request->has('pillars_card_style')) {
            Setting::set('pillars_card_style', $request->input('pillars_card_style', 'adaptive'), 'pillars');
        }
        Setting::set('pillars_show_orbital', $request->boolean('pillars_show_orbital'), 'pillars', 'boolean');
        Setting::set('pillars_show_tags', $request->boolean('pillars_show_tags'), 'pillars', 'boolean');
        Setting::set('pillars_show_numbers', $request->boolean('pillars_show_numbers'), 'pillars', 'boolean');

        $pillarsDirectFields = [
            'pillars_eyebrow_en', 'pillars_eyebrow_ar',
            'pillars_heading_prefix_en', 'pillars_heading_prefix_ar',
            'pillars_heading_highlight_en', 'pillars_heading_highlight_ar',
            'pillars_description_en', 'pillars_description_ar',
            'pillars_center_title_en', 'pillars_center_title_ar',
            'pillars_center_subtitle_en', 'pillars_center_subtitle_ar',
        ];
        foreach ($pillarsDirectFields as $field) {
            if ($request->exists($field)) {
                Setting::set($field, $request->input($field), 'pillars');
            }
        }

        // 6 Pillars Items Persistence (1..6)
        for ($i = 1; $i <= 6; $i++) {
            $itemFields = [
                "pillars_item_{$i}_num",
                "pillars_item_{$i}_icon",
                "pillars_item_{$i}_menu_en",
                "pillars_item_{$i}_menu_ar",
                "pillars_item_{$i}_title_en",
                "pillars_item_{$i}_title_ar",
                "pillars_item_{$i}_tag_en",
                "pillars_item_{$i}_tag_ar",
                "pillars_item_{$i}_desc_en",
                "pillars_item_{$i}_desc_ar",
            ];
            foreach ($itemFields as $field) {
                if ($request->exists($field)) {
                    Setting::set($field, $request->input($field), 'pillars');
                }
            }
        }

        // Invoice Template Customizer Persistence (Sales Tax Invoice)
        if ($request->has('invoice_template_json')) {
            $decoded = json_decode($request->input('invoice_template_json'), true);
            if (is_array($decoded)) {
                \App\Services\InvoiceTemplateService::saveTemplate($decoded);
            }
        } elseif ($request->has('invoice_template') && is_array($request->input('invoice_template'))) {
            \App\Services\InvoiceTemplateService::saveTemplate($request->input('invoice_template'));
        }

        // Purchase Invoice Template Customizer Persistence
        if ($request->has('purchase_invoice_template_json')) {
            $decodedPurchase = json_decode($request->input('purchase_invoice_template_json'), true);
            if (is_array($decodedPurchase)) {
                \App\Services\InvoiceTemplateService::savePurchaseTemplate($decodedPurchase);
            }
        } elseif ($request->has('purchase_invoice_template') && is_array($request->input('purchase_invoice_template'))) {
            \App\Services\InvoiceTemplateService::savePurchaseTemplate($request->input('purchase_invoice_template'));
        }

        \Illuminate\Support\Facades\Cache::flush();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => app()->getLocale() === 'ar'
                    ? 'تم حفظ وتطبيق إعدادات النظام وقوالب الفواتير (المبيعات والمشتريات) بنجاح!'
                    : 'Settings and invoice template configurations saved successfully!',
                'invoiceTemplate' => \App\Services\InvoiceTemplateService::getTemplate(),
                'purchaseInvoiceTemplate' => \App\Services\InvoiceTemplateService::getPurchaseTemplate(),
            ]);
        }

        return redirect()->route('admin.settings.index')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم حفظ وتحديث إعدادات النظام ومحتوى وترتيب وتفعيل أقسام الصفحة الرئيسية وقوالب الفواتير بنجاح!'
                : 'Platform settings, landing page sections, and invoice templates updated successfully!');
    }

    /**
     * Reset invoice template back to system default.
     */
    public function resetInvoiceTemplate(Request $request)
    {
        \App\Services\InvoiceTemplateService::resetToDefault();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => app()->getLocale() === 'ar' ? 'تم استعادة قالب الفاتورة الافتراضي بنجاح.' : 'Invoice template reset to default successfully.',
                'template' => \App\Services\InvoiceTemplateService::getTemplate(),
            ]);
        }

        return redirect()->route('admin.settings.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم استعادة قالب الفاتورة الافتراضي بنجاح.' : 'Invoice template reset to default successfully.');
    }

    /**
     * Reset Purchase invoice template back to system default.
     */
    public function resetPurchaseInvoiceTemplate(Request $request)
    {
        \App\Services\InvoiceTemplateService::resetPurchaseToDefault();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => app()->getLocale() === 'ar' ? 'تم استعادة قالب فاتورة المشتريات الافتراضي بنجاح.' : 'Purchase invoice template reset to default successfully.',
                'template' => \App\Services\InvoiceTemplateService::getPurchaseTemplate(),
            ]);
        }

        return redirect()->route('admin.settings.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم استعادة قالب فاتورة المشتريات الافتراضي بنجاح.' : 'Purchase invoice template reset to default successfully.');
    }

    /**
     * Render live interactive preview of the sales invoice template.
     */
    public function previewInvoiceTemplate(Request $request): View
    {
        $previewOrder = \App\Services\InvoiceTemplateService::getPreviewOrder();
        $siteInfo = [
            'brand_name' => 'Blue Zone Pharmaceuticals',
            'tax_number' => '31004829100003',
            'commercial_record' => 'CR-1010884920',
            'phone' => '+966 800 123 4567',
            'email' => 'sales@bluezonepharma.com',
            'website' => 'www.bluezonepharma.com',
        ];

        return view('admin.invoices.print', [
            'order' => $previewOrder,
            'siteInfo' => $siteInfo,
        ]);
    }

    /**
     * Render live interactive preview of the purchase invoice template.
     */
    public function previewPurchaseInvoiceTemplate(Request $request): View
    {
        $previewInvoice = \App\Services\InvoiceTemplateService::getPreviewPurchaseInvoice();
        $siteInfo = [
            'brand_name' => 'Blue Zone Pharmaceuticals',
            'tax_number' => '100293847500003',
            'commercial_record' => 'CR-1010884920',
            'phone' => '+971 4 800 2583',
            'email' => 'procurement@bluezonepharma.com',
            'website' => 'www.bluezonepharma.com',
        ];

        return view('admin.finance.purchase-invoices.print', [
            'invoice' => $previewInvoice,
            'siteInfo' => $siteInfo,
        ]);
    }

    /**
     * A json/array-typed setting decodes to an array, but the settings form
     * renders every saved value into a text field and its string helpers
     * (trim(), etc.) throw on an array - that is the 500 this page kept hitting.
     * Arrays are handed to the view as their JSON text instead.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function scalarise(array $settings): array
    {
        return array_map(
            static fn ($value) => is_array($value)
                ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : $value,
            $settings
        );
    }

    /**
     * Settings is the one page that must always open: a broken template row or a
     * half-migrated schema should degrade to defaults and leave a log line, never a 500.
     *
     * @template T
     *
     * @param  callable():T  $resolver
     * @param  T  $fallback
     * @return T
     */
    private function safeResolve(string $label, callable $resolver, mixed $fallback): mixed
    {
        try {
            return $resolver();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Admin settings: could not load {$label}; falling back to defaults.", [
                'error' => $e->getMessage(),
            ]);

            return $fallback;
        }
    }
}

