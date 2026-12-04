<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
session_start();
$router = new Router();
$router->get('/', [TaskController::class, 'index']);
$router->get('/tasks/create', [TaskController::class, 'create']);
$router->post('/tasks/create', [TaskController::class, 'store']);
$router->post('/tasks/complete', [TaskController::class, 'complete']);
$router->post('/tasks/delete', [TaskController::class, 'delete']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/logout', [AuthController::class, 'logout']);
try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (ValidationException $exception) {
    (new BaseController())->error(422, implode(' ', $exception->getErrors()));
} catch (TaskNotFoundException $exception) {
    (new BaseController())->error(404, $exception->getMessage());
} catch (Throwable $exception) {
    error_log((string) $exception);
    (new BaseController())->error(503, 'Сервіс тимчасово недоступний. Перевірте підключення до бази даних.');
}
