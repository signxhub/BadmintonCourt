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
        // Product site (HQ mode). Editable in the developer panel → সাইট.
        'site.name' => 'চাপদে',
        'site.tagline' => 'ব্যাডমিন্টন কোর্ট ম্যানেজমেন্ট অ্যাপ',
        'site.demo_url' => '/demo',
        'site.demo_phone' => '01901234567',
        'site.demo_pin' => '334455',
        'site.whatsapp' => '',
        'site.email' => '',
        'site.facebook' => 'https://facebook.com/7bytesdigital',
        // Meta (Facebook / Instagram) Pixel on the product site – developer panel → সাইট.
        'site.meta_enabled' => false,
        'site.meta_pixel_id' => '',
        'site.meta_capi_token' => '', // Conversions API access token (server-side events)
        'site.meta_test_code' => '',  // Events Manager → Test events code, while testing
        'site.meta_domain_verify' => '', // Business Settings → Domains → meta-tag code
        // How buyers pay for an order (shown on the order form).
        'site.pay_bkash' => '',
        'site.pay_nagad' => '',
        'site.bangla_qr' => null,
        'site.plans' => [
            ['key' => 'starter', 'name' => 'ট্রায়াল', 'price' => 249, 'months' => 0, 'days' => 7, 'per' => '৭ দিন', 'note' => 'পরে বাকি টাকা দিয়ে আপগ্রেড', 'popular' => false, 'first_only' => true],
            ['key' => 'monthly', 'name' => '১ মাস', 'price' => 499, 'months' => 1, 'per' => 'মাস', 'note' => 'যেকোনো সময় আপগ্রেড', 'popular' => false],
            ['key' => 'quarter', 'name' => '৩ মাস', 'price' => 989, 'months' => 3, 'per' => '৩ মাস', 'note' => '৫০৮ টাকা সাশ্রয়', 'popular' => true],
        ],
    ],

    // The public demo club folder: browsable, but only the court console saves.
    'demo_club' => env('CHAPDE_DEMO_CLUB', 'demo'),

    // Where live score snapshots are written (served statically from public/feed).
    'feed_dir' => env('CHAPDE_FEED_DIR'),

    // HQ mode: the site root becomes the product's own site (marketing, orders,
    // developer panel) with its own tables (prefix below), and the original
    // install's data is served as the club at /{hq_club}.
    'hq' => (bool) env('CHAPDE_HQ', false),
    'landlord_prefix' => env('CHAPDE_LANDLORD_PREFIX', ''),
    'hq_club' => env('CHAPDE_HQ_CLUB', 'chaapde'),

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
