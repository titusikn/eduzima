<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default trial plan
    |--------------------------------------------------------------------------
    */
    'default_plan_code' => env('SAAS_DEFAULT_PLAN', 'trial'),

    'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Database strategy per tenant
    | shared     — row-level isolation (school_id), default
    | dedicated  — separate connection (provisioned via TenantDatabaseManager)
    |--------------------------------------------------------------------------
    */
    'database_strategies' => ['shared', 'dedicated'],

    /*
    |--------------------------------------------------------------------------
    | Usage metrics tracked against plan limits
    |--------------------------------------------------------------------------
    */
    'usage_metrics' => [
        'students',
        'teachers',
        'users',
        'parents',
        'emails_per_month',
        'sms_per_month',
    ],

    /*
    |--------------------------------------------------------------------------
    | Platform billing (SaaS subscriptions — not parent school fees)
    |--------------------------------------------------------------------------
    */
    'currency' => env('SAAS_CURRENCY', 'USD'),

    'invoice_prefix' => env('SAAS_INVOICE_PREFIX', 'SS-'),

    /*
    |--------------------------------------------------------------------------
    | Billing reminders (school admin in-app + email)
    |--------------------------------------------------------------------------
    */
    'subscription_expiry_reminder_days' => (int) env('SAAS_EXPIRY_REMINDER_DAYS', 15),

    'billing_reminder_times' => [
        'morning' => env('SAAS_REMINDER_MORNING', '08:00'),
        'afternoon' => env('SAAS_REMINDER_AFTERNOON', '14:00'),
        'evening' => env('SAAS_REMINDER_EVENING', '20:00'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Inactive school re-engagement (email + SMS to registered school contact)
    |--------------------------------------------------------------------------
    */
    'reengagement_cooldown_days' => (int) env('SAAS_REENGAGEMENT_COOLDOWN_DAYS', 7),

    'reengagement_schedule' => env('SAAS_REENGAGEMENT_SCHEDULE', '10:00'),

];
