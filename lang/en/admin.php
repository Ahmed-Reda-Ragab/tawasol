<?php

declare(strict_types=1);

return [

    'two_factor_required' => 'Turn on two-step verification first to open the admin area.',

    'search' => 'Search',
    'clear_search' => 'Clear search',
    'no_results' => 'No results',
    'joined' => 'Joined',
    'new_tab' => '(opens in a new tab)',

    'users' => [
        'search' => 'Search by name or email',
        'status' => 'Status',
        'verified' => 'Email confirmed',
        'unverified' => 'Email not confirmed',
        'staff' => 'Tawasol staff',
        'two_factor' => 'Two-step on',
    ],

    'workspaces' => [
        'search' => 'Search by workspace name or owner email',
        'name' => 'Workspace',
        'owner' => 'Owner',
        'members' => 'Members',
        'language' => 'Default language',
    ],

    'websites' => [
        'search' => 'Search by name, address or link',
        'status' => 'Status',
        'any_status' => 'Any status',
        'name' => 'Website',
        'address' => 'Address',
        'published' => 'Online version',
        'created' => 'Created',
        'deleted' => 'Deleted by its owner',
        'details' => 'Details',
        'workspace' => 'Workspace',
        'workspace_deleted' => 'Deleted workspace',
        'languages' => 'Languages',
        'version' => 'Version :number, published :date',
        'never_published' => 'Never published',
        'suspended_since' => 'Suspended since',
        'suspend_title' => 'Suspend this website',
        'suspend_intro' => 'Visitors will see a neutral “unavailable” page, and the owner cannot publish it until the suspension is lifted. Its open reports count as actioned.',
        'lift_title' => 'Lift the suspension',
        'lift_intro' => 'The website gets back the status it had. If it was online, visitors see it again at once.',
        'reason' => 'Reason',
        'reason_hint' => 'Kept in the audit log. The owner does not see it.',
        'owner_message' => 'Message to the owner',
        'owner_message_hint' => 'The owner sees it in their dashboard. Say why and what they need to do, and never who reported the website.',
        'suspend' => 'Suspend website',
        'lift' => 'Lift suspension',
        'suspended' => '“:name” is suspended.',
        'unsuspended' => 'The suspension of “:name” is lifted.',
        'not_suspended' => 'This website is not suspended.',
        'deleted_notice' => 'Its owner deleted this website, so it cannot be suspended.',
        'reports' => 'Abuse reports',
        'no_reports' => 'Nobody has reported this website.',
    ],

    'abuse_reports' => [
        'filter' => 'Filter reports by status',
        'all' => 'All',
        'empty' => 'No reports here',
        'status' => 'Status',
        'save' => 'Save',
        'updated' => 'The report status is saved.',
        'reporter' => 'Reported by:',
        'anonymous' => 'anonymous',
        'reviewed_by' => 'Reviewed by:',
        'open_website' => 'Open the website',
        'website_gone' => 'The website no longer exists.',
        'open_count' => ':count open reports',
    ],

    'audit' => [
        'title' => 'History',
        'empty' => 'Staff have not changed anything here.',
        'by' => 'by :name',
        'former_staff' => 'a former staff member',
        'actions' => [
            'website_suspended' => 'Suspended',
            'website_unsuspended' => 'Suspension lifted',
            'abuse_report_status_changed' => 'Report status changed',
            'beta_invite_created' => 'Invite created',
            'beta_invite_updated' => 'Invite changed',
            'beta_invite_deleted' => 'Invite withdrawn',
            'waitlist_approved' => 'Invited from the waitlist',
        ],
    ],

    'stats' => [
        'users' => 'Users',
        'users_this_week' => 'New users this week',
        'users_verified' => 'Confirmed their email',
        'workspaces' => 'Workspaces',
    ],

    'health' => [
        'title' => 'Health',
        'failed_jobs' => 'Failed jobs',
        'failed_jobs_hint' => 'All time. List them with php artisan queue:failed.',
        'failed_alerts' => 'Failed alerts',
        'failed_alerts_hint' => 'Owner alerts that could not be sent in the last :days days.',
    ],

    'moderation' => [
        'title' => 'Moderation',
        'open_reports' => 'Open abuse reports',
        'suspended_websites' => 'Suspended websites',
        'view' => 'View',
    ],

];
