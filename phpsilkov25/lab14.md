# Лабораторна робота №14

**Виконав:** Сілков Нікіта, КН-25

**Тема:** MVC, маршрутизація та єдина точка входу.

## Завдання та виконання

Менеджер завдань з ЛР13 перенесено на MVC. Збережено підключення до MySQL через PDO, авторизацію, створення, виконання, видалення завдань та пагінацію по п’ять записів. Усі операції із завданнями враховують користувача із сесії.

- `public/index.php` запускає сесію, реєструє маршрути та викликає Router.
- `src/Router.php` зіставляє HTTP-метод і шлях з методом контролера.
- `src/Controllers` містить BaseController, TaskController та AuthController.
- `src/Models` містить Task, Database і TimestampableTrait; SQL-запити залишено в `src/Repositories/TaskRepository.php`.
- `views/tasks`, `views/auth` і `views/errors` містять шаблони сторінок. Спільна розмітка — `views/layouts/main.php`.
- CSS і завантажені зображення розміщено в `public`. Код і шаблони знаходяться поза коренем вебсервера.

## Запуск

Потрібен PHP 8.1+ з PDO MySQL, mbstring та MariaDB з XAMPP. Для наявної бази ЛР13 повторний імпорт не потрібний. Для нового встановлення створити базу `task_manager`, імпортувати `database.sql`, потім `lab13-migration.sql` (міграція розрахована на MariaDB).

У терміналі перейти до папки `phpsilkov25` та виконати:

```sh
php -S localhost:8000 -t public router.php
```

На macOS з XAMPP замість `php` можна використати `/Applications/XAMPP/xamppfiles/bin/php`. Відкрити `http://localhost:8000/login`. Навчальний користувач: `lab13_demo`, пароль: `Lab13-demo!`.

Параметри підключення задаються через DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD. Типово використовується локальна база `task_manager`, користувач root без пароля. Це параметри локального навчального середовища.

Для Apache коренем сайту має бути саме `phpsilkov25/public`; потрібні mod_rewrite та AllowOverride All. Правила містяться в `public/.htaccess`. Для вбудованого PHP-сервера використовується `router.php`, щоб невідомі адреси, зокрема з розширенням файла, теж оброблялися застосунком.

## Маршрути

| Метод | Адреса | Дія |
|---|---|---|
| GET | / | Список та пагінація |
| GET | /tasks/create | Форма створення |
| POST | /tasks/create | Перевірка та збереження |
| POST | /tasks/complete | Позначення виконання |
| POST | /tasks/delete | Видалення |
| GET, POST | /login | Форма та обробка входу |
| GET | /logout | Завершення сесії |

## Router::dispatch()

```php
    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? (rtrim($path, '/') ?: '/') : '/';
        $action = $this->routes[strtoupper($method)][$path] ?? null;
        if ($action === null) {
            (new BaseController())->error(404, 'Сторінку не знайдено');
            return;
        }
        [$controller, $handler] = $action;
        (new $controller())->$handler();
    }
```

## BaseController::render()

```php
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
```

## Скріншоти

### Структура проєкту у VS Code

![Структура MVC](lab14-images/structure.png)

### Список після входу

![Завдання користувача та пагінація](lab14-images/tasks.png)

### Невідомий маршрут — HTTP 404

![Сторінку не знайдено](lab14-images/404.png)

## Перевірка

Перевірено вхід і вихід, перенаправлення неавторизованого користувача, додавання шести тимчасових завдань, другу сторінку списку, виконання та видалення. Тимчасові записи після перевірки видалено. Порожня назва й неправильний CSRF-токен повертають 422. Спроба видалити чужий запис повертає 404 і не змінює його. HTML у назві виводиться як текст. Невідомі маршрути та прямі адреси файлів src/views повертають 404. Файли PHP перевірено на синтаксичні помилки.

## Відповіді на контрольні запитання

1. **Як розподілені обов’язки в MVC?** Model працює з даними та правилами предметної області, View формує HTML, Controller приймає запит, викликає модель або репозиторій та передає результат у шаблон.
2. **Навіщо Front Controller?** Єдина точка входу виконує спільний запуск сесії, підключення класів і маршрутизацію. Цей код не потрібно повторювати у кожній сторінці.
3. **Чому public відокремлено?** Браузер отримує доступ лише до точки входу та публічних ресурсів. Класи, шаблони й SQL-файли не можна завантажити прямим HTTP-запитом.
4. **Як Router визначає обробник?** Він відкидає query string через parse_url, нормалізує кінцевий слеш та шукає пару HTTP-метод/шлях у таблиці маршрутів. Тому /?page=2 потрапляє до того самого контролера, що й /. Якщо збігу немає, повертається 404.
5. **Для чого extract та буферизація?** extract з EXTR_SKIP перетворює передані дані на змінні шаблону без перезапису наявних. ob_start збирає HTML шаблону, ob_get_clean повертає його в змінну content, після чого підключається загальний layout. Виведені користувацькі значення окремо екрануються через htmlspecialchars.

[Умова роботи](https://surkovkostiantyn.github.io/nmk/programming/lab_14.html)
