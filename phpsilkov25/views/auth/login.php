
    <a href="/">На головну</a>
    <h1>Вхід</h1>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form action="/login" method="POST">
        <label for="username">Логін</label>
        <input type="text" id="username" name="username" autocomplete="username" value="<?= htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password" autocomplete="current-password">
        <button type="submit">Увійти</button>
    </form>
