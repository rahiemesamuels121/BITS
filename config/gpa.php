<?php

return [
    'application_year' => (int) env('GPA_APPLICATION_YEAR', 2027),
    'phone' => '+1 (876) 831-5800',
    'phone_url' => 'tel:+18768315800',
    'whatsapp_phone' => '+1 (658) 207-3530',
    'whatsapp_url' => 'https://wa.me/16582073530?text='.rawurlencode("Hi GPA! I'd like more information about your programmes and services."),
    'contact_email' => 'registrar@ourgpa.com',
    'footer_email' => 'registrar@ourgpa.com',
    'instagram_url' => 'https://www.instagram.com/gpa_caribbean/',
    'instagram_handle' => '@gpa_caribbean',
    'carousel_slides' => [
        [
            'image' => 'images/gpa-summer-work-and-travel.webp',
            'alt' => 'Three young travellers with luggage at an airport',
            'title' => 'International Youth Experience Scheme',
            'description' => 'Build experience abroad and discover a new culture.',
        ],
        [
            'image' => 'images/drone_training.webp',
            'alt' => 'Students learning drone flying and photography with an instructor',
            'title' => 'Drone & Photography Training',
            'description' => 'Turn a fresh perspective into practical creative skills.',
        ],
        [
            'image' => 'images/gpa-barbering-training.webp',
            'alt' => 'A trainee barber practising a haircut with guidance from an instructor',
            'title' => 'Barbering Training',
            'description' => 'Develop your craft and build confidence behind the chair.',
        ],
    ],
];
