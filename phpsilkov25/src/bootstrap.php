<?php
declare(strict_types=1);
spl_autoload_register(function (string $class): void {
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $class)) return;
    foreach (['', 'Controllers/', 'Models/', 'Repositories/', 'Exceptions/'] as $directory) {
        $file = __DIR__ . '/' . $directory . $class . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
date_default_timezone_set('Europe/Kyiv');
function escape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
