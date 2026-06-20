<?php

return [
    'qr_base_url' => env('ATTENDANCE_QR_BASE_URL', null),

    'biometric' => [
        'enabled' => env('ATTENDANCE_BIOMETRIC_ENABLED', false),
        'api_header' => 'X-Attendance-Device-Secret',
    ],

    'defaults' => [
        'alert_on_absent' => true,
        'alert_on_late' => true,
        'alert_on_excused' => false,
        'qr_session_hours' => 8,
    ],
];
