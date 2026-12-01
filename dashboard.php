<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Connection.php';
require_once __DIR__ . '/src/PortalRepository.php';

$admin = AuthGuard::requireAdmin();
$repo = new PortalRepository((new Connection())->getPdo());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appId = (int)($_POST['application_id'] ?? 0);
    $newStatus = trim((string)($_POST['app_status'] ?? ''));

    if ($appId > 0 && $repo->updateApplicationStatus($appId, $newStatus)) {
        $_SESSION['admin_toast'] = "Статус заявки №{$appId} обновлён на «{$newStatus}».";
    }

    $backParams = array_filter([
        'status' => trim((string)($_POST['keep_status'] ?? '')),
        'course_id' => (int)($_POST['keep_course_id'] ?? 0) ?: null,
        'q' => trim((string)($_POST['keep_q'] ?? '')),
        'page' => max(1, (int)($_POST['keep_page'] ?? 1)),
    ], static fn($v) => $v !== '' && $v !== null);

    header('Location: dashboard.php?' . http_build_query($backParams));
    exit;
}

$toastMessage = '';
if (!empty($_SESSION['admin_toast'])) {
    $toastMessage = (string)$_SESSION['admin_toast'];
    unset($_SESSION['admin_toast']);
}

$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterCourse = (int)($_GET['course_id'] ?? 0);
$searchQuery = trim((string)($_GET['q'] ?? ''));

$perPage = 5;
$totalRecords = $repo->countAdminApplications($filterStatus, $filterCourse, $searchQuery);
$totalPages = max(1, (int)ceil($totalRecords / $perPage));
$currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset = ($currentPage - 1) * $perPage;

$courses = $repo->getCatalogCourses();
$counters = $repo->getStatusCounters();
$rows = $repo->getAdminApplications($filterStatus, $filterCourse, $searchQuery, $perPage, $offset);

$statuses = ['Новая', 'Идет обучение', 'Обучение завершено'];

function buildDashboardUrl(array $overrides = []): string
{
    $base = [
        'status' => trim((string)($_GET['status'] ?? '')),
        'course_id' => (int)($_GET['course_id'] ?? 0),
        'q' => trim((string)($_GET['q'] ?? '')),
        'page' => 1,
    ];
    $merged = array_merge($base, $overrides);
    $clean = [];
    foreach ($merged as $k => $v) {
        if ($v !== '' && $v !== 0 && $v !== null) {
            $clean[$k] = $v;
        }
    }
    return 'dashboard.php' . ($clean ? ('?' . http_build_query($clean)) : '');
}

$pageTitle = 'Панель администратора — Корочки.есть';
$activePage = 'dashboard';
require __DIR__ . '/templates/top.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-plum mb-1">Панель администратора</h1>
        <div class="small text-muted">Управление заявками на программы ДПО (найдено: <?= $totalRecords ?>)</div>
    </div>
    <span class="hours-chip">Администратор: <?= AuthGuard::esc($admin['login_name']) ?></span>
</div>

<div class="row g-2 mb-4">
    <div class="col-6 col-lg-3">
        <a href="<?= AuthGuard::esc(buildDashboardUrl(['status' => '', 'page' => 1])) ?>"
           class="edu-card stat-filter-card p-3 <?= $filterStatus === '' ? 'active' : '' ?>">
            <div class="small text-muted">Все заявки</div>
            <div class="h4 fw-bold text-plum mb-0"><?= $counters['all'] ?></div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= AuthGuard::esc(buildDashboardUrl(['status' => 'Новая', 'page' => 1])) ?>"
           class="edu-card stat-filter-card p-3 <?= $filterStatus === 'Новая' ? 'active' : '' ?>">
            <div class="small text-muted">Новые</div>
            <div class="h4 fw-bold text-primary mb-0"><?= $counters['Новая'] ?></div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= AuthGuard::esc(buildDashboardUrl(['status' => 'Идет обучение', 'page' => 1])) ?>"
           class="edu-card stat-filter-card p-3 <?= $filterStatus === 'Идет обучение' ? 'active' : '' ?>">
            <div class="small text-muted">Идет обучение</div>
            <div class="h4 fw-bold text-warning mb-0"><?= $counters['Идет обучение'] ?></div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= AuthGuard::esc(buildDashboardUrl(['status' => 'Обучение завершено', 'page' => 1])) ?>"
           class="edu-card stat-filter-card p-3 <?= $filterStatus === 'Обучение завершено' ? 'active' : '' ?>">
            <div class="small text-muted">Обучение завершено</div>
            <div class="h4 fw-bold text-success mb-0"><?= $counters['Обучение завершено'] ?></div>
        </a>
    </div>
</div>

<form method="get" action="dashboard.php" class="edu-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label for="status_filter" class="form-label small fw-semibold mb-1">Статус</label>
            <select id="status_filter" name="status" class="form-select form-select-sm">
                <option value="">Все статусы</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= AuthGuard::esc($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
                        <?= AuthGuard::esc($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label for="course_filter" class="form-label small fw-semibold mb-1">Программа</label>
            <select id="course_filter" name="course_id" class="form-select form-select-sm">
                <option value="0">Все курсы</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int)$course['id'] ?>" <?= $filterCourse === (int)$course['id'] ? 'selected' : '' ?>>
                        <?= AuthGuard::esc($course['course_title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="search_q" class="form-label small fw-semibold mb-1">Поиск</label>
            <input type="text"
                   id="search_q"
                   name="q"
                   class="form-control form-control-sm"
                   value="<?= AuthGuard::esc($searchQuery) ?>"
                   placeholder="ФИО, логин, телефон или курс...">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-plum flex-grow-1">Найти</button>
            <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Сброс</a>
        </div>
    </div>
</form>

<?php if (empty($rows)): ?>
    <div class="edu-card p-4 text-center text-muted">
        По заданным параметрам фильтрации заявки не найдены.
    </div>
<?php else: ?>
    <!-- Табличное представление для экранов ПК -->
    <div class="edu-card overflow-hidden d-none d-lg-block mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width: 55px;">№</th>
                        <th>Слушатель и контакты</th>
                        <th>Курс</th>
                        <th style="width: 115px;">Старт</th>
                        <th style="width: 155px;">Оплата</th>
                        <th style="width: 290px;">Управление статусом</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $st = $row['app_status'];
                        $pillClass = $st === 'Обучение завершено'
                            ? 'status-pill-done'
                            : ($st === 'Идет обучение' ? 'status-pill-study' : 'status-pill-new');
                        ?>
                        <tr>
                            <td class="fw-bold">#<?= (int)$row['id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= AuthGuard::esc($row['fio']) ?></div>
                                <div class="text-muted">
                                    <?= AuthGuard::esc($row['login_name']) ?> · <?= AuthGuard::esc($row['phone_number']) ?>
                                </div>
                                <div class="text-muted"><?= AuthGuard::esc($row['email_address']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= AuthGuard::esc($row['course_title']) ?></div>
                                <span class="badge rounded-pill <?= $pillClass ?> mt-1"><?= AuthGuard::esc($st) ?></span>
                                <?php if (!empty($row['review_body'])): ?>
                                    <div class="text-muted mt-1 fst-italic">Отзыв: <?= AuthGuard::esc($row['review_body']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= AuthGuard::esc(date('d.m.Y', strtotime($row['start_date']))) ?></td>
                            <td><?= AuthGuard::esc($row['pay_method']) ?></td>
                            <td>
                                <form method="post" action="dashboard.php" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="application_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="keep_status" value="<?= AuthGuard::esc($filterStatus) ?>">
                                    <input type="hidden" name="keep_course_id" value="<?= $filterCourse ?>">
                                    <input type="hidden" name="keep_q" value="<?= AuthGuard::esc($searchQuery) ?>">
                                    <input type="hidden" name="keep_page" value="<?= $currentPage ?>">
                                    <select name="app_status" class="form-select form-select-sm status-select" aria-label="Статус заявки №<?= (int)$row['id'] ?>">
                                        <?php foreach ($statuses as $opt): ?>
                                            <option value="<?= AuthGuard::esc($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>>
                                                <?= AuthGuard::esc($opt) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_status" value="1" class="btn btn-sm btn-plum">Сохранить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Карточное представление для мобильных устройств 390x844 -->
    <div class="d-lg-none d-flex flex-column gap-3 mb-4">
        <?php foreach ($rows as $row): ?>
            <?php
            $st = $row['app_status'];
            $pillClass = $st === 'Обучение завершено'
                ? 'status-pill-done'
                : ($st === 'Идет обучение' ? 'status-pill-study' : 'status-pill-new');
            ?>
            <div class="edu-card p-3 small">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-plum">Заявка №<?= (int)$row['id'] ?></span>
                    <span class="badge rounded-pill <?= $pillClass ?>"><?= AuthGuard::esc($st) ?></span>
                </div>
                <div class="fw-semibold mb-1"><?= AuthGuard::esc($row['course_title']) ?></div>
                <div class="mb-1"><?= AuthGuard::esc($row['fio']) ?> (<?= AuthGuard::esc($row['login_name']) ?>)</div>
                <div class="text-muted mb-2">
                    <?= AuthGuard::esc($row['phone_number']) ?> · <?= AuthGuard::esc($row['email_address']) ?>
                </div>
                <div class="text-muted mb-3">
                    Старт: <strong><?= AuthGuard::esc(date('d.m.Y', strtotime($row['start_date']))) ?></strong> ·
                    <?= AuthGuard::esc($row['pay_method']) ?>
                </div>
                <form method="post" action="dashboard.php" class="d-flex flex-column gap-2">
                    <input type="hidden" name="application_id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="keep_status" value="<?= AuthGuard::esc($filterStatus) ?>">
                    <input type="hidden" name="keep_course_id" value="<?= $filterCourse ?>">
                    <input type="hidden" name="keep_q" value="<?= AuthGuard::esc($searchQuery) ?>">
                    <input type="hidden" name="keep_page" value="<?= $currentPage ?>">
                    <select name="app_status" class="form-select form-select-sm status-select">
                        <?php foreach ($statuses as $opt): ?>
                            <option value="<?= AuthGuard::esc($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>>
                                <?= AuthGuard::esc($opt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="update_status" value="1" class="btn btn-sm btn-plum w-100">Сохранить статус</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Постраничная навигация">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= AuthGuard::esc(buildDashboardUrl(['page' => max(1, $currentPage - 1)])) ?>">Назад</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                        <a class="page-link" href="<?= AuthGuard::esc(buildDashboardUrl(['page' => $p])) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= AuthGuard::esc(buildDashboardUrl(['page' => min($totalPages, $currentPage + 1)])) ?>">Вперёд</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
    <div id="adminNoticeToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-semibold">
                <?= AuthGuard::esc($toastMessage) ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Закрыть"></button>
        </div>
    </div>
</div>

<?php if ($toastMessage !== ''): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var toastEl = document.getElementById('adminNoticeToast');
    if (toastEl && window.bootstrap) {
        new bootstrap.Toast(toastEl, { delay: 5000 }).show();
    }
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/templates/bottom.php'; ?>
