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
$courses = $repo->getCatalogCourses();

$selectedCourse = (int)($_GET['course_id'] ?? 0);
$startDateRaw = '';
$payMethod = 'Переводом по номеру телефона';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedCourse = (int)($_POST['course_id'] ?? 0);
    $startDateRaw = trim((string)($_POST['start_date'] ?? ''));
    $payMethod = trim((string)($_POST['pay_method'] ?? ''));

    if ($selectedCourse <= 0 || $repo->findCourseById($selectedCourse) === null) {
        $errors['course_id'] = 'Выберите программу обучения из списка.';
    }

    $sqlDate = null;
    if ($startDateRaw === '') {
        $errors['start_date'] = 'Укажите желаемую дату начала обучения.';
    } else {
        $dt = DateTime::createFromFormat('!d.m.Y', $startDateRaw);
        $validFormat = $dt !== false && $dt->format('d.m.Y') === $startDateRaw;
        if (!$validFormat) {
            $errors['start_date'] = 'Введите корректную календарную дату в формате ДД.ММ.ГГГГ.';
        } else {
            $year = (int)$dt->format('Y');
            if ($year < 2026 || $year > 2030) {
                $errors['start_date'] = 'Укажите дату начала в период с 2026 по 2030 год.';
            } else {
                $sqlDate = $dt->format('Y-m-d');
            }
        }
    }

    $allowedPayments = ['Наличными', 'Переводом по номеру телефона'];
    if (!in_array($payMethod, $allowedPayments, true)) {
        $errors['pay_method'] = 'Выберите допустимый способ оплаты.';
    }

    if (empty($errors) && $sqlDate !== null) {
        $repo->createApplication((int)$user['id'], $selectedCourse, $sqlDate, $payMethod);
        header('Location: profile.php?created=1');
        exit;
    }
}

$pageTitle = 'Формирование заявки — Корочки.есть';
$activePage = 'request';
require __DIR__ . '/templates/top.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <div class="edu-card p-4 p-lg-5">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
                <div>
                    <h1 class="h4 fw-bold text-plum mb-1">Формирование заявки на обучение</h1>
                    <p class="small text-muted mb-0">Слушатель: <?= AuthGuard::esc($user['fio']) ?></p>
                </div>
                <a href="profile.php" class="btn btn-sm btn-outline-plum">К списку заявок</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    Проверьте заполнение полей заявки и повторите отправку.
                </div>
            <?php endif; ?>

            <form method="post" action="request.php" novalidate>
                <div class="mb-3">
                    <label for="course_id" class="form-label fw-semibold small">Наименование курса</label>
                    <select id="course_id"
                            name="course_id"
                            class="form-select <?= isset($errors['course_id']) ? 'is-invalid' : '' ?>"
                            required>
                        <option value="0">— Выберите программу обучения —</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= (int)$course['id'] ?>" <?= $selectedCourse === (int)$course['id'] ? 'selected' : '' ?>>
                                <?= AuthGuard::esc($course['course_title']) ?> (<?= (int)$course['hours_count'] ?> ч.)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['course_id'])): ?>
                        <div class="invalid-feedback"><?= AuthGuard::esc($errors['course_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="start_date" class="form-label fw-semibold small">Желаемая дата начала обучения</label>
                    <input type="text"
                           id="start_date"
                           name="start_date"
                           data-mask="date"
                           class="form-control <?= isset($errors['start_date']) ? 'is-invalid' : '' ?>"
                           value="<?= AuthGuard::esc($startDateRaw) ?>"
                           placeholder="ДД.ММ.ГГГГ (например, 15.12.2026)"
                           required>
                    <?php if (isset($errors['start_date'])): ?>
                        <div class="invalid-feedback"><?= AuthGuard::esc($errors['start_date']) ?></div>
                    <?php else: ?>
                        <div class="form-text">Дата вводится строго в формате ДД.ММ.ГГГГ.</div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <span class="form-label fw-semibold small d-block mb-2">Способ оплаты обучения</span>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label class="edu-card p-3 d-flex align-items-center gap-2 w-100 h-100" style="cursor: pointer;">
                                <input class="form-check-input mt-0"
                                       type="radio"
                                       name="pay_method"
                                       value="Наличными"
                                       <?= $payMethod === 'Наличными' ? 'checked' : '' ?>>
                                <span class="small fw-semibold">Наличными</span>
                            </label>
                        </div>
                        <div class="col-sm-6">
                            <label class="edu-card p-3 d-flex align-items-center gap-2 w-100 h-100" style="cursor: pointer;">
                                <input class="form-check-input mt-0"
                                       type="radio"
                                       name="pay_method"
                                       value="Переводом по номеру телефона"
                                       <?= $payMethod === 'Переводом по номеру телефона' ? 'checked' : '' ?>>
                                <span class="small fw-semibold">Переводом по номеру телефона</span>
                            </label>
                        </div>
                    </div>
                    <?php if (isset($errors['pay_method'])): ?>
                        <div class="text-danger small mt-1"><?= AuthGuard::esc($errors['pay_method']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-plum w-100 py-2 fw-semibold">Отправить заявку</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/templates/bottom.php'; ?>
