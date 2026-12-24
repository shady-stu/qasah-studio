<?php

return [
    'business_timezone' => env('BUSINESS_TIMEZONE', 'Asia/Hebron'),
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    'media' => [
        'disk' => env('MEDIA_DISK', 'public'),
        'max_kb' => (int) env('MEDIA_MAX_KB', 5120),
        'max_dimension' => (int) env('MEDIA_MAX_DIMENSION', 4096),
        'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    'booking' => [
        'min_notice_minutes' => (int) env('BOOKING_MIN_NOTICE_MINUTES', 60),
        'max_advance_days' => (int) env('BOOKING_MAX_ADVANCE_DAYS', 30),
        'cancellation_hours' => (int) env('BOOKING_CANCELLATION_HOURS', 2),
        'slot_block_minutes' => 5,
        'reference_alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',
    ],

    'rate_limits' => [
        // Local E2E/SSR can raise this; production keeps the documented 120/min.
        'public_read' => (int) env('PUBLIC_READ_RATE_LIMIT', 120),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
        'api_key' => env('OPENROUTER_API_KEY') ?: env('AI_API_KEY', ''),
        'model' => env('AI_MODEL', ''),
        'timeout' => (int) env('AI_TIMEOUT_SECONDS', 25),
        'hourly_limit' => (int) env('AI_RATE_LIMIT_PER_HOUR', 20),
        'daily_limit' => (int) env('AI_DAILY_LIMIT_PER_USER', 60),
        'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 2000),
        'openai_base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'openrouter_base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'gemini_base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'gemini_default_model' => 'gemini-2.5-flash',
        'openai_default_model' => 'gpt-4o-mini',
        'openrouter_default_model' => 'openai/gpt-4o-mini',
    ],

    'demo' => [
        'admin_email' => env('DEMO_ADMIN_EMAIL', 'admin@qasahstudio.ps'),
        'admin_password' => env('DEMO_ADMIN_PASSWORD', ''),
        'editor_email' => env('DEMO_EDITOR_EMAIL', 'editor@qasahstudio.ps'),
        'editor_password' => env('DEMO_EDITOR_PASSWORD', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Site settings schema (allowlist)
    |--------------------------------------------------------------------------
    | type: string | text | markdown | boolean | integer | color | url | path | email | phone | media
    | 'public_key' maps a media-id key to its public object name (e.g. logo_media_id -> logo).
    */
    'settings' => [
        'groups' => [
            'brand' => [
                'name_ar' => ['type' => 'string', 'default' => 'قصّة ستوديو', 'rules' => ['required', 'string', 'max:100'], 'public' => true],
                'name_en' => ['type' => 'string', 'default' => 'Qasah Studio', 'rules' => ['required', 'string', 'max:100'], 'public' => true],
                'tagline_ar' => ['type' => 'string', 'default' => 'قصّتك تبدأ من هنا.', 'rules' => ['required', 'string', 'max:160'], 'public' => true],
                'tagline_en' => ['type' => 'string', 'default' => 'Your story starts here.', 'rules' => ['required', 'string', 'max:160'], 'public' => true],
                'logo_media_id' => ['type' => 'media', 'default' => null, 'rules' => ['nullable', 'integer'], 'public' => true, 'public_key' => 'logo'],
                'primary_color' => ['type' => 'color', 'default' => '#123326', 'rules' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'public' => true],
                'accent_color' => ['type' => 'color', 'default' => '#C83824', 'rules' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'public' => true],
                'contact_email' => ['type' => 'email', 'default' => 'hello@qasahstudio.ps', 'rules' => ['required', 'email', 'max:190'], 'public' => false],
            ],
            'home_hero' => [
                'is_active' => ['type' => 'boolean', 'default' => true, 'rules' => ['boolean'], 'public' => true],
                'eyebrow_ar' => ['type' => 'string', 'default' => 'رام الله · نابلس', 'rules' => ['nullable', 'string', 'max:120'], 'public' => true],
                'eyebrow_en' => ['type' => 'string', 'default' => 'RAMALLAH · NABLUS', 'rules' => ['nullable', 'string', 'max:120'], 'public' => true],
                'title_ar' => ['type' => 'string', 'default' => 'قصّتك تبدأ من هنا.', 'rules' => ['required', 'string', 'max:160'], 'public' => true],
                'title_en' => ['type' => 'string', 'default' => 'Your story starts here.', 'rules' => ['nullable', 'string', 'max:160'], 'public' => true],
                'subtitle_ar' => ['type' => 'text', 'default' => 'حلاقة عصرية، لحية مرتّبة، ومواعيد بلا انتظار. اختر فرعك ووقتك، والباقي علينا.', 'rules' => ['nullable', 'string', 'max:600'], 'public' => true],
                'subtitle_en' => ['type' => 'text', 'default' => 'Modern cuts, sharp beards, and appointments without the wait. Pick your branch and time — we handle the rest.', 'rules' => ['nullable', 'string', 'max:600'], 'public' => true],
                'primary_cta_label_ar' => ['type' => 'string', 'default' => 'احجز قصّتك', 'rules' => ['required', 'string', 'max:60'], 'public' => true],
                'primary_cta_label_en' => ['type' => 'string', 'default' => 'Book Your Cut', 'rules' => ['nullable', 'string', 'max:60'], 'public' => true],
                'primary_cta_url' => ['type' => 'path', 'default' => '/book', 'rules' => ['required', 'string', 'max:500'], 'public' => true],
                'secondary_cta_label_ar' => ['type' => 'string', 'default' => 'تصفّح الخدمات', 'rules' => ['nullable', 'string', 'max:60'], 'public' => true],
                'secondary_cta_label_en' => ['type' => 'string', 'default' => 'Explore services', 'rules' => ['nullable', 'string', 'max:60'], 'public' => true],
                'secondary_cta_url' => ['type' => 'path', 'default' => '/services', 'rules' => ['nullable', 'string', 'max:500'], 'public' => true],
                'media_id' => ['type' => 'media', 'default' => null, 'rules' => ['nullable', 'integer'], 'public' => true, 'public_key' => 'media'],
            ],
            'contact' => [
                'phone' => ['type' => 'phone', 'default' => '+970590000001', 'rules' => ['required', 'string', 'max:20'], 'public' => true],
                'whatsapp' => ['type' => 'phone', 'default' => '+970590000001', 'rules' => ['nullable', 'string', 'max:20'], 'public' => true],
                'email' => ['type' => 'email', 'default' => 'hello@qasahstudio.ps', 'rules' => ['required', 'email', 'max:190'], 'public' => true],
                'instagram_url' => ['type' => 'url', 'default' => null, 'rules' => ['nullable', 'url:https', 'max:255'], 'public' => true],
                'facebook_url' => ['type' => 'url', 'default' => null, 'rules' => ['nullable', 'url:https', 'max:255'], 'public' => true],
                'tiktok_url' => ['type' => 'url', 'default' => null, 'rules' => ['nullable', 'url:https', 'max:255'], 'public' => true],
            ],
            'booking' => [
                'min_notice_minutes' => ['type' => 'integer', 'default' => 60, 'rules' => ['required', 'integer', 'min:0', 'max:1440'], 'public' => true],
                'max_advance_days' => ['type' => 'integer', 'default' => 30, 'rules' => ['required', 'integer', 'min:1', 'max:180'], 'public' => true],
                'cancellation_hours' => ['type' => 'integer', 'default' => 2, 'rules' => ['required', 'integer', 'min:0', 'max:72'], 'public' => true],
                'policy_ar' => ['type' => 'markdown', 'default' => "## سياسة الحجز والإلغاء\n\n- يبدأ الحجز بحالة «قيد الانتظار» ويحتفظ بموعدك حتى يؤكده الفريق هاتفياً أو عبر واتساب.\n- يُسمح بالإلغاء المجاني حتى ساعتين قبل الموعد.\n- للتعديل أو الإلغاء تواصل مع الفرع خلال ساعات العمل.\n- الدفع نقداً في الفرع، والأسعار بالشيكل الإسرائيلي (₪).", 'rules' => ['nullable', 'string', 'max:5000'], 'public' => false],
                'policy_en' => ['type' => 'markdown', 'default' => "## Booking & Cancellation Policy\n\n- A booking starts as Pending and holds your slot until the team confirms it by phone or WhatsApp.\n- Free cancellation is available up to 2 hours before your appointment.\n- Contact the branch during opening hours to reschedule or cancel.\n- Payment is cash at the branch; all prices are in Israeli New Shekels (₪).", 'rules' => ['nullable', 'string', 'max:5000'], 'public' => false],
            ],
            'seo' => [
                'default_title_ar' => ['type' => 'string', 'default' => 'قصّة ستوديو — حلاقة ومواعيد في رام الله ونابلس', 'rules' => ['required', 'string', 'max:255'], 'public' => true],
                'default_title_en' => ['type' => 'string', 'default' => 'Qasah Studio — Barbershop & Booking in Ramallah and Nablus', 'rules' => ['nullable', 'string', 'max:255'], 'public' => true],
                'default_description_ar' => ['type' => 'text', 'default' => 'قصّة ستوديو: صالون حلاقة عصري في رام الله ونابلس. خدمات قصّ الشعر واللحية والباقات، مع حجز موعد إلكتروني سهل وسريع.', 'rules' => ['required', 'string', 'max:320'], 'public' => true],
                'default_description_en' => ['type' => 'text', 'default' => 'Qasah Studio: a modern barbershop in Ramallah and Nablus offering haircuts, beard grooming, and packages with easy online booking.', 'rules' => ['nullable', 'string', 'max:320'], 'public' => true],
                'og_media_id' => ['type' => 'media', 'default' => null, 'rules' => ['nullable', 'integer'], 'public' => true, 'public_key' => 'og_media'],
            ],
            'footer' => [
                'about_ar' => ['type' => 'text', 'default' => 'قصّة ستوديو هو صالون حلاقة عصري في رام الله ونابلس، نجمع بين الحرفية الكلاسيكية واللمسة العصرية لنمنحك إطلالة تليق بقصّتك.', 'rules' => ['nullable', 'string', 'max:600'], 'public' => true],
                'about_en' => ['type' => 'text', 'default' => 'Qasah Studio is a modern barbershop in Ramallah and Nablus, blending classic craft with a contemporary edge so your look tells your story.', 'rules' => ['nullable', 'string', 'max:600'], 'public' => true],
                'copyright_ar' => ['type' => 'string', 'default' => '© قصّة ستوديو. جميع الحقوق محفوظة.', 'rules' => ['nullable', 'string', 'max:200'], 'public' => true],
                'copyright_en' => ['type' => 'string', 'default' => '© Qasah Studio. All rights reserved.', 'rules' => ['nullable', 'string', 'max:200'], 'public' => true],
            ],
        ],
    ],
];
