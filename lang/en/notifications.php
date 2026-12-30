<?php

declare(strict_types=1);

return [
    'new_lead' => [
        'subject' => ':type: :name',
        'heading' => 'New lead',
        'intro' => 'A visitor sent a request through your website. A quick reply makes a good first impression.',
        'form' => 'Form',
        'website' => 'Website',
        'received' => 'Received',
        'contact' => 'Contact details',
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'answers' => 'Form answers',
        'message' => 'Message',
        'open' => 'Open the lead',
        'lead' => 'New lead',
        'visitor' => 'Visitor',
        'yes' => 'Yes',
        'no' => 'No',
        'separator' => ', ',
        'reason' => 'You receive this email because new-lead alerts are on for your account.',
    ],

    'appointment_requested' => [
        'subject' => 'Appointment request: :name, :time',
        'heading' => 'New appointment request',
        'intro' => 'A visitor asked for an appointment through your website. Confirm a time, propose another one or decline from your dashboard.',
        'requested' => 'Requested time',
        'website' => 'Website',
        'received' => 'Received',
        'contact' => 'Contact details',
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'service' => 'Service',
        'answers' => 'Request details',
        'notes' => 'Notes',
        'private' => 'This website handles health information, so the other details are only in your dashboard.',
        'open' => 'Open the appointment',
        'visitor' => 'Visitor',
        'reason' => 'You receive this email because appointment request alerts are on for your account.',
    ],
    'follow_up_due' => [
        'subject' => 'Follow up with :name',
        'heading' => 'Time to follow up',
        'intro' => 'You planned to follow up with this lead now.',
        'due' => 'Follow-up',
        'status' => 'Status',
        'reason' => 'You receive this email because follow-up reminders are on for your account.',
    ],

    'weekly_summary' => [
        'subject' => 'Your week on Tawasol',
        'heading' => 'Your week in figures',
        'workspace' => 'Workspace',
        'period' => 'Week',
        'visits' => 'Website visits',
        'leads' => 'Leads received',
        'compared' => ':now (the week before: :before)',
        'new_leads' => 'New leads waiting for you',
        'overdue' => 'Overdue follow-ups',
        'tips' => [
            'overdue' => 'Tip: start with your overdue follow-ups. A short message today can bring a client back.',
            'new_leads' => 'Tip: reply to the new leads first. A quick reply makes a good impression.',
            'share' => 'Tip: nobody visited this week. Share your link on WhatsApp and add it to your social profiles.',
            'improve' => 'Tip: people visited but nobody wrote. Check that your services are clear and your contact button is easy to find.',
            'review' => 'Tip: ask a client you finished work with for a review, and show it on your website.',
        ],
        'open' => 'Open my dashboard',
        'reason' => 'You receive this once a week. You can turn it off under Settings → Notifications.',
    ],

    'channel_failing' => [
        'subject' => 'Your :channel alerts are not getting through',
        'heading' => 'Alerts are not getting through',
        'intro' => 'The last :count alerts sent by :channel failed, so you may be missing new leads. Your leads are still saved in Tawasol.',
        'channel' => 'Channel',
        'since' => 'Failing since',
        'last_error' => 'Last error',
        'open' => 'Open the delivery log',
        'reason' => 'You receive this email at most once a day while a channel keeps failing.',
    ],

    'deliveries' => [
        'title' => 'Delivery log',
        'intro' => 'Every alert Tawasol sent you or tried to send, newest first. The owner can send a failed alert again.',
        'open' => 'Delivery log',
        'filters' => 'Filter the delivery log',
        'status' => 'Status',
        'event' => 'Event',
        'channel' => 'Channel',
        'any' => 'All',
        'apply' => 'Filter',
        'reset' => 'Clear filters',
        'time' => 'Time',
        'attempts' => 'Attempts',
        'attempts_count' => 'Attempts: :count',
        'error' => 'Error',
        'caption' => 'Alerts sent and tried',
        'statuses' => [
            'pending' => 'Waiting',
            'sent' => 'Sent',
            'failed' => 'Failed',
            'skipped' => 'Skipped',
        ],
        'retry' => 'Send again',
        'retried' => 'The alert will be sent again.',
        'not_failed' => 'This alert has not failed, so it was not sent again.',
        'empty_title' => 'No alerts yet',
        'empty_body' => 'Alerts appear here once Tawasol sends them.',
        'no_match' => 'No alert matches these filters.',
    ],

    'events' => [
        'lead' => [
            'created' => 'New lead',
        ],
        'appointment' => [
            'requested' => 'Appointment request',
        ],
        'followup' => [
            'due' => 'Follow-up reminder',
        ],
        'weekly' => [
            'summary' => 'Weekly summary',
        ],
        'channel' => [
            'failing' => 'A channel keeps failing',
        ],
    ],

    'event_hints' => [
        'lead' => [
            'created' => 'A visitor sends a form on one of your websites.',
        ],
        'appointment' => [
            'requested' => 'A visitor asks for an appointment on one of your websites.',
        ],
        'followup' => [
            'due' => 'The follow-up time you set for a lead comes.',
        ],
        'weekly' => [
            'summary' => 'Sunday morning, while a website of yours is published: visits, leads and what waits for you.',
        ],
        'channel' => [
            'failing' => 'Several alerts in a row could not be sent through a channel. By email, at most once a day.',
        ],
    ],

    'channels' => [
        'mail' => 'Email',
        'telegram' => 'Telegram',
    ],

    'settings' => [
        'title' => 'Notifications',
        'owner_only' => 'Only the workspace owner can change the notification settings.',

        'alerts' => [
            'title' => 'Alerts',
            'intro' => 'Choose which events reach you on each channel. Leads are always saved in your inbox, whatever you choose here.',
            'event' => 'Event',
            'turned_on' => ':event by :channel',
            'stopped' => 'Stopped',
            'save' => 'Save alerts',
            'saved' => 'Your alert settings are saved.',
            'read_only' => 'Only the workspace owner can change these settings.',
            'not_available' => ':event cannot be sent by :channel.',
        ],

        'telegram' => [
            'title' => 'Telegram',
            'intro' => 'An instant message in Telegram for every new lead, alongside your email.',
            'status' => [
                'connected' => 'Connected',
                'stopped' => 'Stopped',
                'not_connected' => 'Not connected',
            ],
            'unavailable' => 'Telegram alerts are not available yet.',
            'not_connected' => 'Connect your Telegram account to get an instant message for every new lead. You can disconnect at any time.',
            'connect' => 'Connect Telegram',
            'reconnect' => 'Connect again',
            'link_title' => 'Open Telegram and press Start',
            'link_intro' => 'Open the link on the device where you use Telegram, then press “Start” in the chat with the bot. This page updates by itself once the chat is connected.',
            'link_expiry' => 'The link works once and expires in :minutes minutes.',
            'open' => 'Open Telegram',
            'copy' => 'Copy link',
            'copied' => 'Copied',
            'waiting' => 'Waiting for you to press Start…',
            'chat' => 'Chat',
            'since' => 'Connected since',
            'stopped_since' => 'Stopped since :date.',
            'disabled' => [
                'stopped' => 'You sent /stop to the bot, so alerts are stopped.',
                'blocked' => 'The bot was blocked or the chat was deleted, so Telegram refused the alerts.',
                'disconnected' => 'Telegram was disconnected.',
            ],
            'reconnect_hint' => 'Connect again to receive alerts in Telegram.',
            'hide_contact_details' => 'Hide contact details',
            'hide_contact_details_hint' => 'Leave the phone number and email out of Telegram messages. Open the lead in Tawasol to see them.',
            'save_options' => 'Save',
            'options_saved' => 'Your Telegram options are saved.',
            'send_test' => 'Send test message',
            'test_sent' => 'The test message was sent. Check Telegram.',
            'test_blocked' => 'Telegram refused the message, so alerts are stopped. Unblock the bot, then connect again.',
            'test_failed' => 'Telegram did not answer. Try again in a few minutes.',
            'test_not_connected' => 'Connect Telegram first.',
            'disconnect' => 'Disconnect',
            'disconnect_title' => 'Disconnect Telegram?',
            'disconnect_body' => 'Alerts stop going to this chat. You can connect again at any time.',
            'cancel' => 'Cancel',
            'disconnected' => 'Telegram is disconnected.',
        ],
    ],

    'telegram' => [
        'follow_up_due' => [
            'title' => 'Time to follow up',
        ],
        'new_lead' => [
            'title' => 'New lead: :type',
            'contact_hidden' => 'Contact details are hidden in Telegram. Open the lead to see them.',
        ],
        'appointment_requested' => [
            'title' => 'New appointment request',
            'private' => 'Other details are kept private. Open the appointment to see them.',
        ],
        'test_message' => 'Test message from Tawasol. New-lead alerts for “:workspace” will arrive in this chat.',
        'bot' => [
            'connected' => 'Connected. New-lead alerts for “:workspace” will arrive in this chat. To stop them, send /stop, or disconnect Telegram in Tawasol under Settings → Notifications.',
            'invalid_link' => 'This link has expired or was already used. In Tawasol, open Settings → Notifications and press “Connect Telegram” to get a new link.',
            'welcome' => 'Welcome to Tawasol alerts. To get new-lead alerts here, open Settings → Notifications in your Tawasol dashboard and press “Connect Telegram”.',
            'help' => 'This bot only sends Tawasol alerts and does not read replies. Manage your alerts in Tawasol under Settings → Notifications.',
            'stopped' => 'Alerts are stopped for this chat. To get them again, connect Telegram from Settings → Notifications in Tawasol.',
        ],
    ],
];
