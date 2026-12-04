<?php
declare(strict_types=1);
class TaskController extends BaseController
{
    public function index(): void
    {
        $userId = $this->requireAuth();
        $repo = new TaskRepository(Database::connect());
        $perPage = 5;
        $page = max(1, filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1);
        $totalTasks = $repo->countByUser($userId);
        $totalPages = max(1, (int) ceil($totalTasks / $perPage));
        $page = min($page, $totalPages);
        $tasks = $repo->findAllByUser($userId, $page, $perPage);
        $completedCount = $repo->countCompletedByUser($userId);
        $overdueCount = $repo->countOverdueByUser($userId);
        $feedback = $_SESSION['feedback'] ?? null;
        unset($_SESSION['feedback']);
        $formErrors = [];
        $this->render('tasks/index', compact('page', 'totalPages', 'totalTasks', 'tasks', 'completedCount', 'overdueCount', 'feedback', 'formErrors'));
    }
    public function create(): void { $this->form(); }
    public function store(): void { $this->form(); }
    private function form(): void
    {
        $userId = $this->requireAuth();
$title = '';
$description = '';
$priority = '';
$deadline = '';
$errors = [];
$method = ($_GET['method'] ?? '') === 'GET' ? 'GET' : 'POST';
$isDemo = isset($_GET['demo']) || $method === 'GET';
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST' || ($method === 'GET' && isset($_GET['title']));
$dump = '';
$avatarPath = null;
$saved = false;
if ($submitted) {
    $input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
    foreach (['title', 'description', 'priority', 'deadline'] as $field) {
        if (isset($input[$field]) && !is_string($input[$field])) {
            $errors[] = 'Некоректний формат поля ' . $field;
        }
    }
    $title = trim(is_string($input['title'] ?? null) ? $input['title'] : '');
    $description = trim(is_string($input['description'] ?? null) ? $input['description'] : '');
    $priority = trim(is_string($input['priority'] ?? null) ? $input['priority'] : '');
    $deadline = trim(is_string($input['deadline'] ?? null) ? $input['deadline'] : '');
    if ($deadline !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $deadline);
        if (!$date || $date->format('Y-m-d') !== $deadline) {
            $errors[] = 'Вкажіть коректну дату дедлайну.';
        }
    }
    if ($title === '') {
        $errors[] = 'Назва є обов’язковою.';
    }
    if ($title !== '' && mb_strlen($title, 'UTF-8') < 3) {
        $errors[] = 'Назва завдання повинна містити щонайменше 3 символи.';
    }
    if ($description === '') {
        $errors[] = 'Опис є обов’язковим.';
    }
    if (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
        $errors[] = 'Оберіть пріоритет Low, Medium або High.';
    }
    $token = $_POST['csrf_token'] ?? '';
    $validToken = is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$validToken) {
        $errors[] = 'Оновіть сторінку та повторіть дію.';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken && ($errors === [] || $isDemo)) {
        require __DIR__ . '/../Support/upload.php';
        ob_start();
        var_dump($_FILES);
        $dump = ob_get_clean();
    }
    if ($isDemo) {
        ob_start();
        echo "\$_POST:\n";
        var_dump($_POST);
        echo "\n\$_GET:\n";
        var_dump($_GET);
        $dump = ob_get_clean() . "\n\$_FILES:\n" . $dump;
    } elseif (empty($errors)) {
        try {
            $repo = new TaskRepository(Database::connect());
            $repo->add($title, $userId, $deadline ?: null, $description, $priority, $avatarPath);
        } catch (ValidationException $error) {
            $errors = array_merge($errors, $error->getErrors());
        } catch (Throwable $error) {
            $errors[] = 'Не вдалося зберегти завдання. Перевірте підключення до бази даних.';
        }
        if (!empty($errors) && $avatarPath !== null) {
            unlink(__DIR__ . '/../../public/' . $avatarPath);
            $avatarPath = null;
        }
        $saved = empty($errors);
        if ($saved && $avatarPath === null) {
            $this->redirect('/?created=1');
        }
    }
}

        if ($errors !== []) http_response_code(422);
        $this->render('tasks/create', compact('title','description','priority','deadline','errors','method','isDemo','dump','saved','avatarPath'));
    }
    public function complete(): void { $this->change('complete'); }
    public function delete(): void { $this->change('delete'); }
    private function change(string $action): void
    {
        $userId = $this->requireAuth();
        $this->checkCsrf();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) throw new ValidationException(['Некоректний номер завдання.']);
        $repo = new TaskRepository(Database::connect());
        $repo->$action($id, $userId);
        $_SESSION['feedback'] = $action === 'complete' ? 'Статус завдання оновлено!' : 'Завдання видалено!';
        $page = max(1, filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1);
        $this->redirect('/?page=' . $page);
    }
}
