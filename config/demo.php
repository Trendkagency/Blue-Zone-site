<?php

/*
 * Demo environment (skill trendk-demo). This file exists only on the `demo` branch.
 * Everything is off unless DEMO_MODE=true.
 */
return [

    'enabled' => (bool) env('DEMO_MODE', false),

    /*
     * Demo identity: the demo never shows the client's name, logo or colours.
     * Values are seeded into the app's own settings rows on every reset (see DemoSeeder)
     * and mirrored to storage/app/demo/brand.json, which survives a reset, so a brand
     * changed from the settings screen is still there afterwards.
     * `client_markers`: the client's identity that must never appear on a demo page.
     */
    'brand' => [
        // the demo's name is APP_NAME; DEMO_BRAND_NAME is only an override
        'name' => env('DEMO_BRAND_NAME'),
        'name_ar' => env('DEMO_BRAND_NAME_AR', 'نوفا فارما'),
        'tagline' => env('DEMO_BRAND_TAGLINE', 'Demo workspace'),
        'tagline_ar' => env('DEMO_BRAND_TAGLINE_AR', 'مساحة تجريبية'),
        'color' => env('DEMO_BRAND_COLOR', '#0F766E'),
        'color_dark' => env('DEMO_BRAND_COLOR_DARK', '#134E4A'),
        'favicon' => 'demo/favicon.svg',
        'logo' => 'demo/logo.png',
        'logo_height' => '2.5rem',
        'email' => env('DEMO_BRAND_EMAIL', 'info@demo.test'),
        'phone' => env('DEMO_BRAND_PHONE', '+20 100 274 9136'),
        'address_en' => env('DEMO_BRAND_ADDRESS', 'Demo House, 12 Corniche Road'),
        'address_ar' => env('DEMO_BRAND_ADDRESS_AR', 'بيت الديمو، ١٢ طريق الكورنيش'),
        // client's name in translated texts (prints, PDFs, emails …) → demo name
        'replace' => [
            'Blue Zone Bioceuticals' => 'Nova Pharma',
            'Blue Zone' => 'Nova Pharma',
            'Bluezone' => 'Nova Pharma',
            'BZ-OS' => 'Nova Pharma OS',
            'بلو زون' => 'نوفا فارما',
            'bluezone.com' => 'demo.test',
        ],
        'client_markers' => ['Blue Zone', 'Bluezone', 'BZ-OS', 'بلو زون', 'bluezone'],
    ],

    /*
     * Where the demo's head office is. A setting, not a literal in the seed, so the answer to
     * "which city?" is one value (or one settings row) and not a code change.
     */
    'head_office' => [
        'city_en' => env('DEMO_CITY_EN', 'Riyadh'),
        'city_ar' => env('DEMO_CITY_AR', 'الرياض'),
    ],

    /*
     * Reset: wipe the database and re-seed DemoSeeder every N days (0 = never automatically).
     * The scheduler checks once a day at `reset_time`; the date of the last reset is kept in a
     * file (storage/app/demo/last-reset.txt) because the database itself is wiped.
     */
    'reset_days' => (int) env('DEMO_RESET_DAYS', 3),
    'reset_time' => env('DEMO_RESET_TIME', '03:00'),

    // Folders relative to storage/ whose contents are deleted on reset.
    'wipe_directories' => ['app/public', 'app/private/livewire-tmp', 'media-library/temp'],

    // Folders relative to public/ whose contents are deleted on reset (product and CMS uploads).
    'wipe_public_directories' => ['uploads'],

    /*
     * Demo users: the password-free login shows one card per user, and SSO links are made for them.
     * Keyed by email (stable across resets, ids are not). `role` is the project's own role name.
     * Never put the support account here.
     */
    'users' => [
        'manager@demo.test' => [
            'name' => 'Demo Manager',
            'role' => 'Super Admin',
            'description' => 'Full access: settings, reports and every record.',
        ],
        'ops@demo.test' => [
            'name' => 'Demo Operations Lead',
            'role' => 'Manager',
            'description' => 'Products, orders, customers and inventory, without system settings.',
        ],
        'sales@demo.test' => [
            'name' => 'Demo Sales Rep',
            'role' => 'Sales Staff',
            'description' => 'Orders and customers only.',
        ],
        'inventory@demo.test' => [
            'name' => 'Demo Inventory Officer',
            'role' => 'Inventory Staff',
            'description' => 'Warehouses, stock levels and movements.',
        ],
    ],

    // Demo users get a random password nobody knows; the cards and the SSO links are the way in.

    /*
     * SSO links: signed URLs that log the visitor in as a demo user and redirect them.
     * They name the user by email, so they keep working after a reset.
     */
    'link_days' => (int) env('DEMO_LINK_DAYS', 30),
    'guard' => env('DEMO_GUARD', 'web'),
    'home' => env('DEMO_HOME', '/admin'),

    // Demo users cannot change their own email or password (the cards and links depend on them).
    'protect_users' => true,
];
