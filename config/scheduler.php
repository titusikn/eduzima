<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platform scheduled jobs registry
    |--------------------------------------------------------------------------
    | Definitions are synced to the database for toggles and activity tracking.
    | Times for billing/re-engagement jobs read from config/saas.php.
    */

    'jobs' => [
        'billing_reminders_morning' => [
            'name' => 'Billing reminders (morning)',
            'description' => 'In-app and email reminders for unpaid invoices and subscriptions expiring within 15 days.',
            'category' => 'billing',
            'command' => 'subscription:send-reminders morning',
            'schedule_type' => 'daily_at',
            'schedule_time' => null, // resolved from saas.billing_reminder_times.morning
            'schedule_config_key' => 'saas.billing_reminder_times.morning',
            'default_time' => '08:00',
        ],
        'billing_reminders_afternoon' => [
            'name' => 'Billing reminders (afternoon)',
            'description' => 'Second daily pass for subscription billing reminders to school admins.',
            'category' => 'billing',
            'command' => 'subscription:send-reminders afternoon',
            'schedule_type' => 'daily_at',
            'schedule_config_key' => 'saas.billing_reminder_times.afternoon',
            'default_time' => '14:00',
        ],
        'billing_reminders_evening' => [
            'name' => 'Billing reminders (evening)',
            'description' => 'Third daily pass for subscription billing reminders to school admins.',
            'category' => 'billing',
            'command' => 'subscription:send-reminders evening',
            'schedule_type' => 'daily_at',
            'schedule_config_key' => 'saas.billing_reminder_times.evening',
            'default_time' => '20:00',
        ],
        'school_reengagement' => [
            'name' => 'Inactive school re-engagement',
            'description' => 'Email and SMS outreach to inactive, suspended, or expired-trial schools encouraging them to return.',
            'category' => 'engagement',
            'command' => 'schools:send-reengagement',
            'schedule_type' => 'daily_at',
            'schedule_config_key' => 'saas.reengagement_schedule',
            'default_time' => '10:00',
        ],
    ],

    'categories' => [
        'billing' => 'Billing & subscriptions',
        'engagement' => 'School engagement',
        'maintenance' => 'Maintenance',
    ],

    'message_profiles' => [
        'billing_reminders' => [
            'label' => 'Billing reminder notifications',
            'job_keys' => ['billing_reminders_morning', 'billing_reminders_afternoon', 'billing_reminders_evening'],
            'defaults' => [
                'unpaid_title_single' => 'Unpaid subscription invoice',
                'unpaid_message_single' => 'Invoice {invoice_number} for {school_name} is unpaid ({currency} {amount}). Please complete payment to avoid service interruption.',
                'unpaid_title_multiple' => '{count} unpaid subscription invoices',
                'unpaid_message_multiple' => 'You have {count} unpaid platform invoices totaling {currency} {total}. Please review billing and pay promptly.',
                'expiring_title' => 'Subscription expiring soon',
                'expiring_message' => '{school_name}\'s {plan_name} subscription expires in {days_remaining} day(s) ({expiry_date}). Renew now to keep full access.',
            ],
            'fields' => [
                ['key' => 'unpaid_title_single', 'label' => 'In-app/email title (single unpaid invoice)', 'type' => 'text', 'placeholder' => 'Unpaid subscription invoice', 'hint' => 'Placeholders: {school_name}, {invoice_number}'],
                ['key' => 'unpaid_message_single', 'label' => 'Message (single unpaid invoice)', 'type' => 'textarea', 'placeholder' => '', 'hint' => 'Placeholders: {school_name}, {invoice_number}, {currency}, {amount}'],
                ['key' => 'unpaid_title_multiple', 'label' => 'Title (multiple unpaid invoices)', 'type' => 'text', 'placeholder' => '', 'hint' => 'Placeholders: {count}'],
                ['key' => 'unpaid_message_multiple', 'label' => 'Message (multiple unpaid invoices)', 'type' => 'textarea', 'placeholder' => '', 'hint' => 'Placeholders: {school_name}, {count}, {currency}, {total}'],
                ['key' => 'expiring_title', 'label' => 'Title (subscription expiring)', 'type' => 'text', 'placeholder' => '', 'hint' => 'Placeholders: {school_name}'],
                ['key' => 'expiring_message', 'label' => 'Message (subscription expiring)', 'type' => 'textarea', 'placeholder' => '', 'hint' => 'Placeholders: {school_name}, {plan_name}, {days_remaining}, {expiry_date}'],
            ],
        ],
        'school_reengagement' => [
            'label' => 'Inactive school re-engagement (email & SMS)',
            'job_keys' => ['school_reengagement'],
            'defaults' => [
                'email_subject' => 'We\'d love to have {school_name} back on {app_name}',
                'email_intro_suspended' => 'Your {app_name} account for {school_name} is currently suspended. We would love to help you restore access and continue running your school with confidence.',
                'email_intro_inactive' => 'We noticed that {school_name} is not currently active on {app_name}. We would be delighted to welcome you back.',
                'email_intro_trial' => 'Your trial period for {school_name} on {app_name} has ended. Upgrade today and keep enjoying a modern school management experience.',
                'email_intro_default' => 'We would love to welcome {school_name} back to {app_name}.',
                'email_body_paragraph_2' => 'With our platform you can manage admissions, students, staff, finance, attendance, results, communications, and more — all in one secure, professional system designed to save time and reduce manual work.',
                'email_body_paragraph_3' => 'Come back today and let {app_name} help you manage everything automatically while you focus on delivering excellent education.',
                'email_body_paragraph_4' => 'Our team is ready to assist you with reactivation, subscription renewal, or a quick walkthrough of the features you need most.',
                'email_action_label' => 'Sign in to your school portal',
                'sms_body' => '{app_name}: Hi {school_name}, we\'d love to welcome you back! Manage admissions, students, finance & more automatically. Sign in: {login_url}',
            ],
            'fields' => [
                ['key' => 'email_subject', 'label' => 'Email subject', 'type' => 'text', 'placeholder' => '', 'hint' => 'Placeholders: {school_name}, {app_name}'],
                ['key' => 'email_intro_suspended', 'label' => 'Opening line (suspended schools)', 'type' => 'textarea', 'placeholder' => '', 'hint' => 'Placeholders: {school_name}, {app_name}'],
                ['key' => 'email_intro_inactive', 'label' => 'Opening line (inactive schools)', 'type' => 'textarea', 'placeholder' => '', 'hint' => ''],
                ['key' => 'email_intro_trial', 'label' => 'Opening line (expired trial)', 'type' => 'textarea', 'placeholder' => '', 'hint' => ''],
                ['key' => 'email_body_paragraph_2', 'label' => 'Email body paragraph 2', 'type' => 'textarea', 'placeholder' => '', 'hint' => ''],
                ['key' => 'email_body_paragraph_3', 'label' => 'Email body paragraph 3', 'type' => 'textarea', 'placeholder' => '', 'hint' => 'Placeholders: {app_name}'],
                ['key' => 'email_body_paragraph_4', 'label' => 'Email body paragraph 4', 'type' => 'textarea', 'placeholder' => '', 'hint' => ''],
                ['key' => 'email_action_label', 'label' => 'Email button label', 'type' => 'text', 'placeholder' => '', 'hint' => ''],
                ['key' => 'sms_body', 'label' => 'SMS message (max ~480 chars)', 'type' => 'textarea', 'placeholder' => '', 'hint' => 'Placeholders: {school_name}, {app_name}, {login_url}'],
            ],
        ],
    ],

];
