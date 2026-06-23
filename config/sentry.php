<?php

return [

    'dsn' => env('SENTRY_LARAVEL_DSN'),

    'release' => env('SENTRY_RELEASE', env('APP_VERSION', '1.0.0')),

    'environment' => env('APP_ENV'),

    'traces_sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', 0.1),

    'profiles_sample_rate' => (float) env('SENTRY_PROFILES_SAMPLE_RATE', 0.1),

    'breadcrumbs' => [
        'logs' => true,
        'log_level' => 'debug',
        'sql_queries' => true,
        'sql_bindings' => true,
        'queue_info' => true,
        'command_info' => true,
    ],

    'integrations' => [],

    'before_send' => function (\Sentry\Event $event): ?\Sentry\Event {
        return $event;
    },

    'ignore_exceptions' => [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Validation\ValidationException::class,
        \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
    ],

    'user_attributes' => [
        'ip_address' => true,
        'email' => true,
        'username' => true,
    ],

    'send_default_pii' => false,

    'max_request_body_size' => 'medium',

    'stack_trace' => [
        'context_line_count' => 3,
    ],
];