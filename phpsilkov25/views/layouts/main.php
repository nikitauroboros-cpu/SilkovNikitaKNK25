<!DOCTYPE html>
<html lang="uk"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= escape($pageTitle ?? 'Task Manager') ?></title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body><header><h1>Task Manager</h1>
<?php if (isset($_SESSION['user_id'])): ?>
<p>Привіт, <?= escape($_SESSION['user_name']) ?>! <a href="/">Мої завдання</a> · <a href="/logout">Вийти</a></p>
<?php endif; ?></header><main><?= $content ?></main></body></html>
