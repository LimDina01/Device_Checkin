<?php

return [
    // Bot token from @BotFather. Used only to verify Telegram initData (no outbound calls).
    'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN'),

    // How old (seconds) Telegram initData may be before we reject it.
    'init_data_max_age' => (int) env('TELEGRAM_INIT_DATA_MAX_AGE', 86400),

    // Comma separated CIDRs that count as "office network". Requests from
    // anywhere else get "please connect to office Wi-Fi".
    'office_cidrs' => array_values(array_filter(array_map('trim', explode(',', (string) env('OFFICE_CIDRS', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'))))),

    // Timezone used when showing dates on the admin page.
    'display_timezone' => env('DISPLAY_TIMEZONE', 'Asia/Phnom_Penh'),

    // Pairing codes for devices without Telegram (laptops etc.).
    'pairing_code_ttl_minutes' => (int) env('PAIRING_CODE_TTL_MINUTES', 15),

    // Keep the Mini App simple by default: hide "Get a code" and "Change my name/department" unless enabled.
    'allow_pairing_code' => filter_var(env('MINIAPP_ALLOW_PAIRING', false), FILTER_VALIDATE_BOOL),
    'allow_profile_edit' => filter_var(env('MINIAPP_ALLOW_EDIT', false), FILTER_VALIDATE_BOOL),

    // Order in which MAC lookup sources are tried.
    'lookup_drivers' => array_values(array_filter(array_map('trim', explode(',', (string) env('MAC_LOOKUP_DRIVERS', 'meraki,ruijie'))))),

    'meraki' => [
        'api_key' => env('MERAKI_API_KEY'),
        'base_url' => env('MERAKI_BASE_URL', 'https://api.meraki.com/api/v1'),
        // One or more Meraki network IDs (Dashboard > Network-wide), comma separated.
        'network_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('MERAKI_NETWORK_IDS', ''))))),
        // How far back (seconds) to look for the client in Meraki.
        'timespan' => (int) env('MERAKI_TIMESPAN', 3600),
        // meraki:sync-clients copies clients seen in the last N seconds (runs every minute).
        'sync_timespan' => (int) env('MERAKI_SYNC_TIMESPAN', 300),
        // Whether the 1-minute scheduled sync runs automatically (can also be toggled in /admin).
        'auto_sync' => filter_var(env('MERAKI_AUTO_SYNC', true), FILTER_VALIDATE_BOOL),
        // A check-in trusts the local copy if it was synced within N seconds; otherwise it asks Meraki live.
        'cache_max_age' => (int) env('MERAKI_CACHE_MAX_AGE', 180),
        // Write "Owner name (@username)" as the client name in Meraki.
        'write_names' => filter_var(env('MERAKI_WRITE_NAMES', true), FILTER_VALIDATE_BOOL),
        'timeout' => (int) env('MERAKI_TIMEOUT', 8),
    ],

    'ruijie' => [
        // Not wired up yet: depends on how the RG-AP840-L APs are managed
        // (Ruijie Cloud API, on-site controller/EG gateway, or standalone).
        'enabled' => filter_var(env('RUIJIE_ENABLED', false), FILTER_VALIDATE_BOOL),
    ],

    // Guest Wi-Fi behavioral monitoring (admin portal only).
    'guest_ssids' => array_values(array_filter(array_map('trim', explode(',', (string) env('GUEST_SSIDS', 'CBVH-Guest'))))),
    'guest_aps' => array_values(array_filter(array_map('trim', explode(',', (string) env('GUEST_APS', implode(',', [
        'CBVH-PP-GF-AP01', 'CBVH-PP-GF-AP02', 'CBVH-PP-GF-AP03', 'CBVH-PP-GF-AP04', 'CBVH-PP-GF-AP05',
        'CBVH-PP-MF-AP01', 'CBVH-PP-MF-AP02',
        'CBVH-PP-F1-AP01', 'CBVH-PP-F1-AP02', 'CBVH-PP-F1-AP03', 'CBVH-PP-F1-AP04',
        'CBVH-PP-F2-AP01', 'CBVH-PP-F2-AP02', 'CBVH-PP-F2-AP03', 'CBVH-PP-F2-AP04',
        'CBVH-PP-F3-AP01', 'CBVH-PP-F3-AP02', 'CBVH-PP-F3-AP03', 'CBVH-PP-F3-AP04', 'CBVH-PP-F3-AP05',
        'CBVH-PP-F4-AP01', 'CBVH-PP-F4-AP02', 'CBVH-PP-F4-AP03', 'CBVH-PP-F4-AP04',
        'CBVH-PP-F5-AP01', 'CBVH-PP-F5-AP02', 'CBVH-PP-F5-AP04', 'CBVH-PP-F5-AP05',
        'CBVH-PP-F6-AP03', 'CBVH-PP-F6-AP04',
        'CBVH-PP-OUT-01',
    ])))))),
    'guest_session_gap_minutes' => (int) env('GUEST_SESSION_GAP_MINUTES', 10),
    'guest_suspect_consecutive_days' => (int) env('GUEST_SUSPECT_CONSECUTIVE_DAYS', 6),
    'guest_suspect_daily_connections' => (int) env('GUEST_SUSPECT_DAILY_CONNECTIONS', 6),
    'guest_suspect_3d_minutes' => (int) env('GUEST_SUSPECT_3D_MINUTES', 540),
];
