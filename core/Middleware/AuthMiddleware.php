<?php

namespace Core\Middleware;

use Core\Auth\Auth;
use Core\Http\Request;
use Core\Http\Response;

class AuthMiddleware
{
    public function __construct(
        private Request $request,
        private Response $response
    ) {}

    public function handle(): bool
    {
        if (!Auth::check()) {
            $this->response->redirect('/login');
            return false;
        }
        return true;
    }
}
