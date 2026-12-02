<?php

return [
    'steps' => [
        'Personal', 'University', 'Emergency contacts', 'Programme', 'Acknowledgements', 'Payment & Receipt', 'Review',
    ],
    'personal' => [
        'FirstName' => ['First name', 'text', 'given-name'],
        'MiddleName' => ['Middle name', 'text', 'additional-name'],
        'LastName' => ['Last name', 'text', 'family-name'],
        'DateOfBirth' => ['Date of birth', 'date', 'bday'],
        'ParishOfBirth' => ['Parish of birth'],
        'HomeAddress' => ['Home address', 'textarea', 'street-address'],
        'Email' => ['Email', 'email', 'email'],
        'CellPhone' => ['Phone (cell)', 'tel', 'tel'],
        'HomePhone' => ['Phone (home)', 'tel'],
        'Gender' => ['Gender', 'radio', ['F' => 'Female', 'M' => 'Male']],
        'Instagram' => ['Instagram'],
        'Facebook' => ['Facebook'],
        'TikTok' => ['TikTok'],
        'OtherSocialMedia' => ['Other social media'],
    ],
    'university' => [
        'University' => ['University/College'],
        'SchoolAddress' => ['School address', 'textarea'],
        'ProgrammeOfStudy' => ['Programme of study'],
        'AcademicYear' => ['Current academic year', 'select', [1 => '1', 2 => '2', 3 => '3', 4 => '4'], 'Select year'],
        'DepartureDate' => ['When can you leave for the USA?', 'date'],
        'ReturnDate' => ['Return date', 'date'],
    ],
    'emergency' => [
        'Name' => ['Name'],
        'Relation' => ['Relation'],
        'Address' => ['Address', 'textarea'],
        'Phone' => ['Phone (cell)', 'tel'],
        'Email' => ['Email address', 'email'],
    ],
    'programme' => [
        'PreviousJ1' => ['Have you been on a J1 program before?', 'radio', [1 => 'Yes', 0 => 'No']],
        'PreviousJ1Details' => ['Please indicate'],
        'PreviousJ1Count' => ['If so, how many times?', 'number'],
        'OverseasSponsors' => ['Overseas sponsor(s)'],
        'LocalAgency' => ['Local agency'],
        'PassportNumber' => ['Passport number', 'text', 'off'],
        'Ssn' => ['SSN', 'text', 'off'],
        'VisaRefused' => ['Have you ever been refused a visa?', 'select', [1 => 'Yes', 0 => 'No'], 'Select an answer'],
        'VisaRefusedCategory' => ['If yes, which visa category?'],
        'ParticipationSummary' => ['Why do you want to participate in the program?', 'textarea'],
    ],
    'office' => [
        'ReceivedBy' => ['Application received by'],
        'ReceivedDate' => ['Date', 'date'],
    ],
    'acknowledgements' => [
        'I understand that the Exchange Visitor program is a cultural exchange program for university and college students that allows me to experience other cultures, lifestyles, and work. I also understand that the work is incidental to my holiday and provides me with funds to sustain me whilst on the program.',
        'I can work legally in the USA for up to 4 months. I must be 18 years or older and a full-time university student.',
        'I acknowledge and understand that if my documents are not submitted by the specified date and are incomplete, my application will not be processed and a late fee will apply.',
        'Registration, orientation, and administrative fees are non-refundable and non-transferable.',
        'The program fee does not cover airfare, visa application fees, travelling, or any other miscellaneous charges that may apply.',
        'All visa arrangements must be made through GPA Caribbean',
        'The program fee is subject to change without notice.',
    ],
    'stage_descriptions' => [
        'REGISTRATION' => 'Your Work & Travel application has been submitted and registered.',
        'DOCUMENTS_DEPOSIT' => 'Complete the required documents and programme deposit for your application.',
        'INTERVIEW_PLACEMENT' => 'Complete your interview and job placement requirements.',
        'VISA_PROCESSING' => 'Complete the required visa application and processing activities.',
        'PRE_DEPARTURE' => 'Complete all programme requirements before travelling.',
        'READY_TO_TRAVEL' => 'Your Work & Travel application has reached the final travel preparation stage.',
    ],
    'review' => [
        'Personal Information' => ['Applicant profile and contact information', [
            'FirstName' => 'First Name', 'MiddleName' => 'Middle Name', 'LastName' => 'Last Name',
            'DateOfBirth' => 'Date of Birth', 'ParishOfBirth' => 'Parish of Birth', 'Gender' => 'Gender',
            'Email' => 'Email Address', 'CellPhone' => 'Cell Phone', 'HomePhone' => 'Home Phone', 'HomeAddress' => 'Home Address',
        ]],
        'Social Media' => ['Social media information provided', [
            'Instagram' => 'Instagram', 'Facebook' => 'Facebook', 'TikTok' => 'TikTok', 'OtherSocialMedia' => 'Other Social Media',
        ]],
        'University Information' => ['Academic and travel information', [
            'University' => 'University / Institution', 'ProgrammeOfStudy' => 'Programme of Study',
            'AcademicYear' => 'Academic Year', 'SchoolAddress' => 'School Address',
            'DepartureDate' => 'Proposed Departure Date', 'ReturnDate' => 'Proposed Return Date',
        ]],
        'Emergency Contact 1' => ['Primary emergency contact', [
            'Emergency1Name' => 'Name', 'Emergency1Relation' => 'Relationship', 'Emergency1Phone' => 'Phone',
            'Emergency1Email' => 'Email', 'Emergency1Address' => 'Address',
        ]],
        'Emergency Contact 2' => ['Secondary emergency contact', [
            'Emergency2Name' => 'Name', 'Emergency2Relation' => 'Relationship', 'Emergency2Phone' => 'Phone',
            'Emergency2Email' => 'Email', 'Emergency2Address' => 'Address',
        ]],
        'Previous J-1 Experience' => ['Previous participation and programme history', [
            'PreviousJ1' => 'Previously participated in J-1?', 'PreviousJ1Count' => 'Number of Previous J-1 Programmes',
            'PreviousJ1Details' => 'Previous J-1 Details', 'OverseasSponsors' => 'Overseas Sponsors', 'LocalAgency' => 'Local Agency',
        ]],
        'Passport & Visa Information' => ['Travel document and visa history', [
            'PassportNumber' => 'Passport Number', 'Ssn' => 'Social Security Number',
            'VisaRefused' => 'Previously Refused a Visa?', 'VisaRefusedCategory' => 'Visa Refusal Category',
        ]],
    ],
];
