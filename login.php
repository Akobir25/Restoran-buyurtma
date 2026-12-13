<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

if (current_user()) { header('Location: ' . (is_admin() ? 'admin.php' : 'index.php')); exit; }

$error = '';
$login = clean($_COOKIE['last_login'] ?? '');   // cookie: oxirgi kirgan login eslab qolinadi

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = clean($_POST['login'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');

    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = "Juda ko'p urinish. " . ($_SESSION['lock_until'] - time()) . " soniyadan keyin qayta urining.";
    } elseif ($login === '' || $pass === '' || mb_strlen($login) > 100) {
        $error = 'Login va parolni kiriting.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $st->execute([$login, mb_strtolower($login)]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true);               // session fixation'dan himoya
            $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'full_name' => $u['full_name'], 'role' => $u['role']];
            $_SESSION['fails'] = 0;
            setcookie('last_login', $u['username'], ['expires' => time() + 86400 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
            header('Location: ' . ($u['role'] === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $error = "Login yoki parol noto'g'ri.";
    }
}
page_head('Kirish');
?>
<main class="container" style="max-width:440px">
  <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4">
    <h1 class="h4 fw-bold mb-3"><i class="bi bi-box-arrow-in-right text-danger"></i> Tizimga kirish</h1>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="mb-2">
        <label class="form-label small fw-semibold" for="login">Login yoki email</label>
        <input class="form-control" id="login" name="login" value="<?= e($login) ?>" maxlength="100" required>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold" for="password">Parol</label>
        <div class="input-group">
          <input type="password" class="form-control" id="password" name="password" required>
          <button class="btn btn-outline-secondary toggle-pass" type="button" data-target="password"><i class="bi bi-eye"></i></button>
        </div>
      </div>
      <button class="btn btn-danger w-100 fw-bold" type="submit">Kirish</button>
      <div class="text-center small mt-3">Akkaunt yo'qmi? <a href="register.php">Ro'yxatdan o'tish</a></div>
    </form>
  </div></div>
</main>
<?php page_foot(); ?>
