<?php

return [

    /*
    | Default values for system settings. Admins override these from the
    | Settings screen; overrides live in the `system_settings` table.
    */
    'defaults' => [
        'brand.name' => env('CHAPDE_BRAND_NAME', 'ChapDe'),
        'brand.name_bn' => 'চাপদে',
        'brand.tagline' => 'ব্যাডমিন্টন ক্লাব, এক অ্যাপে',
        'brand.logo' => null,
        'brand.logo_version' => 1,
        'club.match_fee' => '30.00',
        'club.day_fee' => '0.00', // 0 = daily fee option off
        'club.qualified_min_matches' => 5,
        'registration.open' => true,
        'maintenance.enabled' => false,
        'maintenance.message' => '',
        'scoring.points_per_game' => 21,
        'scoring.best_of' => 1,
        'scoring.deuce' => true,
        'scoring.margin' => 2,
        'scoring.max_points' => 30,
        'scoring.shutout_points' => 15,
        'scoring.serve_mode' => 'side_out', // side_out (service over) | rally (BWF)
        'scoring.first_hand_single' => true,
        'scoring.last_point' => 0, // e.g. 14: at 14–14 the side that reached 14 first drops to 13
        'queue.notice_minutes' => 0,
    ],

    // Where live score snapshots are written (served statically from public/feed).
    'feed_dir' => env('CHAPDE_FEED_DIR'),

    // Rented copies: set these three in .env. Leave empty on your own install (no limits).
    'license' => [
        'url' => env('CHAPDE_LICENSE_URL'),
        'key' => env('CHAPDE_LICENSE_KEY'),
        'secret' => env('CHAPDE_LICENSE_SECRET'),
    ],

    // Login security
    'pin' => [
        'max_attempts' => 5,
        'lockout_minutes' => 15,
        'lockouts_before_admin_unlock' => 3,
        'remember_days' => 90,
    ],

    /*
    | Granular permissions an Admin can grant to individual Managers.
    | Labels are in lang/bn/permissions.php (editable from the Texts screen).
    */
    'permissions' => [
        'members' => ['member.approve', 'member.reset_pin'],
        'match' => ['booking.manage', 'queue.edit', 'match.team_override', 'match.start', 'match.complete'],
        'score' => ['score.edit', 'score.correct_completed'],
        'money' => ['payment.collect', 'topup.verify'],
        'tournament' => ['tournament.manage'],
        'finance' => ['finance.view', 'finance.manage'],
        'operations' => ['inventory.manage', 'maintenance.manage', 'notice.manage'],
        'reports' => ['report.export'],
    ],

    // Never grantable to managers – Admin role only.
    'admin_only' => [
        'freeplay.approve', 'refund.approve', 'wallet.adjust', 'permission.manage', 'settings.manage',
    ],
];
