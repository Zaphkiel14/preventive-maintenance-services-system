<?php

return [

    // API tokens only: there is no single-page app, so no domain gets cookie authentication and there is no
    // /sanctum/csrf-cookie route. Anything not set here keeps the package default.
    'stateful' => [],

    // Empty on purpose: a signed-in browser session must never pass as an API token.
    'guard' => [],

    'routes' => false,

    // Integration tokens do not expire. Cut one off with pmss:revoke-api-token.
    'expiration' => null,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

];
