<?php

// Guard configurable rating thresholds against invalid values outside 1–5.
$ratingThreshold = static function (string $key, float $default): float {
    $value = env($key, $default);

    return is_numeric($value) && (float) $value >= 1 && (float) $value <= 5
        ? (float) $value
        : $default;
};

return [
    /*
     * F18: SRS requires completed errands, average rating and upheld disputes.
     * The SRS does not specify numerical thresholds. The following configurable
     * DEMO defaults must be confirmed by the project team before submission.
     * Bronze is the fallback/base level.
     */
    'levels' => [
        'bronze' => [
            'minimum_completed_errands' => 0,
            'minimum_average_rating' => 0,
            'maximum_upheld_disputes' => null,
        ],
        'silver' => [
            'minimum_completed_errands' => (int) env('TRUST_SILVER_MIN_COMPLETED', 10),
            'minimum_average_rating' => $ratingThreshold('TRUST_SILVER_MIN_RATING', 4.0),
            'maximum_upheld_disputes' => (int) env('TRUST_SILVER_MAX_DISPUTES', 0),
        ],
        'gold' => [
            'minimum_completed_errands' => (int) env('TRUST_GOLD_MIN_COMPLETED', 25),
            'minimum_average_rating' => $ratingThreshold('TRUST_GOLD_MIN_RATING', 4.5),
            'maximum_upheld_disputes' => (int) env('TRUST_GOLD_MAX_DISPUTES', 0),
        ],
    ],

    // Total service + item + priority fees ABOVE this BDT value require Gold.
    'high_value_threshold_bdt' => (float) env('TRUST_HIGH_VALUE_THRESHOLD_BDT', 10000),
];
