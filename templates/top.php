<?php
$pageTitle = $pageTitle ?? 'Корочки.есть — портал ДПО';
$activePage = $activePage ?? '';
$currentUser = AuthGuard::account();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= AuthGuard::esc($pageTitle) ?></title>
    <link rel="stylesheet" href="lib/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="static/css/portal.css">
</head>
<body>
<header class="edu-header sticky-top">
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.php">
                <img src="static/img/emblem.jpg" alt="Эмблема Корочки.есть" class="edu-emblem">
                <span class="d-flex flex-column lh-1">
                    <span class="fs-5">Корочки.есть</span>
                    <small class="edu-brand-sub">портал онлайн-курсов ДПО</small>
                </span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Открыть меню">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-1 mt-3 mt-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'index' ? 'active' : '' ?>" href="index.php">Главная</a>
                    </li>
                    <?php if ($currentUser === null): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activePage === 'reg' ? 'active' : '' ?>" href="reg.php">Регистрация</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $activePage === 'enter' ? 'active' : '' ?>" href="enter.php">Вход</a>
                        </li>
                    <?php else: ?>
                        <?php if ($currentUser['account_role'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">Панель администратора</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $activePage === 'request' ? 'active' : '' ?>" href="request.php">Подать заявку</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $activePage === 'profile' ? 'active' : '' ?>" href="profile.php">Мои заявки</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item ms-lg-2 d-flex align-items-center gap-2 pt-2 pt-lg-0">
                            <span class="edu-user-pill"><?= AuthGuard::esc($currentUser['login_name']) ?></span>
                            <a class="btn btn-sm btn-outline-light" href="leave.php">Выйти</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
<main class="py-4">
    <div class="container">
