<?php

return [
    'short_name' => 'ECIMS',
    'subtitle' => 'ระบบอัจฉริยะเพื่อความปลอดภัยในสถานศึกษา',
    'tp_apps_api_base' => env('TP_APPS_API_BASE', 'https://api.taweethapisek.ac.th/external'),
    'tp_apps_project_id' => env('TP_APPS_PROJECT_ID', '17D97E145B5D4C8B'),
    'tp_apps_portal_url' => env('TP_APPS_PORTAL_URL', 'https://apps.taweethapisek.ac.th'),
    'rust_bin_path' => env('SPATIAL_RISK_ENGINE_BIN', ''),
    'sensor_timeout_minutes' => (int) env('SAFETY_SENSOR_TIMEOUT_MINUTES', 5),
    'smoke_threshold' => (float) env('SAFETY_SMOKE_THRESHOLD', 400.0),
    'temperature_threshold' => (float) env('SAFETY_TEMPERATURE_THRESHOLD', 55.0),
    'hardware_api_token' => env('HARDWARE_API_TOKEN', ''),
];
