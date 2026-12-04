
    <a href="/">Повернутись до списку</a>
    <h1>Створити завдання</h1>
    <p><a href="/tasks/create">Збереження</a> · <a href="/tasks/create?demo=1">Перевірка POST</a> · <a href="/tasks/create?method=GET">Перевірка GET</a></p>
    <?php if ($isDemo): ?>
        <p>Перевірка <?= escape($method) ?>: дані виводяться через var_dump(), без збереження.</p>
    <?php endif; ?>
    <?php if ($saved && $avatarPath !== null): ?>
        <p>Завдання та зображення збережено: <a href="<?= escape($avatarPath) ?>"><?= escape($avatarPath) ?></a></p>
        <img src="<?= escape($avatarPath) ?>" alt="Завантажене зображення" width="120">
    <?php endif; ?>
    <?php if ($dump !== ''): ?>
        <pre><?= escape($dump) ?></pre>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert-danger" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form action="<?= $method === 'GET' ? '/tasks/create' : ($isDemo ? '/tasks/create?demo=1' : '/tasks/create') ?>" method="<?= escape($method) ?>" enctype="multipart/form-data">
        <?php if ($method === 'POST'): ?>
            <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
        <?php endif; ?>
        <?php if ($method === 'GET'): ?>
            <input type="hidden" name="method" value="GET">
        <?php endif; ?>
        <label for="title">Назва завдання</label>
        <input type="text" id="title" name="title" value="<?= escape($title) ?>">
        <label for="deadline">Дедлайн (необов’язково)</label>
        <input type="date" id="deadline" name="deadline" value="<?= escape($deadline) ?>">
        <label for="description">Опис завдання</label>
        <textarea id="description" name="description" rows="4"><?= escape($description) ?></textarea>
        <label for="priority">Пріоритет</label>
        <select id="priority" name="priority">
            <option value="">Оберіть пріоритет</option>
            <?php foreach (['Low', 'Medium', 'High'] as $option): ?>
                <option value="<?= $option ?>" <?= $priority === $option ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($method === 'POST'): ?>
            <label for="avatar">Зображення (JPG/PNG, до 2 МБ, необов’язково)</label>
            <input type="file" id="avatar" name="avatar" accept="image/png,image/jpeg">
        <?php endif; ?>
        <button type="submit">Зберегти</button>
    </form>
