<?php

return [
    'node_binary' => env('BROWSERSHOT_NODE_BINARY', 'node'),
    'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),
    'node_module_path' => env('BROWSERSHOT_NODE_MODULE_PATH', base_path('node_modules')),
    'timeout' => (int) env('BROWSERSHOT_TIMEOUT', 60),
    'charts_timeout' => (int) env('BROWSERSHOT_CHARTS_TIMEOUT', 15000),
];
