<?php

return [
    'name'     => $_ENV['APP_NAME']     ?? 'SwiftPHP App',
    'env'      => $_ENV['APP_ENV']      ?? 'production',
    'debug'    => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url'      => $_ENV['APP_URL']      ?? 'http://localhost',
    'key'      => $_ENV['APP_KEY']      ?? '',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Africa/Dar_es_Salaam',
    'locale'   => $_ENV['APP_LOCALE']   ?? 'en',
];
