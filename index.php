<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Connection.php';
require_once __DIR__ . '/src/PortalRepository.php';

AuthGuard::start();
$repo = new PortalRepository((new Connection())->getPdo());
$courses = $repo->getCatalogCourses();
$currentUser = AuthGuard::account();

$pageTitle = 'Главная — Корочки.есть';
$activePage = 'index';
require __DIR__ . '/templates/top.php';
?>

<section class="edu-hero p-4 p-lg-5 mb-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-7">
            <span class="hours-chip mb-2">Дополнительное профессиональное образование</span>
            <h1 class="fw-bold mb-3">Онлайн-запись на курсы «Корочки.есть»</h1>
            <p class="text-muted mb-4">
                Выберите программу дополнительного профессионального образования, укажите удобную дату старта и способ оплаты. Статус заявки и отзывы доступны в личном кабинете слушателя.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($currentUser === null): ?>
                    <a href="reg.php" class="btn btn-plum px-4">Создать аккаунт</a>
                    <a href="enter.php" class="btn btn-outline-plum px-4">Войти в личный кабинет</a>
                <?php elseif ($currentUser['account_role'] === 'admin'): ?>
                    <a href="dashboard.php" class="btn btn-plum px-4">Перейти в панель администратора</a>
                <?php else: ?>
                    <a href="request.php" class="btn btn-plum px-4">Оформить заявку</a>
                    <a href="profile.php" class="btn btn-outline-plum px-4">Мои заявки</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="edu-card p-3 p-md-4">
                <h2 class="h6 text-uppercase fw-bold text-plum mb-3">Три шага к обучению</h2>
                <div class="d-flex align-items-start gap-3 mb-3">
                    <span class="step-badge">1</span>
                    <div class="small">
                        <strong>Регистрация на портале.</strong> Укажите логин, ФИО, контактный телефон и электронную почту.
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3 mb-3">
                    <span class="step-badge">2</span>
                    <div class="small">
                        <strong>Подача заявки.</strong> Выберите курс из каталога, желаемую дату начала и удобный вариант оплаты.
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3">
                    <span class="step-badge">3</span>
                    <div class="small">
                        <strong>Обучение и отзыв.</strong> После завершения программы оставьте отзыв о качестве курса.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Учебная среда и аудитории</h2>
        <span class="small text-muted">Автосмена слайдов каждые 3 сек.</span>
    </div>
    <div id="portalSlider" class="carousel slide edu-slider-wrap" data-bs-ride="carousel" data-bs-interval="3000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#portalSlider" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Слайд 1"></button>
            <button type="button" data-bs-target="#portalSlider" data-bs-slide-to="1" aria-label="Слайд 2"></button>
            <button type="button" data-bs-target="#portalSlider" data-bs-slide-to="2" aria-label="Слайд 3"></button>
            <button type="button" data-bs-target="#portalSlider" data-bs-slide-to="3" aria-label="Слайд 4"></button>
        </div>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="static/img/slide-01.jpg" class="d-block w-100" alt="Учебная аудитория для теоретических и практических занятий">
                <div class="carousel-caption">
                    <h5 class="mb-1">Современные учебные классы</h5>
                    <p class="small mb-0">Комфортное пространство для изучения программирования, дизайна и баз данных</p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="static/img/slide-02.jpg" class="d-block w-100" alt="Компьютерная лаборатория для практики">
                <div class="carousel-caption">
                    <h5 class="mb-1">Практика с первого занятия</h5>
                    <p class="small mb-0">Разбор реальных задач под руководством практикующих преподавателей</p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="static/img/slide-03.jpg" class="d-block w-100" alt="Лекционный зал с мультимедийным оборудованием">
                <div class="carousel-caption">
                    <h5 class="mb-1">Структурированные программы ДПО</h5>
                    <p class="small mb-0">Актуальные учебные планы и сопровождение на всех этапах обучения</p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="static/img/slide-04.jpg" class="d-block w-100" alt="Оборудованный компьютерный класс">
                <div class="carousel-caption">
                    <h5 class="mb-1">Удобный старт и гибкая оплата</h5>
                    <p class="small mb-0">Выбирайте дату начала курса и отслеживайте статус заявки онлайн</p>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#portalSlider" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Назад</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#portalSlider" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Вперёд</span>
        </button>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Программы обучения</h2>
        <span class="small text-muted">Доступно направлений: <?= count($courses) ?></span>
    </div>
    <div class="row g-3">
        <?php foreach ($courses as $course): ?>
            <div class="col-md-4">
                <div class="edu-card course-item-card h-100 p-4 d-flex flex-column">
                    <div class="mb-2">
                        <span class="hours-chip"><?= (int)$course['hours_count'] ?> ак. часов</span>
                    </div>
                    <h3 class="h5 fw-bold mb-2"><?= AuthGuard::esc($course['course_title']) ?></h3>
                    <p class="small text-muted flex-grow-1 mb-3"><?= AuthGuard::esc($course['short_desc']) ?></p>
                    <div>
                        <?php if ($currentUser !== null && $currentUser['account_role'] === 'listener'): ?>
                            <a href="request.php?course_id=<?= (int)$course['id'] ?>" class="btn btn-sm btn-outline-plum w-100">Записаться на курс</a>
                        <?php elseif ($currentUser === null): ?>
                            <a href="reg.php" class="btn btn-sm btn-outline-plum w-100">Регистрация для записи</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="edu-card p-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-6">
            <h2 class="h5 fw-bold text-plum mb-2">Почему выбирают «Корочки.есть»</h2>
            <p class="small text-muted mb-3">
                Подача заявки занимает меньше двух минут, а все данные слушателя надёжно защищены. После проверки администратором вы сразу видите обновление статуса в личном кабинете.
            </p>
            <ul class="small mb-0 ps-3">
                <li class="mb-1">Прозрачный контроль статуса: «Новая», «Идет обучение», «Обучение завершено».</li>
                <li class="mb-1">Два способа оплаты: наличными или переводом по номеру телефона.</li>
                <li>Честные отзывы слушателей, успешно прошедших обучение.</li>
            </ul>
        </div>
        <div class="col-lg-6 text-center">
            <img src="static/img/advantages.jpg" alt="Быстро, выгодно, безопасно" class="advantages-banner rounded">
        </div>
    </div>
</section>

<?php require __DIR__ . '/templates/bottom.php'; ?>
