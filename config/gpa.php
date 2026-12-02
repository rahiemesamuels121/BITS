<?php

return [
    'api_url' => env('GPA_API_URL', 'https://api.ourgpa.com'),
    'application_year' => (int) env('GPA_APPLICATION_YEAR', 2026),
    'payment_endpoint' => env('GPA_PAYMENT_ENDPOINT', 'WorkAndTravel/applications/postApplication'),
    'payment_receipt_field' => env('GPA_PAYMENT_RECEIPT_FIELD', 'PaymentProof'),
    'program_registration_endpoint' => env('GPA_PROGRAM_REGISTRATION_ENDPOINT'),
    'phone' => '+1 (876) 831-5800',
    'phone_url' => 'tel:+18768315800',
    'contact_email' => 'gpacaricom@gmail.com',
    'footer_email' => 'gpacaribbean@gmail.com',
    'instagram_url' => 'https://www.instagram.com/gpa_caribbean/',
    'instagram_handle' => '@gpa_caribbean',
];
