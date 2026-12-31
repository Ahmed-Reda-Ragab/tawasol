<?php

declare(strict_types=1);

return [

    // "Your data" (P3-13): exports, deleting the account and workspace, and erasing a contact.
    'title' => 'Your data',

    'exports' => [
        'title' => 'Export contacts and leads',
        'description' => 'Download your contacts or your leads as a spreadsheet file (CSV) that Excel and Google Sheets open.',
        'contacts' => 'Download contacts',
        'leads' => 'Download leads',
        'format' => 'The file is in your dashboard language, with times in your time zone.',
        'locked' => 'Exporting contacts and leads is part of the Pro plan. Your leads stay safe and readable in your dashboard on every plan.',
    ],

    'workspace_export' => [
        'title' => 'Export your whole workspace',
        'description' => 'Get a copy of everything in this workspace: your profile, services, websites with their sections, contacts, leads and the answers to your forms, as JSON files in a zip.',
        'action' => 'Email me the export',
        'note' => 'We prepare the file in the background and email you a download link. The link works for :hours hours, only for you, signed in to this workspace.',
        'requested' => 'We are preparing your export. We will email the download link to :email in a few minutes.',
    ],

    'deletion' => [
        'title' => 'Delete this workspace',
        'title_account' => 'Delete your account and workspace',
        'description' => 'You have :days days to change your mind.',
        'offline' => 'Your websites go offline at once.',
        'deleted' => 'After :days days we delete the workspace for good: its websites, profile, services, contacts, leads, form answers and files.',
        'account' => 'This is your only workspace, so your account is deleted with it and you can no longer sign in.',
        'export_first' => 'To keep a copy, export your data first:',
        'password' => 'Your password, to confirm',
        'requested' => 'Your workspace will be deleted on :date. Its websites are offline now. You can keep it until then.',
        'pending_title' => 'This workspace is being deleted',
        'pending' => 'We will delete this workspace and all its data on :date. Its websites are offline until then.',
        'pending_account' => 'Your account will be deleted with it.',
        'cancel' => 'Keep my workspace',
        'cancelled' => 'Your workspace is no longer being deleted, and its published websites are back online.',
        'banner' => 'This workspace will be deleted on :date, and its websites are offline.',
        'banner_action' => 'Keep it',
    ],

    'erasure' => [
        'title' => 'Erase this contact',
        'description' => 'When someone asks you to delete their data, erase their name, email, phone and form answers from all their leads. The leads stay, so your counts still add up. This cannot be undone.',
        'password' => 'Your password, to confirm',
        'action' => 'Erase the contact',
        'done' => 'The contact\'s details were erased from all their leads.',
        'erased' => 'This contact\'s details were erased on :date, at their request.',
    ],

    'mail' => [
        'deletion_requested' => [
            'subject' => 'Your workspace will be deleted',
            'heading' => 'We will delete your workspace',
            'intro' => 'You asked to delete “:workspace”. Its websites are offline from now on.',
            'when' => 'On :date we will delete it for good, with its websites, contacts, leads, form answers and files.',
            'account' => 'It is your only workspace, so your Tawasol account will be deleted with it.',
            'keep' => 'Changed your mind? You can keep the workspace until then from your account settings.',
            'not_you' => 'If you did not ask for this, keep the workspace and change your password.',
            'action' => 'Keep my workspace',
        ],
        'purged' => [
            'subject' => 'Your workspace was deleted',
            'heading' => 'Your workspace was deleted',
            'intro' => '“:workspace” and all its data were deleted, as you asked.',
            'account' => 'It was your only workspace, so your Tawasol account was deleted too.',
            'thanks' => 'Thank you for using Tawasol.',
        ],
        'export' => [
            'subject' => 'Your workspace export is ready',
            'heading' => 'Your export is ready',
            'intro' => 'The export of “:workspace” is ready: a zip file with your profile, services, websites, contacts, leads and form answers as JSON files.',
            'expires' => 'The link works until :time, only for you, signed in to the workspace.',
            'care' => 'The file holds the personal data of the people who wrote to you. Keep it somewhere safe and delete it when you no longer need it.',
            'action' => 'Download the export',
        ],
    ],

    'csv' => [
        'contacts' => [
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'phone_e164' => 'Phone (international)',
            'language' => 'Language',
            'stage' => 'Stage',
            'source' => 'Source',
            'website' => 'First website',
            'first_seen' => 'First contact',
            'last_activity' => 'Last activity',
            'leads' => 'Leads',
        ],
        'leads' => [
            'received' => 'Received',
            'status' => 'Status',
            'form' => 'Form',
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'website' => 'Website',
            'message' => 'Message',
            'source' => 'Source',
            'status_changed' => 'Status changed',
        ],
        'stages' => [
            'lead' => 'Lead',
            'customer' => 'Customer',
        ],
        'origins' => [
            'form' => 'Website form',
            'appointment' => 'Appointment request',
            'manual' => 'Added by hand',
        ],
    ],

];
