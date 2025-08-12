<?php

if (!defined('koinon_cms')) {
    die('no access!');
}

$SENTRY_DSN = $_ENV['SENTRY_DSN'];

if (isset($SENTRY_DSN)) {
    $STAGING_TRACE_SAMPLE_RATE = 1.0;
    $PRODUCTION_TRACE_SAMPLE_RATE = 0.1;

    $environment = (isset($_ENV['DEBUG']) && $_ENV['DEBUG'] === 'true') ? 'staging' : 'production';

    \Sentry\init([
        'dsn' => $SENTRY_DSN,
        'environment' => $_ENV['APP_NAME'],
        'traces_sample_rate' => (
            $environment === 'staging'
                ? $STAGING_TRACE_SAMPLE_RATE
                : $PRODUCTION_TRACE_SAMPLE_RATE
        ),
        'profiles_sample_rate' => (
            $environment === 'staging'
                ? $STAGING_TRACE_SAMPLE_RATE
                : $PRODUCTION_TRACE_SAMPLE_RATE
        ),
    ]);
    require_once __DIR__ . '/sentry_performance.php';
} else {
    error_log("No Sentry DSN is set", 3, $config['error_log']);
}
