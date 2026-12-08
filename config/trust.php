<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Runner Trust Level Rules
    |--------------------------------------------------------------------------
    |
    | Values must be finalized by the project team.
    | Null means the business rule has not been decided yet.
    |
    */

    'levels' => [

        'bronze' => [
            'minimum_completed_errands' => null,
            'minimum_average_rating' => null,
            'maximum_upheld_disputes' => null,
        ],

        'silver' => [
            'minimum_completed_errands' => null,
            'minimum_average_rating' => null,
            'maximum_upheld_disputes' => null,
        ],

        'gold' => [
            'minimum_completed_errands' => null,
            'minimum_average_rating' => null,
            'maximum_upheld_disputes' => null,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | High-Value Errand Threshold
    |--------------------------------------------------------------------------
    |
    | Amount is in BDT. Must be decided by the project team.
    |
    */

    'high_value_threshold_bdt' => null,

];
