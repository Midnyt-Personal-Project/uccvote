<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Voter verification links
    |--------------------------------------------------------------------------
    |
    | How long a verification link (email_verification_token) stays valid.
    | Bulk SMS campaigns usually need longer than a single resend.
    |
    */

    'verification_ttl_hours' => (int) env('VOTING_VERIFICATION_TTL_HOURS', 72),

    'single_verification_ttl_minutes' => (int) env('VOTING_SINGLE_VERIFICATION_TTL_MINUTES', 30),

    // Public URL voters use to log in; included in SMS/email/export messages.
    'voter_login_url' => env('VOTING_VOTER_LOGIN_URL', rtrim(env('APP_URL', 'http://localhost'), '/').'/voter-login'),

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    // Queue that carries voter SMS / email credential jobs.
    'notification_queue' => env('VOTING_NOTIFICATION_QUEUE', 'notifications'),

    // Max SMS sent per minute across all workers (protects the Arkesel account).
    'sms_per_minute' => (int) env('VOTING_SMS_PER_MINUTE', 300),

    /*
    |--------------------------------------------------------------------------
    | Ballot
    |--------------------------------------------------------------------------
    */

    // Label of the "skip" option that is stored as a candidate per portfolio.
    'skip_label' => env('VOTING_SKIP_LABEL', 'Skip this portfolio'),

    /*
    |--------------------------------------------------------------------------
    | Nominations
    |--------------------------------------------------------------------------
    */

    'default_min_cgpa' => (float) env('VOTING_DEFAULT_MIN_CGPA', 2.5),

    // Used only when no portfolio has "nomination_open" switched on, so the
    // existing nomination form keeps working until positions are configured.
    'legacy_running_mate_positions' => ['SRC President', 'JCRC President', 'GRASAG President'],

];
