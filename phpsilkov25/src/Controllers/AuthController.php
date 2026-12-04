<?php
declare(strict_types=1);
class AuthController extends BaseController
{
    public function showLogin(): void { $this->login(); }
    public function login(): void
    {
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    try {
        $stmt = Database::connect()->prepare('SELECT id, username, password FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['is_logged_in'] = true;
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['username'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $this->redirect('/');
        }
        $error = 'Невірний логін або пароль!';
    } catch (PDOException $exception) {
        error_log((string) $exception);
        http_response_code(503);
        $error = 'База даних тимчасово недоступна.';
    }
}

        $this->render('auth/login', compact('error', 'username'));
    }
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        $this->redirect('/login');
    }
}
