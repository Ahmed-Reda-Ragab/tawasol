<?php

declare(strict_types=1);

return [

    /*
     * Presets whose websites cannot ask for client reviews: rules on advertising for medicine and
     * law need a lawyer's review first (docks-plan/open-questions.md, Q19).
     */
    'closed_presets' => ['doctor', 'lawyer'],

    /* Directory fields whose cards never mention reviews, for the same reason. */
    'closed_categories' => ['medicine', 'law'],

    /* Days a client can use the link before it expires. */
    'link_days' => 30,

    /* How many links one lead can get, so a client is never pestered. */
    'max_requests' => 3,

];
