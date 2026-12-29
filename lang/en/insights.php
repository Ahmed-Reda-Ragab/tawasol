<?php

declare(strict_types=1);

return [

    // Site analytics (P3-11): the visits and leads of a website, on its page and in the websites list.
    'week' => [
        'title' => 'This week',
        'visits' => 'Visits',
        'visitors' => 'Visitors',
        'leads' => 'Leads',
        'summary' => 'Visits: :visits · Leads: :leads',
    ],

    'website' => [
        'title' => 'Visits and leads',
        'description' => 'The last 7 days, today included.',
        'how' => 'Visits are counted without cookies. Search engines, link previews and your own visits from the dashboard are not counted. A visitor counts once a day.',
        'offline' => 'Visits are counted while your website is online. Publish it to start.',
    ],

    'chart' => [
        'title' => 'Visits per day, last 30 days',
        'summary' => ':visits visits and :leads leads in the last 30 days.',
        'detail' => 'Visits: :visits · Leads: :leads',
        'table' => 'Show the numbers',
        'day' => 'Day',
    ],

];
