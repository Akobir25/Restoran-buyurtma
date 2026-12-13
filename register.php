<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

if (current_user()) { header('Location: index.php'); exit; }

$errors = [];
$old = ['full_name' => '', 'username' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // 1) Qabul qilish + 2) zararsizlantirish
    $old['full_name'] = clean($_POST['full_name'] ?? '');
    $old['username']  = clean($_POST['username'] ?? '');
    $old['email']     = mb_strtolower(clean($_POST['email'] ?? ''));
    $old['phone']     = norm_phone(clean($_POST['phone'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    // 3) Validatsiya
    if (!valid_name($old['full_name'])) $errors[] = "Ism-familiya 3–60 ta harfdan iborat bo'lishi kerak.";
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $old['username'])) $errors[] = "Login 3–20 ta lotin harf, raqam yoki _ dan iborat bo'lsin.";
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) $errors[] = "Email manzil noto'g'ri.";
    if (!valid_phone($old['phone'])) $errors[] = "Telefon formati: +998901234567.";
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errors[] = "Parol kamida 8 belgi, harf va raqamdan iborat bo'lsin.";
    if ($pass !== $pass2) $errors[] = "Parollar bir xil emas.";

    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM users WHERE username = ? OR email = ?');
        $st->execute([$old['username'], $old['email']]);
        if ($st->fetchColumn()) {
            $errors[] = "Bunday login yoki email allaqachon ro'yxatdan o'tgan.";
        } else {
            // 6) INSERT
            $ins = db()->prepare('INSERT INTO users (full_name, username, email, phone, password_hash) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$old['full_name'], $old['username'], $old['email'], $old['phone'], password_hash($pass, PASSWORD_DEFAULT)]);
            $_SESSION['flash'] = "Ro'yxatdan muvaffaqiyatli o'tdingiz. Endi tizimga kiring.";
            header('Location: login.php');
            exit;
        }
    }
}
page_head("Ro'yxatdan o'tish");
?>
<main class="container" style="max-width:520px">
  <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4">
    <h1 class="h4 fw-bold mb-3"><i class="bi bi-person-plus text-danger"></i> Ro'yxatdan o'tish</h1>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2 small"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" id="regForm" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="mb-2">
        <label class="form-label small fw-semibold" for="full_name">Ism-familiya</label>
        <input class="form-control" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" maxlength="60" required>
      </div>
      <div class="mb-2">
        <label class="form-label small fw-semibold" for="username">Login</label>
        <input class="form-control" id="username" name="username" value="<?= e($old['username']) ?>" maxlength="20" required>
        <div class="form-text" id="userHint">Lotin harf, raqam va _ (3–20 belgi)</div>
      </div>
      <div class="mb-2">
        <label class="form-label small fw-semibold" for="email">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" maxlength="100" required>
      </div>
      <div class="mb-2">
        <label class="form-label small fw-semibold" for="phone">Telefon</label>
        <input type="tel" class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="+998901234567" maxlength="17" required>
      </div>
      <div class="mb-2">
        <label class="form-label small fw-semibold" for="password">Parol</label>
        <div class="input-group">
          <input type="password" class="form-control" id="password" name="password" minlength="8" required>
          <button class="btn btn-outline-secondary toggle-pass" type="button" data-target="password"><i class="bi bi-eye"></i></button>
        </div>
        <div class="progress mt-1" style="height:6px"><div class="progress-bar" id="strengthBar" style="width:0"></div></div>
        <div class="form-text" id="strengthText"></div>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold" for="password2">Parolni takrorlang</label>
        <input type="password" class="form-control" id="password2" name="password2" required>
      </div>
      <button class="btn btn-danger w-100 fw-bold" type="submit">Ro'yxatdan o'tish</button>
      <div class="text-center small mt-3">Akkauntingiz bormi? <a href="login.php">Kirish</a></div>
    </form>
  </div></div>
</main>
<?php page_foot(); ?>
