<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Connection.php';
require_once __DIR__ . '/src/PortalRepository.php';

$user = AuthGuard::requireListener();
if ($user['account_role'] === 'admin') {
    header('Location: dashboard.php');
    exit;
}

$repo = new PortalRepository((new Connection())->getPdo());

$flashSuccess = isset($_GET['created']) ? 'Заявка успешно отправлена и получила статус «Новая».' : '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $applicationId = (int)($_POST['application_id'] ?? 0);
    $reviewBody = trim((string)($_POST['review_body'] ?? ''));

    if (mb_strlen($reviewBody, 'UTF-8') < 5) {
        $flashError = 'Текст отзыва должен содержать не менее 5 символов.';
    } else {
        $result = $repo->saveReview($applicationId, (int)$user['id'], $reviewBody);
        if ($result['ok']) {
            $flashSuccess = $result['message'];
        } else {
            $flashError = $result['message'];
        }
    }
}

$applications = $repo->getListenerApplications((int)$user['id']);
$totalApps = count($applications);
$activeApps = 0;
$doneApps = 0;
foreach ($applications as $item) {
    if ($item['app_status'] === 'Идет обучение') {
        $activeApps++;
    } elseif ($item['app_status'] === 'Обучение завершено') {
        $doneApps++;
    }
}

$pageTitle = 'Мои заявки — Корочки.есть';
$activePage = 'profile';
require __DIR__ . '/templates/top.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-plum mb-1">Мои заявки на обучение</h1>
        <div class="small text-muted">Слушатель: <?= AuthGuard::esc($user['fio']) ?></div>
    </div>
    <a href="request.php" class="btn btn-plum">Подать новую заявку</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="edu-card p-3 text-center">
            <div class="h4 fw-bold text-plum mb-0"><?= $totalApps ?></div>
            <div class="small text-muted">Всего заявок</div>
        </div>
    </div>
    <div class="col-4">
        <div class="edu-card p-3 text-center">
            <div class="h4 fw-bold text-warning mb-0"><?= $activeApps ?></div>
            <div class="small text-muted">Идет обучение</div>
        </div>
    </div>
    <div class="col-4">
        <div class="edu-card p-3 text-center">
            <div class="h4 fw-bold text-success mb-0"><?= $doneApps ?></div>
            <div class="small text-muted">Завершено</div>
        </div>
    </div>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success py-2 small" role="alert"><?= AuthGuard::esc($flashSuccess) ?></div>
<?php endif; ?>

<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger py-2 small" role="alert"><?= AuthGuard::esc($flashError) ?></div>
<?php endif; ?>

<?php if (empty($applications)): ?>
    <div class="edu-card p-4 text-center">
        <p class="text-muted mb-3">У вас пока нет оформленных заявок на программы ДПО.</p>
        <a href="request.php" class="btn btn-plum">Записаться на первый курс</a>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($applications as $app): ?>
            <?php
            $status = $app['app_status'];
            $cardClass = 'app-card-new';
            $pillClass = 'status-pill-new';
            if ($status === 'Идет обучение') {
                $cardClass = 'app-card-study';
                $pillClass = 'status-pill-study';
            } elseif ($status === 'Обучение завершено') {
                $cardClass = 'app-card-done';
                $pillClass = 'status-pill-done';
            }
            $startFormatted = date('d.m.Y', strtotime($app['start_date']));
            ?>
            <article class="edu-card <?= $cardClass ?> p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        <span class="small text-muted">Заявка №<?= (int)$app['id'] ?></span>
                        <h2 class="h5 fw-bold mb-1"><?= AuthGuard::esc($app['course_title']) ?></h2>
                    </div>
                    <span class="badge rounded-pill <?= $pillClass ?> px-3 py-2"><?= AuthGuard::esc($status) ?></span>
                </div>

                <div class="row g-2 small text-muted mb-3">
                    <div class="col-sm-4">
                        <strong class="text-dark">Дата начала:</strong> <?= AuthGuard::esc($startFormatted) ?>
                    </div>
                    <div class="col-sm-5">
                        <strong class="text-dark">Оплата:</strong> <?= AuthGuard::esc($app['pay_method']) ?>
                    </div>
                    <div class="col-sm-3">
                        <strong class="text-dark">Объём:</strong> <?= (int)$app['hours_count'] ?> ак. ч.
                    </div>
                </div>

                <?php if ($status === 'Обучение завершено'): ?>
                    <div class="pt-3 border-top">
                        <?php if (!empty($app['review_id'])): ?>
                            <div class="small">
                                <div class="fw-semibold text-success mb-1">Ваш опубликованный отзыв:</div>
                                <p class="mb-0 bg-light border rounded p-3"><?= nl2br(AuthGuard::esc($app['review_body'])) ?></p>
                            </div>
                        <?php else: ?>
                            <form method="post" action="profile.php">
                                <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
                                <label for="review_<?= (int)$app['id'] ?>" class="form-label small fw-semibold text-plum">
                                    Курс завершён — поделитесь отзывом о качестве обучения:
                                </label>
                                <textarea id="review_<?= (int)$app['id'] ?>"
                                          name="review_body"
                                          rows="2"
                                          class="form-control form-control-sm mb-2"
                                          placeholder="Напишите ваши впечатления о программе и преподавателе..."
                                          required></textarea>
                                <button type="submit" name="submit_review" value="1" class="btn btn-sm btn-plum">
                                    Опубликовать отзыв
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="small text-muted pt-2 border-top">
                        Возможность оставить отзыв откроется после получения статуса «Обучение завершено».
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/templates/bottom.php'; ?>
