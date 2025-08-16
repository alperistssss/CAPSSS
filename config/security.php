<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Security Headers Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains security-related configuration options including
    | HTTP security headers, CORS settings, and other security measures.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | HTTP Security Headers
    |--------------------------------------------------------------------------
    |
    | Configure various HTTP security headers to protect against common
    | web vulnerabilities and attacks.
    |
    */

    'headers' => [
        'hsts' => [
            'enabled' => env('SECURITY_HSTS_ENABLED', true),
            'max_age' => env('SECURITY_HSTS_MAX_AGE', 31536000), // 1 year
            'include_subdomains' => env('SECURITY_HSTS_INCLUDE_SUBDOMAINS', true),
            'preload' => env('SECURITY_HSTS_PRELOAD', true),
        ],

        'csp' => [
            'enabled' => env('SECURITY_CSP_ENABLED', true),
            'default_src' => ["'self'"],
            'script_src' => ["'self'", "'unsafe-inline'", "'unsafe-eval'"],
            'style_src' => ["'self'", "'unsafe-inline'", "https://cdn.jsdelivr.net"],
            'img_src' => ["'self'", "data:", "https:"],
            'font_src' => ["'self'", "https://cdn.jsdelivr.net"],
            'connect_src' => ["'self'"],
            'frame_src' => ["'none'"],
            'object_src' => ["'none'"],
            'base_uri' => ["'self'"],
            'form_action' => ["'self'"],
        ],

        'x_frame_options' => env('SECURITY_X_FRAME_OPTIONS', 'DENY'),
        'x_content_type_options' => env('SECURITY_X_CONTENT_TYPE_OPTIONS', 'nosniff'),
        'x_xss_protection' => env('SECURITY_X_XSS_PROTECTION', '1; mode=block'),
        'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'permissions_policy' => env('SECURITY_PERMISSIONS_POLICY', 'geolocation=(), microphone=(), camera=()'),
    ],

    /*
    |--------------------------------------------------------------------------
    | CORS Configuration
    |--------------------------------------------------------------------------
    |
    | Configure Cross-Origin Resource Sharing settings for API endpoints.
    |
    */

    'cors' => [
        'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', 'https://localhost')),
        'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With', 'Accept'],
        'exposed_headers' => [],
        'max_age' => 86400, // 24 hours
        'supports_credentials' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Configuration
    |--------------------------------------------------------------------------
    |
    | Configure rate limiting for various endpoints to prevent abuse.
    |
    */

    'rate_limiting' => [
        'login' => [
            'max_attempts' => env('RATE_LIMIT_LOGIN', 5),
            'decay_minutes' => 15,
        ],
        'api' => [
            'max_attempts' => env('RATE_LIMIT_API', 60),
            'decay_minutes' => 1,
        ],
        'password_reset' => [
            'max_attempts' => 3,
            'decay_minutes' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Security Configuration
    |--------------------------------------------------------------------------
    |
    | Configure session security settings to prevent session hijacking.
    |
    */

    'session' => [
        'secure' => env('SESSION_SECURE_COOKIE', true),
        'http_only' => env('SESSION_HTTP_ONLY', true),
        'same_site' => env('SESSION_SAME_SITE', 'strict'),
        'lifetime' => env('SESSION_LIFETIME', 120),
        'expire_on_close' => true,
        'encrypt' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Security Configuration
    |--------------------------------------------------------------------------
    |
    | Configure password hashing and validation requirements.
    |
    */

    'password' => [
        'min_length' => 12,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_numbers' => true,
        'require_symbols' => true,
        'hash_driver' => 'bcrypt',
        'bcrypt_rounds' => 12,
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Security Configuration
    |--------------------------------------------------------------------------
    |
    | Configure file upload restrictions and validation.
    |
    */

    'file_upload' => [
        'max_size' => env('MAX_FILE_SIZE', 10485760), // 10MB
        'allowed_types' => explode(',', env('ALLOWED_FILE_TYPES', 'jpg,jpeg,png,pdf,doc,docx,xls,xlsx')),
        'scan_uploads' => env('SCAN_FILE_UPLOADS', true),
        'quarantine_suspicious' => env('QUARANTINE_SUSPICIOUS_FILES', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Logging Configuration
    |--------------------------------------------------------------------------
    |
    | Configure comprehensive audit logging for security events.
    |
    */

    'audit_logging' => [
        'enabled' => env('AUDIT_LOGGING_ENABLED', true),
        'log_level' => env('AUDIT_LOG_LEVEL', 'info'),
        'log_events' => [
            'authentication',
            'authorization',
            'data_access',
            'data_modification',
            'admin_actions',
            'security_events',
        ],
        'retention_days' => env('AUDIT_LOG_RETENTION_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | Encryption Configuration
    |--------------------------------------------------------------------------
    |
    | Configure encryption settings for sensitive data.
    |
    */

    'encryption' => [
        'algorithm' => 'AES-256-CBC',
        'key_length' => 32,
        'cipher' => 'AES-256-CBC',
        'hmac_algorithm' => 'sha256',
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication Configuration
    |--------------------------------------------------------------------------
    |
    | Configure 2FA settings for enhanced security.
    |
    */

    'two_factor' => [
        'enabled' => env('TWO_FACTOR_ENABLED', true),
        'required_for_admin' => true,
        'required_for_staff' => false,
        'issuer' => env('APP_NAME', 'Unick Enterprises'),
        'algorithm' => 'sha1',
        'digits' => 6,
        'period' => 30,
    ],

];