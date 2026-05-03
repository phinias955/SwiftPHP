<?php

namespace Core\Middleware;

use Core\Security\Security;
use Core\Http\Request;
use Core\Http\Response;

class RateLimitMiddleware
{
    public function __construct(
        private Request $request,
        private Response $response,
        private int $max    = 60,
        private int $window = 60
    ) {}

    public function handle(): bool
    {
        $ip  = $this->request->ip();
        $key = 'global_' . $ip . '_' . $this->request->uri();

        if (!Security::rateLimit($key, $this->max, $this->window)) {
            Security::log('rate_limit_exceeded', ['uri' => $this->request->uri()]);
            $this->response->setStatus(429);
            $this->response->json([
                'error'       => 'Too many requests. Please wait and try again.',
                'retry_after' => $this->window,
            ], 429);
            return false;
        }

        return true;
    }
}
