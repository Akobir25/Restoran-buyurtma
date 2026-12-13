<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

// Autorizatsiya: faqat tizimga kirgan admin
if (!current_user()) { header('Location: login.php'); exit; }
if (!is_admin()) { http_response_code(403); page_head('Ruxsat yo\'q'); echo '<main class="container"><div class="alert alert-danger">Bu sahifa faqat administrator uchun.</div></main>'; page_foot(); exit; }

$pdo = db();

// SELECT: umumiy statistika (agregat funksiyalar)
$stats = [
    'orders'  => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'revenue' => (int)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'bekor'")->fetchColumn(),
    'users'   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn(),
    'dishes'  => (int)$pdo->query('SELECT COUNT(*) FROM dishes')->fetchColumn(),
];
$byStatus = $pdo->query('SELECT status, COUNT(*) c FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$top = $pdo->query('SELECT name, SUM(qty) q FROM order_items GROUP BY name ORDER BY q DESC LIMIT 5')->fetchAll();

// SELECT: filtrlangan buyurtmalar (JOIN + qism so'rov)
$status = $_GET['status'] ?? '';
$q      = mb_substr(clean($_GET['q'] ?? ''), 0, 50);
$sort   = $_GET['sort'] ?? 'new';
$sql = 'SELECT o.*, u.username,
        (SELECT GROUP_CONCAT(CONCAT(oi.name, " ×", oi.qty) SEPARATOR ", ") FROM order_items oi WHERE oi.order_id = o.id) AS items
        FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE 1=1';
$p = [];
if (in_array($status, STATUSES, true)) { $sql .= ' AND o.status = :st'; $p[':st'] = $status; }
if ($q !== '') {
    $sql .= ' AND (o.customer LIKE :q1 OR o.phone LIKE :q2 OR u.username LIKE :q3)';
    $p[':q1'] = $p[':q2'] = $p[':q3'] = "%$q%";
}
$order = ['new' => 'o.id DESC', 'old' => 'o.id ASC', 'sum' => 'o.total DESC'][$sort] ?? 'o.id DESC';
$st = $pdo->prepare($sql . " ORDER BY $order LIMIT 200");
$st->execute($p);
$orders = $st->fetchAll();

$dishes = $pdo->query('SELECT * FROM dishes ORDER BY id')->fetchAll();
$users  = $pdo->query('SELECT id, full_name, username, email, phone, role, created_at FROM users ORDER BY id DESC LIMIT 100')->fetchAll();
$tab = ($_GET['tab'] ?? (isset($_GET['status']) || isset($_GET['q']) ? 'orders' : 'stats'));
if (!in_array($tab, ['stats', 'orders', 'dishes', 'users'], true)) $tab = 'stats';

page_head('Admin panel');
?>
<main class="container">
  <h1 class="h4 fw-bold mb-3"><i class="bi bi-speedometer2 text-danger"></i> Admin panel</h1>
  <ul class="nav nav-tabs mb-3" role="tablist">
    <?php foreach (['stats' => 'Statistika', 'orders' => 'Buyurtmalar', 'dishes' => 'Taomlar', 'users' => 'Foydalanuvchilar'] as $k => $lbl): ?>
      <li class="nav-item"><button class="nav-link <?= $tab === $k ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-<?= $k ?>" type="button"><?= e($lbl) ?></button></li>
    <?php endforeach; ?>
  </ul>

  <div class="tab-content">
    <!-- Statistika -->
    <div class="tab-pane fade <?= $tab === 'stats' ? 'show active' : '' ?>" id="tab-stats">
      <div class="row g-3 mb-3">
        <?php foreach ([['Buyurtmalar', $stats['orders'], 'bi-receipt'], ['Tushum', money($stats['revenue']), 'bi-cash-coin'], ['Mijozlar', $stats['users'], 'bi-people'], ['Taomlar', $stats['dishes'], 'bi-egg-fried']] as [$l, $v, $ic]): ?>
          <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small"><i class="bi <?= e($ic) ?>"></i> <?= e($l) ?></div><div class="fs-5 fw-bold"><?= e($v) ?></div>
          </div></div></div>
        <?php endforeach; ?>
      </div>
      <div class="row g-3">
        <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-header fw-semibold">Holatlar bo'yicha</div><ul class="list-group list-group-flush">
          <?php foreach (STATUSES as $s): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($s) ?></span><b><?= (int)($byStatus[$s] ?? 0) ?></b></li><?php endforeach; ?>
        </ul></div></div>
        <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-header fw-semibold">Eng ko'p sotilgan 5 taom</div><ul class="list-group list-group-flush">
          <?php foreach ($top as $t): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($t['name']) ?></span><b><?= (int)$t['q'] ?> ta</b></li><?php endforeach; ?>
          <?php if (!$top): ?><li class="list-group-item text-muted">Ma'lumot yo'q</li><?php endif; ?>
        </ul></div></div>
      </div>
    </div>

    <!-- Buyurtmalar -->
    <div class="tab-pane fade <?= $tab === 'orders' ? 'show active' : '' ?>" id="tab-orders">
      <form class="row g-2 mb-3" method="get">
        <input type="hidden" name="tab" value="orders">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Ism, telefon yoki login"></div>
        <div class="col-md-3"><select class="form-select" name="status"><option value="">Barcha holatlar</option>
          <?php foreach (STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><select class="form-select" name="sort">
          <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Yangilari avval</option>
          <option value="old" <?= $sort === 'old' ? 'selected' : '' ?>>Eskilari avval</option>
          <option value="sum" <?= $sort === 'sum' ? 'selected' : '' ?>>Summa bo'yicha</option></select></div>
        <div class="col-md-2"><button class="btn btn-danger w-100">Filtrlash</button></div>
      </form>
      <div class="table-responsive"><table class="table table-sm table-hover align-middle bg-body">
        <thead><tr><th>№</th><th>Mijoz</th><th>Taomlar</th><th>Joy / To'lov</th><th>Summa</th><th>Holat</th><th>Vaqt</th><th></th></tr></thead><tbody>
        <?php foreach ($orders as $o): ?>
          <tr id="order-<?= (int)$o['id'] ?>">
            <td>#<?= (int)$o['id'] ?></td>
            <td><?= e($o['customer']) ?><div class="small text-muted"><?= e($o['phone']) ?> <?= $o['username'] ? '· @' . e($o['username']) : '' ?></div></td>
            <td class="small"><?= e($o['items']) ?></td>
            <td class="small"><?= e($o['place']) ?><br><?= e($o['payment']) ?></td>
            <td class="text-nowrap"><?= e(money((int)$o['total'])) ?></td>
            <td><select class="form-select form-select-sm status-select" data-id="<?= (int)$o['id'] ?>">
              <?php foreach (STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></td>
            <td class="small text-nowrap"><?= e($o['created_at']) ?></td>
            <td><button class="btn btn-sm btn-outline-danger del-order" data-id="<?= (int)$o['id'] ?>" title="O'chirish"><i class="bi bi-trash"></i></button></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="8" class="text-center text-muted py-3">Buyurtmalar topilmadi</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <!-- Taomlar -->
    <div class="tab-pane fade <?= $tab === 'dishes' ? 'show active' : '' ?>" id="tab-dishes">
      <div class="row g-3">
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-body">
          <h2 class="h6 fw-bold" id="dishFormTitle">Yangi taom qo'shish</h2>
          <form id="dishForm" novalidate>
            <input type="hidden" name="id" value="0">
            <div class="mb-2"><input class="form-control form-control-sm" name="name" placeholder="Nomi" maxlength="60" required></div>
            <div class="mb-2"><select class="form-select form-select-sm" name="category">
              <?php foreach (CATEGORIES as $k => [$l]): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="row g-2 mb-2">
              <div class="col"><input class="form-control form-control-sm" name="weight" placeholder="Vazn (400 gr)" maxlength="30"></div>
              <div class="col"><input type="number" class="form-control form-control-sm" name="price" placeholder="Narx" min="1000" max="1000000" required></div>
            </div>
            <div class="mb-2"><input class="form-control form-control-sm" name="description" placeholder="Qisqa tavsif" maxlength="200"></div>
            <div class="mb-2"><input class="form-control form-control-sm" name="image" placeholder="Rasm havolasi (https://…)" maxlength="255"></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked><label class="form-check-label small" for="is_active">Menyuda ko'rsatilsin</label></div>
            <div class="d-flex gap-2"><button class="btn btn-success btn-sm flex-grow-1" type="submit">Saqlash</button><button class="btn btn-outline-secondary btn-sm" type="button" id="dishReset">Tozalash</button></div>
          </form>
        </div></div></div>
        <div class="col-lg-8"><div class="table-responsive"><table class="table table-sm align-middle bg-body">
          <thead><tr><th>№</th><th>Nomi</th><th>Kategoriya</th><th>Narx</th><th>Holat</th><th></th></tr></thead><tbody>
          <?php foreach ($dishes as $d): ?>
            <tr id="dish-<?= (int)$d['id'] ?>">
              <td><?= (int)$d['id'] ?></td><td><?= e($d['name']) ?></td><td><?= e(CATEGORIES[$d['category']][0] ?? $d['category']) ?></td>
              <td class="text-nowrap"><?= e(money((int)$d['price'])) ?></td>
              <td><?= $d['is_active'] ? '<span class="badge text-bg-success">faol</span>' : '<span class="badge text-bg-secondary">yashirin</span>' ?></td>
              <td class="text-nowrap">
                <button class="btn btn-sm btn-outline-primary edit-dish" data-dish="<?= e(json_encode($d, JSON_UNESCAPED_UNICODE)) ?>" title="Tahrirlash"><i class="bi bi-pencil"></i></button>
                <button class="btn btn-sm btn-outline-danger del-dish" data-id="<?= (int)$d['id'] ?>" title="O'chirish"><i class="bi bi-trash"></i></button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody></table></div></div>
      </div>
    </div>

    <!-- Foydalanuvchilar -->
    <div class="tab-pane fade <?= $tab === 'users' ? 'show active' : '' ?>" id="tab-users">
      <div class="table-responsive"><table class="table table-sm bg-body">
        <thead><tr><th>№</th><th>Ism</th><th>Login</th><th>Email</th><th>Telefon</th><th>Rol</th><th>Sana</th></tr></thead><tbody>
        <?php foreach ($users as $u): ?>
          <tr><td><?= (int)$u['id'] ?></td><td><?= e($u['full_name']) ?></td><td>@<?= e($u['username']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= e($u['role']) ?></td><td class="small"><?= e($u['created_at']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
  </div>
</main>
<?php page_foot(); ?>
