<?php

declare(strict_types=1);

return [

    'paths' => ['api/*', 'oauth/*'],

    'allowed_methods' => ['*'],

    /*
     * En desarrollo, "*" permite cualquier origen. En producción define
     * CORS_ALLOWED_ORIGINS con una lista separada por comas (sin espacios),
     * p. ej. "https://app.midominio.com,https://admin.midominio.com".
     */
    'allowed_origins' => array_filter(explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    /*
     * La API usa tokens Bearer, no cookies, así que no necesita credenciales
     * de navegador. Debe permanecer en false mientras allowed_origins pueda
     * ser "*".
     */
    'supports_credentials' => false,

];
