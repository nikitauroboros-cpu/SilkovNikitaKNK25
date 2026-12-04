<?php
declare(strict_types=1);
class BaseController
{
    protected function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require __DIR__ . '/../../views/' . $view . '.php';
            $content = ob_get_clean();
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
        require __DIR__ . '/../../views/layouts/main.php';
    }
    protected function redirect(string $path): never
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//') || preg_match('/[\r\n]/', $path)) {
            throw new InvalidArgumentException('Некоректна адреса перенаправлення.');
        }
        header('Location: ' . $path, true, 303);
        exit;
    }
    protected function requireAuth(): int
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id) || $id < 1 || !isset($_SESSION['csrf_token'])) $this->redirect('/login');
        return $id;
    }
    protected function checkCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            throw new ValidationException(['Оновіть сторінку та повторіть дію.']);
        }
    }
    public function error(int $code, string $message): void
    {
        http_response_code($code);
        $this->render('errors/error', ['pageTitle' => (string) $code, 'code' => $code, 'message' => $message]);
    }
}
