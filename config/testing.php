<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Test Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration settings specifically for testing.
    | These settings override the main application configuration when
    | running tests.
    |
    */

    'test_settings' => [
        // Database settings for testing
        'database' => [
            'connection' => 'sqlite',
            'database' => ':memory:',
        ],

        // API settings for testing
        'api_keys' => [
            'newsapi' => 'test-newsapi-key',
            'guardian' => 'test-guardian-key',
            'nytimes' => 'test-nytimes-key',
        ],

        // Mock settings
        'mock_external_apis' => true,
        'mock_http_responses' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Test Data Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for test data generation and management.
    |
    */

    'test_data' => [
        'default_news_count' => 5,
        'default_user_count' => 1,
        'test_categories' => ['technology', 'sports', 'business', 'health', 'general'],
        'test_sources' => ['NewsAPI', 'The Guardian', 'New York Times'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Test Performance Settings
    |--------------------------------------------------------------------------
    |
    | Settings to optimize test performance.
    |
    */

    'performance' => [
        'use_database_transactions' => true,
        'disable_events' => true,
        'disable_notifications' => true,
        'cache_drivers' => 'array',
    ],
];
