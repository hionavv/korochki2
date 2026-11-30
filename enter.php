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
$loginValue = '';
$authError = '';
$registered = isset($_GET['registered']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginValue = trim((string)($_POST['login_name'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($loginValue === '' || $password === '') {
        $authError = 'Введите логин и пароль для входа в систему.';
    } else {
        $account = $repo->findAccountByLogin($loginValue);
        if ($account === null || !password_verify($password, $account['password_hash'])) {
            $authError = 'Неверный логин или пароль. Проверьте правильность введённых данных.';
        } else {
            session_regenerate_id(true);
            $_SESSION['account'] = [
                'id' => (int)$account['id'],
                'login_name' => $account['login_name'],
                'fio' => $account['fio'],
                'account_role' => $account['account_role'],
            ];
            header('Location: ' . ($account['account_role'] === 'admin' ? 'dashboard.php' : 'profile.php'));
            exit;
        }
    }
}

$pageTitle = 'Авторизация — Корочки.есть';
$activePage = 'enter';
require __DIR__ . '/templates/top.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
        <div class="edu-card p-4 p-lg-5">
            <div class="text-center mb-4">
                <img src="static/img/emblem.jpg" alt="Логотип" class="edu-emblem mb-2" style="width: 54px; height: 54px;">
                <h1 class="h4 fw-bold text-plum mb-1">Вход в личный кабинет</h1>
                <p class="small text-muted mb-0">Введите логин и пароль, указанные при регистрации</p>
            </div>

            <?php if ($registered): ?>
                <div class="alert alert-success py-2 small" role="alert">
                    Учётная запись успешно создана. Теперь вы можете войти на портал.
                </div>
            <?php endif; ?>

            <?php if ($authError !== ''): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <?= AuthGuard::esc($authError) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="enter.php" novalidate>
                <div class="mb-3">
                    <label for="login_name" class="form-label fw-semibold small">Логин</label>
                    <input type="text"
                           id="login_name"
                           name="login_name"
                           class="form-control <?= $authError !== '' ? 'is-invalid' : '' ?>"
                           value="<?= AuthGuard::esc($loginValue) ?>"
                           placeholder="Ваш логин"
                           required>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold small">Пароль</label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control <?= $authError !== '' ? 'is-invalid' : '' ?>"
                           placeholder="Ваш пароль"
                           required>
                </div>

                <button type="submit" class="btn btn-plum w-100 py-2 fw-semibold">Войти</button>

                <div class="text-center mt-3 small">
                    <a href="reg.php" class="text-plum fw-semibold text-decoration-none">Еще не зарегистрированы? Регистрация</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/templates/bottom.php'; ?>
