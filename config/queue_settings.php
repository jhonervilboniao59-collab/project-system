<?php

return [
    'shop_name' => env('SHOP_NAME', 'Smart Queue Barbershop'),

    // PIN used to sign in to /admin
    'admin_pin' => env('ADMIN_PIN', '1234'),

    // Average minutes to serve one customer, and how many barbers/counters serve at once
    'avg_minutes' => (int) env('QUEUE_AVG_MINUTES', 20),
    'servers' => max(1, (int) env('QUEUE_SERVERS', 1)),

    // Send the "you're next" SMS + email when this many people (or fewer) are still ahead.
    // 0 = only when the customer is next in line. Use 1 or 2 to give them more time to come back.
    'notify_when_ahead' => (int) env('QUEUE_NOTIFY_WHEN_AHEAD', 0),

    'sms' => [
        // log = write messages to storage/logs/laravel.log (safe for testing)
        // semaphore = send real SMS through Semaphore (Philippines)
        'driver' => env('SMS_DRIVER', 'log'),
        'semaphore_key' => env('SEMAPHORE_API_KEY'),
        'semaphore_sender' => env('SEMAPHORE_SENDER'),
    ],
];
