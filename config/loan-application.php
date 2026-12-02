<?php

$field = static fn (string $key, string $label, string $type = 'text'): array => [
    'field_key' => $key, 'label' => $label, 'type' => $type, 'placeholder' => null, 'help_text' => null, 'required' => $type !== 'heading',
];

return [
    $field('general', 'General information', 'heading'),
    $field('first_name', 'First name'),
    $field('last_name', 'Last name'),
    $field('email', 'Email address', 'email'),
    $field('phone', 'Phone number', 'phone'),
    $field('school', 'School information', 'heading'),
    $field('school_name', 'Name of school or institution'),
    $field('programme', 'Programme or course of study'),
    $field('year_of_study', 'Year or level of study'),
    $field('references', 'Two references', 'heading'),
    $field('reference_1_name', 'Reference 1 full name'),
    $field('reference_1_relationship', 'Reference 1 relationship to you'),
    $field('reference_1_phone', 'Reference 1 phone number', 'phone'),
    $field('reference_2_name', 'Reference 2 full name'),
    $field('reference_2_relationship', 'Reference 2 relationship to you'),
    $field('reference_2_phone', 'Reference 2 phone number', 'phone'),
    $field('guarantor', 'Guarantor', 'heading'),
    $field('guarantor_name', 'Guarantor full name'),
    $field('guarantor_relationship', 'Guarantor relationship to you'),
    $field('guarantor_phone', 'Guarantor phone number', 'phone'),
    $field('loan', 'Loan type', 'heading'),
    $field('loan_type', 'What type of loan are you applying for?'),
];
