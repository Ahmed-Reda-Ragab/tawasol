<?php

declare(strict_types=1);

return [
    'title' => 'Leads',
    'intro' => 'Requests from your websites\' visitors, newest first. Reply quickly, then move each lead along as you work on it.',
    'unnamed' => 'No name',
    'removed_website' => 'Removed website',
    'yes' => 'Yes',
    'no' => 'No',
    'list_separator' => ', ',
    'new_count' => 'New: :count',

    'statuses' => [
        'new' => 'New',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'proposal_sent' => 'Proposal sent',
        'won' => 'Won',
        'lost' => 'Lost',
    ],

    'form_types' => [
        'contact' => 'Contact',
        'callback' => 'Callback request',
        'service_request' => 'Service request',
        'consultation' => 'Consultation request',
        'whatsapp' => 'WhatsApp',
        'appointment' => 'Appointment request',
    ],

    'filters' => [
        'statuses' => 'Filter by status',
        'all' => 'All',
        'website' => 'Website',
        'all_websites' => 'All websites',
        'apply' => 'Apply',
    ],

    'list' => [
        'caption' => 'Your leads',
        'contact' => 'Contact',
        'form' => 'Form',
        'message' => 'Message',
        'website' => 'Website',
        'received' => 'Received',
        'status' => 'Status',
        'open' => 'Open',
    ],

    'empty' => [
        'title' => 'No leads yet',
        'body' => 'When a visitor fills in a form on one of your websites, the request appears here and we email you.',
        'filtered_title' => 'No leads match this filter',
        'filtered_body' => 'Choose another status or website, or show every lead.',
        'show_all' => 'Show all leads',
    ],

    'show' => [
        'received' => 'Received :time',
        'actions' => 'Quick actions',
        'call' => 'Call',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'answers' => 'Form answers',
        'answers_intro' => 'With the questions as the visitor saw them.',
        'no_answers' => 'This lead has no form answers.',
        'message' => 'Message',
        'contact' => 'Contact',
        'name' => 'Name',
        'email_address' => 'Email',
        'phone' => 'Phone',
        'not_given' => 'Not given',
        'source' => 'Source',
        'website' => 'Website',
        'section' => 'Section',
        'service' => 'Service',
        'language' => 'Visitor language',
        'referrer' => 'Came from',
        'received_at' => 'Received at',
        'utm' => [
            'utm_source' => 'Campaign source',
            'utm_medium' => 'Campaign medium',
            'utm_campaign' => 'Campaign name',
            'utm_term' => 'Campaign term',
            'utm_content' => 'Campaign content',
        ],
        'status' => 'Status',
        'status_field' => 'Lead status',
        'save_status' => 'Save status',
        'activity' => 'Activity',
    ],

    'activity' => [
        'created' => 'Received: :form',
        'created_without_form' => 'Lead added',
        'status_changed' => ':actor changed the status from ":from" to ":to"',
        'status_changed_by_system' => 'The status changed from ":from" to ":to"',
        'appointment_confirmed' => ':actor confirmed the appointment for :time',
        'appointment_proposed' => ':actor proposed another time: :time',
        'appointment_status' => ':actor marked the appointment ":to"',
        'notified_email' => '(the visitor was emailed)',
        'notified_whatsapp' => '(a WhatsApp message was prepared)',
        'someone' => 'A team member',
    ],

    'status_updated' => 'Lead status updated.',

    'whatsapp' => [
        'greeting' => 'Hello :name, thank you for getting in touch.',
        'greeting_unnamed' => 'Hello, thank you for getting in touch.',
    ],
];
