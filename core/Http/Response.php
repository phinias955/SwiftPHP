<?php

namespace Core\Http;

class Response
{
    private int $status = 200;

    public function setStatus(int $code): static
    {
        $this->status = $code;
        http_response_code($code);
        return $this;
    }

    public function redirect(string $url, int $code = 302): void
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $url = \url(ltrim($url, '/'));
        }
        http_response_code($code);
        header("Location: $url");
        exit;
    }

    public function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public function view(string $template, array $data = []): void
    {
        extract($data);
        $file = VIEW_PATH . '/' . $template . '.php';
        if (!file_exists($file)) {
            $this->abort(404, "View [$template] not found.");
        }

        // Wrap in layout if layout.php exists
        $layout = VIEW_PATH . '/layouts/main.php';
        if (file_exists($layout)) {
            ob_start();
            include $file;
            $content = ob_get_clean();
            include $layout;
        } else {
            include $file;
        }
    }

    public function abort(int $code, string $message = ''): void
    {
        http_response_code($code);
        echo '<h1>Error ' . $code . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
        exit;
    }

    public function header(string $key, string $value): static
    {
        header("$key: $value");
        return $this;
    }

    public function download(string $filePath, string $name = ''): void
    {
        if (!file_exists($filePath)) {
            $this->abort(404, 'File not found.');
        }
        $name = $name ?: basename($filePath);
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=\"$name\"");
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }
}
