
        <h2>Мої завдання</h2>
        <p><a href="/tasks/create">Додати нове завдання</a></p>
        <?php if (($_GET['created'] ?? '') === '1'): ?>
            <p>Завдання збережено.</p>
        <?php endif; ?>
        <p class="stats">Всього: <?= $totalTasks ?> |
            Виконано: <?= $completedCount ?> |
            Прострочено: <?= $overdueCount ?></p>
        <?php if ($feedback): ?>
            <p class="alert-success" role="status"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($formErrors): ?>
            <div class="alert-error" role="alert"><strong>Виявлено помилки:</strong><ul>
                <?php foreach ($formErrors as $message): ?>
                    <li><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul></div>
        <?php endif; ?>
        <ul>
            <?php foreach ($tasks as $task): ?>
                <li class="<?= $task->isCompleted() ? 'task-done' : ($task->isOverdue() ? 'task-overdue' : 'task-pending') ?>">
                    №<?= $task->getId() ?>:
                    <span title="<?= htmlspecialchars($task->getTitle(), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($task->getTitle(), ENT_QUOTES, 'UTF-8') ?></span> —
                    Пріоритет: <?= htmlspecialchars($task->getPriority(), ENT_QUOTES, 'UTF-8') ?> —
                    <?= $task->getStatusLabel() ?> —
                    Дедлайн: <?= htmlspecialchars($task->getDeadline() ?? 'не задано', ENT_QUOTES, 'UTF-8') ?>
                    <p class="task-meta">Створено: <?= htmlspecialchars($task->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($task->getUpdatedAt() !== null): ?>
                        | Оновлено: <?= htmlspecialchars($task->getUpdatedAt(), ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?></p>
                    <?php if (!$task->isCompleted()): ?>
                        <form class="actions" method="POST" action="/tasks/complete?page=<?= $page ?>">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="id" value="<?= $task->getId() ?>">
                            <button name="action" value="complete" aria-label="Виконати завдання <?= $task->getId() ?>">✓</button>
                        </form>
                    <?php endif; ?>
                    <form class="actions" method="POST" action="/tasks/delete?page=<?= $page ?>">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="id" value="<?= $task->getId() ?>">
                        <button name="action" value="delete" aria-label="Видалити завдання <?= $task->getId() ?>">✕</button>
                    </form>
                    <?php if ($task->getDescription() !== ''): ?>
                        <p><?= nl2br(htmlspecialchars($task->getDescription(), ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Сторінки завдань">
                <?php if ($page > 1): ?>
                    <a href="/?page=<?= $page - 1 ?>">« Назад</a>
                <?php endif; ?>
                <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                    <?php if ($number === $page): ?>
                        <span aria-current="page"><?= $number ?></span>
                    <?php else: ?>
                        <a href="/?page=<?= $number ?>"><?= $number ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="/?page=<?= $page + 1 ?>">Вперед »</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    