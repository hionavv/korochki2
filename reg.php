<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Connection.php';
require_once __DIR__ . '/src/PortalRepository.php';

AuthGuard::start();
if (AuthGuard::account() !== null) {
    $role = AuthGuard::account()['account_role'] ?? 'listener';
    header('Location: ' . ($role === 'admin' ? 'dashboard.php' : 'profile.php'));
    exit;
}

$repo = new PortalRepository((new Connection())->getPdo());

$values = [
    'login_name' => '',
    'fio' => '',
    'phone_number' => '',
    'email_address' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['login_name'] = trim((string)($_POST['login_name'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $values['fio'] = trim((string)($_POST['fio'] ?? ''));
    $values['phone_number'] = trim((string)($_POST['phone_number'] ?? ''));
    $values['email_address'] = trim((string)($_POST['email_address'] ?? ''));

    if ($values['login_name'] === '') {
        $errors['login_name'] = 'Введите логин.';
    } elseif (!preg_match('/^[A-Za-z0-9]{6,}$/', $values['login_name'])) {
        $errors['login_name'] = 'Логин должен содержать только латинские буквы и цифры (не менее 6 символов).';
    } elseif ($repo->findAccountByLogin($values['login_name']) !== null) {
        $errors['login_name'] = 'Этот логин уже занят, выберите другой.';
    }

    if ($password === '') {
        $errors['password'] = 'Введите пароль.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        $errors['password'] = 'Пароль должен содержать не менее 8 символов.';
    }

    if ($values['fio'] === '') {
        $errors['fio'] = 'Укажите фамилию, имя и отчество.';
    } elseif (!preg_match('/^[А-Яа-яЁё\s]+$/u', $values['fio']) || mb_strlen($values['fio'], 'UTF-8') < 5) {
        $errors['fio'] = 'ФИО допускает только символы кириллицы и пробелы.';
    }

    if ($values['phone_number'] === '') {
        $errors['phone_number'] = 'Укажите контактный телефон.';
    } elseif (!preg_match('/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $values['phone_number'])) {
        $errors['phone_number'] = 'Введите телефон строго в формате 8(XXX)XXX-XX-XX.';
    }

    if ($values['email_address'] === '') {
        $errors['email_address'] = 'Введите адрес электронной почты.';
    } elseif (!filter_var($values['email_address'], FILTER_VALIDATE_EMAIL)) {
        $errors['email_address'] = 'Укажите корректный адрес электронной почты.';
    }

    if (empty($errors)) {
        $repo->createAccount(
            $values['login_name'],
            $password,
            $values['fio'],
            $values['phone_number'],
            $values['email_address']
        );
        header('Location: enter.php?registered=1');
        exit;
    }
}

$pageTitle = 'Регистрация — Корочки.есть';
$activePage = 'reg';
require __DIR__ . '/templates/top.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="edu-card overflow-hidden">
            <div class="row g-0">
                <div class="col-md-4 auth-side-panel p-4 d-flex flex-column justify-content-between">
                    <div>
                        <h1 class="h4 fw-bold mb-3">Регистрация слушателя</h1>
                        <p class="small opacity-75 mb-4">
                            Создайте учётную запись для подачи заявок на программы ДПО и отслеживания статуса обучения.
                        </p>
                        <div class="small">
                            <div class="fw-semibold mb-2">Требования к полям:</div>
                            <ul class="ps-3 mb-0 opacity-75">
                                <li class="mb-1">Логин: латиница и цифры, от 6 символов</li>
                                <li class="mb-1">Пароль: от 8 символов</li>
                                <li class="mb-1">ФИО: кириллица и пробелы</li>
                                <li class="mb-1">Телефон: 8(XXX)XXX-XX-XX</li>
                                <li>Действующий e-mail</li>
                            </ul>
                        </div>
                    </div>
                    <div class="small mt-4 pt-3 border-top border-light border-opacity-25">
                        Уже есть аккаунт?
                        <a href="enter.php" class="text-white fw-semibold">Перейти ко входу</a>
                    </div>
                </div>
                <div class="col-md-8 p-4 p-lg-5">
                    <h2 class="h5 fw-bold text-plum mb-3">Заполните анкету</h2>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            Пожалуйста, исправьте ошибки в выделенных полях формы.
                        </div>
                    <?php endif; ?>

                    <form method="post" action="reg.php" novalidate>
                        <div class="mb-3">
                            <label for="login_name" class="form-label fw-semibold small">Логин</label>
                            <input type="text"
                                   id="login_name"
                                   name="login_name"
                                   class="form-control <?= isset($errors['login_name']) ? 'is-invalid' : '' ?>"
                                   value="<?= AuthGuard::esc($values['login_name']) ?>"
                                   placeholder="Например, ivanov2026"
                                   required>
                            <?php if (isset($errors['login_name'])): ?>
                                <div class="invalid-feedback"><?= AuthGuard::esc($errors['login_name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold small">Пароль</label>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Минимум 8 символов"
                                   required>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?= AuthGuard::esc($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="fio" class="form-label fw-semibold small">ФИО</label>
                            <input type="text"
                                   id="fio"
                                   name="fio"
                                   class="form-control <?= isset($errors['fio']) ? 'is-invalid' : '' ?>"
                                   value="<?= AuthGuard::esc($values['fio']) ?>"
                                   placeholder="Фамилия Имя Отчество"
                                   required>
                            <?php if (isset($errors['fio'])): ?>
                                <div class="invalid-feedback"><?= AuthGuard::esc($errors['fio']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label for="phone_number" class="form-label fw-semibold small">Телефон</label>
                                <input type="text"
                                       id="phone_number"
                                       name="phone_number"
                                       data-mask="phone"
                                       class="form-control <?= isset($errors['phone_number']) ? 'is-invalid' : '' ?>"
                                       value="<?= AuthGuard::esc($values['phone_number']) ?>"
                                       placeholder="8(921)123-45-67"
                                       required>
                                <?php if (isset($errors['phone_number'])): ?>
                                    <div class="invalid-feedback"><?= AuthGuard::esc($errors['phone_number']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-sm-6">
                                <label for="email_address" class="form-label fw-semibold small">Электронная почта</label>
                                <input type="email"
                                       id="email_address"
                                       name="email_address"
                                       class="form-control <?= isset($errors['email_address']) ? 'is-invalid' : '' ?>"
                                       value="<?= AuthGuard::esc($values['email_address']) ?>"
                                       placeholder="name@mail.ru"
                                       required>
                                <?php if (isset($errors['email_address'])): ?>
                                    <div class="invalid-feedback"><?= AuthGuard::esc($errors['email_address']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-plum w-100 py-2 fw-semibold">Зарегистрироваться</button>

                        <div class="text-center mt-3 small">
                            <a href="enter.php" class="text-plum text-decoration-none">Уже зарегистрированы? Авторизация</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/templates/bottom.php'; ?>
