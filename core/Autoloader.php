<?php

namespace Core;

class Autoloader
{
    public static function register(): void
    {
        spl_autoload_register(function (string $class) {
            // Namespace map
            $map = [
                'Core\\'  => ROOT_PATH . '/core/',
                'App\\'   => ROOT_PATH . '/app/',
            ];

            foreach ($map as $prefix => $base) {
                if (str_starts_with($class, $prefix)) {
                    $relative = substr($class, strlen($prefix));
                    $file     = $base . str_replace('\\', '/', $relative) . '.php';
                    if (file_exists($file)) {
                        require_once $file;
                        return;
                    }
                }
            }
        });
    }
}
