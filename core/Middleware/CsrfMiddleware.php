<?php

namespace Core\Middleware;

use Core\Security\Security;
use Core\Http\Request;
use Core\Http\Response;

class CsrfMiddleware
{
    private array $exclude = [
        '/callback/mpesa',   '/callback/tigo',
        '/callback/airtel',  '/callback/halotel',
        '/callback/selcom',  '/callback/azampay',
        '/callback/crdb',    '/callback/nmb',
        '/callback/stanbic', '/callback/dtb',
    ];

    public function __construct(
        private Request $request,
        private Response $response
    ) {}

    public function handle(): bool
    {
        if ($this->request->method() === 'GET') return true;

        $uri = $this->request->uri();
        foreach ($this->exclude as $path) {
            if (str_starts_with($uri, $path)) return true;
        }

        if (!Security::verifyCsrf()) {
            Security::log('csrf_failure', ['uri' => $uri]);
            $this->response->abort(403, 'Invalid or expired CSRF token.');
            return false;
        }

        return true;
    }
}
