<?php

declare(strict_types=1);

return [
    'title' => 'Services',
    'intro' => 'The services you offer clients. They appear in the Services section of your websites in this order; paused ones are hidden.',
    'new' => 'New service',
    'create_title' => 'New service',
    'edit_title' => 'Edit service',

    'fields' => [
        'features' => 'what is included',
        'delivery_days' => 'delivery time in days',
        'image' => 'package image',
        'choose_image' => 'Choose an image',
        'remove_image' => 'Remove the current image',
        'addon_name' => 'add-on name',
        'addon_price' => 'add-on price',
        'name' => 'service name',
        'summary' => 'short description',
        'description' => 'details',
        'price_type' => 'price display',
        'price_amount' => 'price',
        'currency' => 'currency',
        'is_active' => 'shown on websites',
    ],

    'hints' => [
        'features' => 'One item per line, up to :max. Shown in the Pricing section. If you leave it empty, the lines of the details are shown instead.',
        'delivery_days' => 'Optional. For example 7',
        'image' => 'Optional. Shown at the top of the package card in the Pricing section.',
        'image_file' => 'JPG, PNG or WebP, up to :max MB.',
        'summary' => 'One or two lines shown under the name. Up to 300 characters.',
        'description' => 'Optional. Up to 5,000 characters.',
        'price_amount' => 'In numbers, like 1500 or 1500.50',
        'is_active' => 'Pause it instead of deleting it if it is not available right now.',
    ],

    'addons' => [
        'title' => 'Optional add-ons',
        'intro' => 'What clients can add to the package for a price, such as "Express delivery". They appear in the Pricing section, and visitors choose from them when they request the service.',
        'name' => 'Name (:language)',
        'price' => 'Price',
        'add' => 'Add an item',
        'remove' => 'Remove',
    ],

    'validation' => [
        'too_many_features' => 'Write :max items at most.',
        'feature_too_long' => 'Each item can be up to :max characters.',
    ],

    'sections' => [
        'content' => 'Description',
        'content_intro' => 'The name is required in :language at least.',
        'price' => 'Price',
        'price_intro' => 'How visitors see the price.',
    ],

    'price_types' => [
        'fixed' => 'Fixed price',
        'starting_at' => 'Starting at',
        'hourly' => 'Hourly',
        'on_request' => 'On request',
        'hidden' => 'Don\'t show a price',
    ],

    'price' => [
        'starting_at' => 'From :amount',
        'hourly' => ':amount / hour',
        'on_request' => 'Price on request',
    ],

    'list' => [
        'service' => 'Service',
        'price' => 'Price',
        'status' => 'Status',
        'order' => 'Order',
        'actions' => 'Actions',
        'active' => 'Shown',
        'inactive' => 'Paused',
        'move_up' => 'Move :name up',
        'move_down' => 'Move :name down',
        'edit' => 'Edit',
        'caption' => 'Your services in the order they appear on your websites',
    ],

    'empty' => [
        'title' => 'No services yet',
        'body' => 'Add the first service you offer, and it will appear in the Services section of your websites.',
    ],

    'save' => 'Save service',
    'create' => 'Add service',
    'delete' => 'Delete service',
    'delete_confirm' => 'Delete “:name”? It will disappear from your websites.',
    'cancel' => 'Cancel',

    'status' => [
        'created' => 'Service added.',
        'updated' => 'Service saved.',
        'deleted' => 'Service deleted.',
        'moved' => 'Order changed.',
    ],
];
