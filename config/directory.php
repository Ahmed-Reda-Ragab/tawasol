<?php

declare(strict_types=1);

/*
 * The professionals directory (/explore). Owners choose one category and, when they work in
 * one place, one governorate. The names people read are in lang/{ar,en}/directory.php under the
 * same keys, and the keys are in the page addresses (/explore/design/cairo): renaming one breaks
 * links, so add new ones instead.
 */
return [

    'categories' => [
        'design', 'development', 'photography', 'marketing', 'writing', 'consulting', 'training',
        'engineering', 'medicine', 'law', 'accounting', 'other',
    ],

    'governorates' => [
        'cairo', 'giza', 'alexandria', 'qalyubia', 'sharqia', 'dakahlia', 'gharbia', 'monufia', 'beheira',
        'kafr-el-sheikh', 'damietta', 'port-said', 'ismailia', 'suez', 'fayoum', 'beni-suef', 'minya', 'assiut',
        'sohag', 'qena', 'luxor', 'aswan', 'red-sea', 'new-valley', 'matrouh', 'north-sinai', 'south-sinai',
    ],

    // The category suggested for a website made from this preset; the owner can pick another one.
    'preset_categories' => [
        'consultant' => 'consulting',
        'portfolio' => 'design',
        'designer' => 'design',
        'photographer' => 'photography',
        'video_editor' => 'design',
        'tech' => 'development',
        'doctor' => 'medicine',
        'lawyer' => 'law',
        'accountant' => 'accounting',
    ],

    // A page with fewer professionals than this opens, but search engines are told not to index it.
    'min_indexable' => 3,

    'per_page' => 12,

    /*
     * "Request a quote" (/explore/request). Closed to medicine: what people would write there is
     * health information. A field opens once it has enough professionals to choose from.
     */
    'quotes' => [
        'closed_categories' => ['medicine'],
        'min_professionals' => 3,
        'max_choices' => 3,
        'visitor_per_hour' => 5,
    ],

];
