<?php

return [

    'name' => env('CBT_PORTAL_NAME', 'CBT Learning Portal'),

    'url_prefix' => env('CBT_PORTAL_URL_PREFIX', 'learn'),

    'database_connection' => env('CBT_PORTAL_DB_CONNECTION', 'cbt_portal'),

    'currency' => env('PORTAL_CURRENCY', 'NGN'),

    'currency_symbol' => env('PORTAL_CURRENCY_SYMBOL', '₦'),

    /*
    |--------------------------------------------------------------------------
    | Plan defaults
    |--------------------------------------------------------------------------
    | Paid category plans grant this many CBT exam attempts per purchase.
    */
    'default_plan_attempts' => (int) env('PORTAL_DEFAULT_PLAN_ATTEMPTS', 5),

    /*
    |--------------------------------------------------------------------------
    | Past questions subscription
    |--------------------------------------------------------------------------
    | Past question plans grant unlimited study access for this many days.
    */
    'default_past_question_duration_days' => (int) env('PORTAL_PAST_QUESTION_DURATION_DAYS', 365),

    /*
    |--------------------------------------------------------------------------
    | Mock exam → past questions bundle
    |--------------------------------------------------------------------------
    | Each mock category purchase also grants matching past-question study
    | access for default_past_question_duration_days (365 by default).
    */
    'mock_category_past_map' => [
        'jamb-mock' => 'jamb_past',
        'post-utme-mock' => 'post_utme_past',
        'scholarship-mock' => 'scholarship_past',
        'neco-mock' => 'neco_past',
        'waec-mock' => 'waec_past',
    ],

    'past_question_products' => [
        'jamb_past' => ['label' => 'JAMB Past Questions', 'fee' => 3500, 'sort' => 10],
        'post_utme_past' => ['label' => 'Post-UTME Past Questions', 'fee' => 3000, 'sort' => 11],
        'scholarship_past' => ['label' => 'Scholarship Past Questions', 'fee' => 2500, 'sort' => 12],
        'neco_past' => ['label' => 'NECO Past Questions', 'fee' => 2800, 'sort' => 13],
        'waec_past' => ['label' => 'WAEC Past Questions', 'fee' => 2800, 'sort' => 14],
    ],

    'modules' => [
        'mock_exam' => [
            'label' => 'CBT Mock Examination',
            'description' => 'Timed computer-based mock tests with instant scoring and analytics.',
        ],
        'jamb_past' => [
            'label' => 'JAMB Past Questions',
            'description' => 'Practice with verified JAMB past questions and detailed solutions.',
        ],
        'post_utme_past' => [
            'label' => 'Post-UTME Past Questions',
            'description' => 'University-specific Post-UTME preparation packs.',
        ],
        'scholarship_past' => [
            'label' => 'Scholarship Past Questions',
            'description' => 'Prepare for scholarship aptitude tests with verified past questions.',
        ],
        'neco_past' => [
            'label' => 'NECO Past Questions',
            'description' => 'Study NECO past questions with full solutions — unlimited review during your subscription.',
        ],
        'waec_past' => [
            'label' => 'WAEC Past Questions',
            'description' => 'Study WAEC past questions with full solutions — unlimited review during your subscription.',
        ],
        'community' => [
            'label' => 'Student Community',
            'description' => 'Discuss topics, share tips, and learn together.',
        ],
        'study_groups' => [
            'label' => 'Study Groups',
            'description' => 'Join or create focused study groups with peers.',
        ],
    ],

    'payment' => [
        'demo_checkout_enabled' => env('PORTAL_DEMO_CHECKOUT', env('APP_ENV') !== 'production'),
        'paystack_enabled' => env('PORTAL_PAYSTACK_ENABLED', env('PAYSTACK_ENABLED', false)),
        'paystack_public_key' => env('PORTAL_PAYSTACK_PUBLIC_KEY', env('PAYSTACK_PUBLIC_KEY')),
        'paystack_secret_key' => env('PORTAL_PAYSTACK_SECRET_KEY', env('PAYSTACK_SECRET_KEY')),
        'flutterwave_enabled' => env('PORTAL_FLUTTERWAVE_ENABLED', env('FLUTTERWAVE_ENABLED', false)),
        'flutterwave_public_key' => env('PORTAL_FLUTTERWAVE_PUBLIC_KEY', env('FLUTTERWAVE_PUBLIC_KEY')),
        'flutterwave_secret_key' => env('PORTAL_FLUTTERWAVE_SECRET_KEY', env('FLUTTERWAVE_SECRET_KEY')),
    ],

    'jamb' => [
        'first_year' => (int) env('PORTAL_JAMB_FIRST_YEAR', 2015),
        'timed_duration_minutes' => (int) env('PORTAL_JAMB_TIMED_MINUTES', 120),
    ],

    'post_utme' => [
        'timed_duration_minutes' => (int) env('PORTAL_POST_UTME_TIMED_MINUTES', 60),
    ],

    'study_groups' => [
        'max_file_size_kb' => (int) env('PORTAL_GROUP_MAX_FILE_KB', 20480),
        'invite_expiry_days' => (int) env('PORTAL_GROUP_INVITE_DAYS', 7),
        'default_max_members' => (int) env('PORTAL_GROUP_MAX_MEMBERS', 50),
        'chat_max_messages' => (int) env('PORTAL_GROUP_CHAT_MAX_MESSAGES', 5000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */
    'seed' => [
        'subjects' => (int) env('PORTAL_SEED_SUBJECTS', 25),
        'exams' => (int) env('PORTAL_SEED_EXAMS', 120),
        'questions' => (int) env('PORTAL_SEED_QUESTIONS', 10000),
        'students' => (int) env('PORTAL_SEED_STUDENTS', 500),
        'groups' => (int) env('PORTAL_SEED_GROUPS', 55),
        'community_posts' => (int) env('PORTAL_SEED_COMMUNITY_POSTS', 1000),
    ],

    'security' => [
        'csrf' => 'Portal web routes use Laravel CSRF tokens (web middleware). API uses Sanctum Bearer tokens.',
        'rate_limits' => [
            'portal-auth' => '10/min per IP (login)',
            'portal-register' => '5/min per IP',
            'portal-api' => '120/min per user or IP',
            'portal-community' => '30/min per user (posts, comments, likes)',
        ],
    ],

];
