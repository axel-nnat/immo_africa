<?php

return [
    'seeker_fee_basis_points' => (int) env('BOOKINGS_SEEKER_FEE_BASIS_POINTS', 300),
    'owner_fee_basis_points' => (int) env('BOOKINGS_OWNER_FEE_BASIS_POINTS', 700),
    'response_hours' => (int) env('BOOKINGS_RESPONSE_HOURS', 24),
    'minimum_advance_days' => (int) env('BOOKINGS_MINIMUM_ADVANCE_DAYS', 2),
    'maximum_stay_days' => (int) env('BOOKINGS_MAXIMUM_STAY_DAYS', 30),
    'completion_local_time' => env('BOOKINGS_COMPLETION_LOCAL_TIME', '12:00'),
    'review_deadline_days' => 7,
    'timezone' => env('BOOKINGS_TIMEZONE', 'Africa/Douala'),
    'preauthorization_timeout_minutes' => (int) env('BOOKINGS_PREAUTHORIZATION_TIMEOUT_MINUTES', 15),
    'simulated_authorization_result' => env('BOOKINGS_SIMULATED_AUTHORIZATION_RESULT', 'confirmed'),
    'simulated_capture_succeeds' => (bool) env('BOOKINGS_SIMULATED_CAPTURE_SUCCEEDS', true),
    'simulated_void_succeeds' => (bool) env('BOOKINGS_SIMULATED_VOID_SUCCEEDS', true),
    'qr_key' => env('BOOKING_QR_KEY'),
];
