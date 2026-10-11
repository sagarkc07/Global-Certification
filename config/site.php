<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Company notification email
    |--------------------------------------------------------------------------
    |
    | Every form submission (ISO request, enquiry, contact message, order)
    | is emailed to this address. Can be overridden in the admin panel via
    | the "notification_email" setting.
    |
    */

    'notification_email' => env('SITE_NOTIFICATION_EMAIL') ?: env('MAIL_FROM_ADDRESS', 'info@example.com'),

    /*
    |--------------------------------------------------------------------------
    | Local time
    |--------------------------------------------------------------------------
    |
    | Dates are stored in UTC. The admin panel shows and accepts them in this
    | timezone, and visit statistics count days by it.
    |
    */

    'timezone' => 'Asia/Kathmandu',

    /*
    |--------------------------------------------------------------------------
    | Visit statistics
    |--------------------------------------------------------------------------
    |
    | Page views are counted without cookies and without storing IP addresses.
    | Rows older than this many days are deleted by the daily scheduler.
    |
    */

    'visits_retention_days' => 400,

    /*
    |--------------------------------------------------------------------------
    | Search engines and analytics
    |--------------------------------------------------------------------------
    |
    | google_analytics_id: the GA4 measurement ID ("G-XXXXXXXXXX").
    | *_site_verification: the "content" value of the verification meta tag
    | from Google Search Console and Bing Webmaster Tools.
    | Leave empty to switch a feature off.
    |
    */

    'analytics' => [
        'google_analytics_id' => env('GOOGLE_ANALYTICS_ID'),
        'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),
        'bing_site_verification' => env('BING_SITE_VERIFICATION'),
    ],

    /*
    | Other names people search for the company by, given to search engines.
    */

    'alternate_names' => ['GCNPL', 'GCNPL Pvt. Ltd.'],

    /*
    |--------------------------------------------------------------------------
    | Default site content
    |--------------------------------------------------------------------------
    |
    | Used whenever a value has not been saved in the `settings` table yet.
    |
    */

    'defaults' => [
        'company_name' => env('APP_NAME', 'Global Certification'),
        'tagline' => 'ISO Certification in Nepal',
        'meta_description' => 'ISO certification in Nepal: ISO 21001 for schools and colleges and ISO 9001 for every organisation, plus ISO 14001, 45001, 27001 and 22000, and software and websites from a Kathmandu team.',

        'hero_eyebrow' => 'Accredited ISO certification body',
        'hero_title' => 'Certify your business to international standards',
        'hero_subtitle' => 'From documentation to audit and certificate, we guide Nepali organisations through ISO certification with clarity, speed and integrity.',

        'stats' => [
            ['value' => 500, 'suffix' => '+', 'label' => 'Certified organisations'],
            ['value' => 12, 'suffix' => '+', 'label' => 'Years of experience'],
            ['value' => 25, 'suffix' => '', 'label' => 'Industries served'],
            ['value' => 98, 'suffix' => '%', 'label' => 'Client satisfaction'],
        ],

        'process_steps' => [
            ['title' => 'Enquiry & quote', 'text' => 'Tell us about your organisation and the standard you need. We send a clear, fixed quotation.'],
            ['title' => 'Gap analysis', 'text' => 'Our experts review your current processes against the standard and highlight what to improve.'],
            ['title' => 'Documentation', 'text' => 'We help you prepare policies, procedures and records using our ready ISO document kits.'],
            ['title' => 'Audit', 'text' => 'Independent auditors carry out the Stage 1 and Stage 2 certification audits on site.'],
            ['title' => 'Certification', 'text' => 'Receive your internationally recognised ISO certificate, valid for three years.'],
            ['title' => 'Surveillance', 'text' => 'Annual surveillance audits keep your certification active and your system improving.'],
        ],

        'sectors' => [
            ['label' => 'Schools', 'icon' => 'book-open'],
            ['label' => 'Colleges & universities', 'icon' => 'academic-cap'],
            ['label' => 'Hospitals & clinics', 'icon' => 'heart'],
            ['label' => 'IT companies', 'icon' => 'cpu-chip'],
            ['label' => 'Consultancies', 'icon' => 'briefcase'],
            ['label' => 'Banks & finance', 'icon' => 'banknotes'],
            ['label' => 'Manufacturing', 'icon' => 'cog'],
            ['label' => 'Hotels & restaurants', 'icon' => 'home-modern'],
            ['label' => 'Food & dairy', 'icon' => 'cake'],
            ['label' => 'Construction', 'icon' => 'building'],
            ['label' => 'NGOs & INGOs', 'icon' => 'globe-asia'],
            ['label' => 'Government offices', 'icon' => 'building-library'],
        ],

        'contact_address' => 'New Baneshwor, Kathmandu 44600, Nepal',
        'contact_city' => 'Kathmandu',
        'contact_region' => 'Bagmati Province',
        'contact_postcode' => '44600',
        'contact_phone' => '+977-1-4XXXXXX',
        'contact_mobile' => '+977-98XXXXXXXX',
        'whatsapp_number' => '',
        'whatsapp_message' => 'Hello, I would like to talk to an expert about ISO certification.',
        'contact_email' => 'info@example.com',
        'office_hours' => 'Sunday – Friday, 9:30 AM – 5:30 PM',
        'map_embed_url' => 'https://www.google.com/maps?q=New+Baneshwor,+Kathmandu&output=embed',

        'social_facebook' => '',
        'social_linkedin' => '',
        'social_instagram' => '',

        'cta_title' => 'Ready to get ISO certified?',
        'cta_text' => 'Request a free consultation. Our team will contact you with a tailored quotation within one working day.',
    ],

];
