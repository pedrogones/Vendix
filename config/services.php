<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'bluesoft' => [
        'token' => env('BLUESOFT_API_TOKEN'),
        'user_agent' => env('BLUESOFT_USER_AGENT'),
        'url' => env('BLUESOFT_API_URL', 'https://cosmos.bluesoft.com.br/api'),
    ],

    'product_lookup_gemini' => [
        'api_key' => env('GEMINI_PRODUCT_LOOKUP_API_KEY'),
        'model' => env('GEMINI_PRODUCT_LOOKUP_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'chatbot' => [
        'rate_limit_per_minute' => env('CHATBOT_RATE_LIMIT_PER_MINUTE', 30),
        'order_status_rate_limit_per_minute' => env('CHATBOT_ORDER_STATUS_RATE_LIMIT_PER_MINUTE', 20),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
        'temperature' => env('GEMINI_TEMPERATURE', 0.2),
        'max_output_tokens' => env('GEMINI_MAX_OUTPUT_TOKENS', 350),
        'log_channel' => env('GEMINI_LOG_CHANNEL', 'gemini'),
        // Prompt/response completos desligados por padrão (retenção do canal: GEMINI_LOG_DAYS).
        'log_prompt' => env('GEMINI_LOG_PROMPT', false),
        'log_response' => env('GEMINI_LOG_RESPONSE', false),
    ],

    'storefront_theme' => [
        'api_key' => env('GEMINI_THEME_API_KEY'),
        'model' => env('GEMINI_THEME_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'store_assistant' => [
        'api_key' => env('GEMINI_ASSISTANT_API_KEY'),
        'model' => env('GEMINI_ASSISTANT_MODEL', 'gemini-3.5-flash-lite'),
        'stores' => array_values(array_filter(array_map('trim', explode(',', (string) env('VENDIX_ASSISTANT_STORES', ''))))),
    ],

    'story_image' => [
        'provider' => env('STORY_IMAGE_PROVIDER', 'gemini'),
        'model' => env('GEMINI_STORY_IMAGE_MODEL', 'gemini-2.5-flash-image'),
        'openai_key' => env('OPENAI_API_KEY'),
        'openai_model' => env('OPENAI_STORY_IMAGE_MODEL', 'gpt-image-2.5-sunburst'),
    ],

    'storefront_agent' => [
        'api_key' => env('GEMINI_STOREFRONT_API_KEY'),
        'model' => env('GEMINI_STOREFRONT_MODEL', 'gemini-3.5-flash-lite'),
        'per_session_per_minute' => (int) env('VENDIX_STOREFRONT_AGENT_SESSION_PER_MINUTE', 20),
        'per_store_per_minute' => (int) env('VENDIX_STOREFRONT_AGENT_STORE_PER_MINUTE', 60),
    ],

];
