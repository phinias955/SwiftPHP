<?php

namespace Core\Http;

use Core\Auth\Auth;

abstract class Controller
{
    public function __construct(
        protected Request $request,
        protected Response $response
    ) {}

    protected function view(string $template, array $data = []): void
    {
        $this->response->view($template, $data);
    }

    protected function json(mixed $data, int $status = 200): void
    {
        $this->response->json($data, $status);
    }

    protected function redirect(string $url): void
    {
        $this->response->redirect($url);
    }

    protected function validate(array $rules): array
    {
        return $this->request->validate($rules);
    }

    protected function auth(): ?array
    {
        return Auth::user();
    }

    protected function abort(int $code, string $message = ''): void
    {
        $this->response->abort($code, $message);
    }
}
