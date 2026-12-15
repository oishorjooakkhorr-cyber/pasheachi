<?php

return [
    // F13/F14: each completed errand should have handover evidence.
    'require_proof_before_completion' => true,

    // The current branch does not yet include F8 checkout. Once merged, set
    // RUNNER_REQUIRE_HELD_PAYMENT=true to require a paid errand at completion.
    'require_held_payment_for_completion' => (bool) env('RUNNER_REQUIRE_HELD_PAYMENT', false),

    // Throttle wrong OTP submissions per runner and errand.
    'otp_max_attempts' => 5,
    'otp_decay_seconds' => 60,
];
