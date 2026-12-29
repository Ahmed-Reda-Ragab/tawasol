<?php

declare(strict_types=1);

/*
 * Appointment requests in the dashboard (P3-16, plan §7.3), and what the visitor is told
 * in their own language (visitor.*).
 */
return [
    'title' => 'Appointments',
    'intro' => 'Appointment requests from your websites. Confirm a time, propose another one or decline, and keep track of every visit.',

    'statuses' => [
        'requested' => 'Requested',
        'confirmed' => 'Confirmed',
        'declined' => 'Declined',
        'completed' => 'Completed',
        'no_show' => 'No-show',
        'cancelled' => 'Cancelled',
    ],

    'lists' => [
        'requests' => 'Waiting for your answer',
        'requests_intro' => 'The day and time each visitor asked for. Confirm a time, or propose another one.',
        'upcoming' => 'Upcoming',
        'upcoming_intro' => 'Confirmed appointments, soonest first.',
        'past' => 'Past and closed',
        'past_intro' => 'The most recent appointments that took place or were closed.',
        'no_requests' => 'No requests are waiting.',
        'no_upcoming' => 'No upcoming appointments.',
        'no_past' => 'Nothing here yet.',
    ],

    'empty' => [
        'title' => 'No appointment requests yet',
        'body' => 'Turn on appointment requests from a website’s page, publish it, and requests will arrive here.',
        'action' => 'Go to your websites',
    ],

    'requested_for' => 'Asked for :time',
    'confirmed_for' => 'Confirmed for :time',
    'proposed_for' => 'You proposed :time',
    'removed_website' => 'Deleted website',
    'waiting_count' => 'Waiting for an answer: :count',

    'show' => [
        'request' => 'The request',
        'requested' => 'Requested time',
        'scheduled' => 'Confirmed time',
        'proposed' => 'Time you proposed',
        'duration' => 'Length',
        'minutes' => ':count minutes',
        'website' => 'Website',
        'received' => 'Received',
        'notes' => 'Notes',
        'no_notes' => 'No notes.',
        'sensitive' => 'This website handles health information: alerts showed only the name and the requested time.',
        'contact' => 'Contact',
        'name' => 'Name',
        'phone' => 'Phone',
        'email' => 'Email',
        'not_given' => 'Not given',
        'lead' => 'Open the lead',
        'actions' => 'Contact the visitor',
        'call' => 'Call',
        'whatsapp' => 'WhatsApp',
        'send_email' => 'Email',
        'open_whatsapp' => 'Open the WhatsApp message',
        'whatsapp_ready' => 'Your message is ready. Open WhatsApp and press send.',
    ],

    'confirm' => [
        'title' => 'Confirm the appointment',
        'title_again' => 'Change the time',
        'intro' => 'Set the final date and time. The visitor can get it by email with a calendar file, or in a WhatsApp message you send.',
        'submit' => 'Confirm the appointment',
    ],

    'propose' => [
        'title' => 'Propose another time',
        'intro' => 'Can’t make the time they asked for? Offer another one. The request stays open until you confirm.',
        'submit' => 'Propose this time',
    ],

    'status_form' => [
        'title' => 'Update the appointment',
        'intro' => 'Decline a request you cannot take, or record how a confirmed appointment went.',
        'submit' => 'Save',
        'none' => 'No change is possible for this appointment.',
    ],

    'fields' => [
        'date' => 'Date',
        'time' => 'Time',
        'duration' => 'Length',
        'notify' => 'Tell the visitor',
        'status' => 'New status',
    ],

    'notify' => [
        'email' => 'By email, with a calendar file',
        'whatsapp' => 'By WhatsApp (you send the message)',
        'none' => 'I will tell them myself',
        'no_email' => 'The visitor left no email.',
        'no_whatsapp' => 'The visitor’s number cannot be used on WhatsApp.',
    ],

    'flash' => [
        'confirmed_email' => 'The appointment is confirmed, and the visitor will receive an email with a calendar file.',
        'confirmed_whatsapp' => 'The appointment is confirmed. Open WhatsApp to send your message.',
        'confirmed_none' => 'The appointment is confirmed.',
        'proposed_email' => 'Your proposal is saved, and the visitor will receive it by email.',
        'proposed_whatsapp' => 'Your proposal is saved. Open WhatsApp to send your message.',
        'proposed_none' => 'Your proposal is saved.',
        'status' => 'The appointment is now “:status”.',
    ],

    'validation' => [
        'closed' => 'This appointment is closed, so its time cannot change.',
        'past' => 'Choose a time that has not passed yet.',
        'no_email' => 'The visitor left no email. Choose WhatsApp, or tell them yourself.',
        'no_whatsapp' => 'The visitor’s number cannot be used on WhatsApp. Choose email, or tell them yourself.',
        'status' => 'An appointment that is “:status” cannot take this status.',
    ],

    'lead_card' => [
        'title' => 'Appointment',
        'open' => 'Manage the appointment',
    ],

    'visitor' => [
        'greeting' => 'Hello :name,',
        'greeting_unnamed' => 'Hello,',
        'confirmed' => 'Your appointment with :business is confirmed for :time.',
        'proposed' => 'Thank you for your request. :business cannot offer the time you asked for. Would :time suit you?',
        'where' => 'Where: :location',
        'reply_whatsapp' => 'Please reply to this message if you need to change anything.',
        'reply_email' => 'If you need to change anything, please contact us by phone or WhatsApp.',
        'calendar_note' => 'The attached file adds the appointment to your calendar.',
        'confirmed_subject' => 'Your appointment with :business is confirmed',
        'confirmed_heading' => 'Your appointment is confirmed',
        'proposed_subject' => 'A new time for your appointment with :business',
        'proposed_heading' => 'A new time for your appointment',
        'calendar_summary' => 'Appointment with :business',
    ],
];
