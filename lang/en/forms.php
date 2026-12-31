<?php

declare(strict_types=1);

/*
 * The form sections on the public websites (plan §6.2, D16): field labels, options and
 * messages. They follow the website's language; the editor shows them in the dashboard's.
 */
return [
    'addons' => 'Add-ons',
    'addons_for' => 'Add-ons for “:service”',

    'fields' => [
        'name' => 'Name',
        'phone' => 'Phone',
        'email' => 'Email',
        'message' => 'Your message',
        'details' => 'Details of your request',
        'description' => 'In a few words, what would you like to discuss?',
        'note' => 'Anything you would like to add?',
        'company' => 'Company or organisation',
        'consent' => 'Consent',
        'service' => 'Service',
        'topic' => 'Topic or service',
        'budget' => 'Budget',
        'timeline' => 'When do you need it?',
        'preferred_contact' => 'How should I contact you?',
        'preferred_day' => 'Preferred day',
        'time_window' => 'Best time to call',
        'appointment_day' => 'Day of the appointment',
        'time_preference' => 'Preferred time',
        'preferred_time' => 'The time you would like',
        'notes' => 'Notes',
    ],

    'options' => [
        'timeline' => [
            'asap' => 'As soon as possible',
            'month' => 'Within a month',
            'later' => 'Later',
        ],
        'preferred_contact' => [
            'call' => 'Phone call',
            'whatsapp' => 'WhatsApp',
            'email' => 'Email',
            'video' => 'Video call',
            'in_person' => 'In person',
        ],
        'time_window' => [
            'morning' => 'Morning',
            'afternoon' => 'Afternoon',
            'evening' => 'Evening',
        ],
        'time_preference' => [
            'morning' => 'Morning',
            'afternoon' => 'Afternoon',
            'evening' => 'Evening',
            'specific' => 'A specific time',
        ],
    ],

    'question_types' => [
        'short_text' => 'Short answer',
        'long_text' => 'Long answer',
        'number' => 'Number',
        'choice' => 'Choice from a list',
        'multi_choice' => 'Several choices',
        'date' => 'Date',
        'yes_no' => 'Yes or no',
        'file' => 'Photos or PDF files',
    ],

    'yes' => 'Yes',
    'no' => 'No',
    'choose' => 'Choose…',
    'required' => 'required',
    'required_note' => 'Fields marked * are required.',
    'submit' => 'Send',
    'success' => 'Thank you, your request has arrived. I will reply soon.',
    'consent_default' => 'I agree to be contacted about my request.',
    'privacy_line' => 'By sending this form, you agree that :owner receives your details.',
    'privacy_link' => 'Privacy notice',

    'steps' => [
        'label' => 'Form steps',
        'progress' => 'Step :current of :total: :title',
        'next' => 'Next',
        'back' => 'Back',
        'request' => 'Your request',
        'details' => 'Your details',
        'questions' => 'A few more questions',
    ],

    'whatsapp' => [
        'continue' => 'Continue on WhatsApp',
        'opening' => 'Hello, I have just sent you a :form through your website.',
        'forms' => [
            'contact' => 'message',
            'callback' => 'call-back request',
            'service_request' => 'service request',
            'consultation' => 'consultation request',
            'appointment' => 'appointment request',
        ],
    ],

    'sending' => 'Sending…',

    // Questions that take files (S27).
    'files' => [
        'hint' => 'JPG, PNG or WebP photos, or PDF files. Up to :count files, :size MB each.',
        'type' => 'Only JPG, PNG and WebP photos and PDF files are accepted.',
        'size' => 'One of the files is larger than :size MB. Choose a smaller one.',
        'count' => 'You can attach up to :count files.',
        'total' => 'The files are too large together. Keep them under :total MB in total.',
    ],

    'errors' => [
        'expired' => 'This page has been open for a long time. Please send your request again.',
        'challenge' => 'Please confirm that you are not a robot, then send again.',
        'failed' => 'Your request could not be sent just now. Please try again in a moment.',
        'network' => 'Your request could not be sent. Check your connection and try again.',
        'appointments_off' => 'Appointment requests are closed on this website for now. Please get in touch another way.',
        'closed_day' => 'We are closed on :day. Please choose another day.',
        'phone_invalid' => 'Enter a phone number we can call you on, such as 010 1234 5678.',
    ],
];
