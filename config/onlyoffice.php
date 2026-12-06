<?php

return [
    /*
    |--------------------------------------------------------------------------
    | ONLYOFFICE Docs Integration
    |--------------------------------------------------------------------------
    |
    | When enabled, draft previews embed the self-hosted ONLYOFFICE Docs editor
    | so authorized officers can edit, print, and download .docx drafts locally.
    | When disabled, previews fall back to the built-in HTML preview + .docx
    | download.
    |
    */

    'enabled' => (bool) env('ONLYOFFICE_ENABLED', false),

    // Browser-reachable URL of the ONLYOFFICE Document Server (loads api.js).
    'document_server_url' => rtrim((string) env('ONLYOFFICE_URL', 'http://localhost:8082'), '/'),

    // Base URL the ONLYOFFICE container uses to reach this Laravel app.
    // On Docker Desktop (Windows/macOS), http://host.docker.internal:8000
    // reaches `php artisan serve` running on the host.
    'internal_app_url' => rtrim((string) env('ONLYOFFICE_INTERNAL_APP_URL', 'http://host.docker.internal:8000'), '/'),

    // Shared HMAC-SHA256 secret matching JWT_SECRET in docker-compose.onlyoffice.yml.
    'jwt_secret' => (string) env('ONLYOFFICE_JWT_SECRET', ''),

    'jwt_header' => (string) env('ONLYOFFICE_JWT_HEADER', 'Authorization'),

    'callback_timeout' => (int) env('ONLYOFFICE_CALLBACK_TIMEOUT', 15),
];
