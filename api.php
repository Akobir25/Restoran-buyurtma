<?php
// api.php — barcha AJAX so'rovlar uchun yagona nuqta (JSON javob qaytaradi)
require __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) csrf_check();

function need_login(): array {
    $u = current_user();
    if (!$u) json_out(['ok' => false, 'error' => 'Avval tizimga kiring.'], 401);
    return $u;
}
function need_admin(): void {
    if (!is_admin()) json_out(['ok' => false, 'error' => 'Ruxsat yo\'q.'], 403);
}

try {
    switch ($action) {

    // AJAX-1: menyuni qidirish / filtrlash / saralash
    case 'search':
        $q   = mb_substr(clean($_GET['q'] ?? ''), 0, 50);
        $cat = $_GET['cat'] ?? 'all';
        $sort = $_GET['sort'] ?? '';
        $sql = 'SELECT * FROM dishes WHERE is_active = 1';
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (name LIKE :q1 OR description LIKE :q2)';
            $p[':q1'] = "%$q%";
            $p[':q2'] = "%$q%";
        }
        if (isset(CATEGORIES[$cat])) {
            $sql .= ' AND category = :c';
            $p[':c'] = $cat;
        }
        $order = ['price_asc' => 'price ASC', 'price_desc' => 'price DESC', 'name' => 'name ASC'][$sort] ?? 'id ASC';
        $sql .= " ORDER BY $order";
        $st = db()->prepare($sql);
        $st->execute($p);
        $rows = $st->fetchAll();
        json_out(['ok' => true, 'html' => render_cards($rows), 'count' => count($rows)]);

    // AJAX-2: login bandligini tekshirish
    case 'check_username':
        $u = clean($_GET['u'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $u)) {
            json_out(['ok' => true, 'valid' => false, 'available' => false]);
        }
        $st = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $st->execute([$u]);
        json_out(['ok' => true, 'valid' => true, 'available' => (int)$st->fetchColumn() === 0]);

    // AJAX-3: buyurtma berish (sahifa yangilanmaydi)
    case 'place_order':
        if (!$isPost) json_out(['ok' => false, 'error' => 'POST kerak.'], 405);
        $user = need_login();
        $in = json_decode(file_get_contents('php://input'), true);
        if (!is_array($in)) json_out(['ok' => false, 'error' => 'Noto\'g\'ri so\'rov.'], 400);

        $customer = clean($in['customer'] ?? '');
        $phone    = norm_phone(clean($in['phone'] ?? ''));
        $place    = clean($in['place'] ?? '');
        $payment  = clean($in['payment'] ?? '');
        $items    = is_array($in['items'] ?? null) ? $in['items'] : [];

        if (!valid_name($customer)) json_out(['ok' => false, 'error' => 'Ism noto\'g\'ri kiritilgan.']);
        if (!valid_phone($phone))   json_out(['ok' => false, 'error' => 'Telefon formati: +998901234567.']);
        if (!in_array($place, ['Zal — 4-stol', 'VIP Kabina #2', 'Yetkazib berish'], true)) json_out(['ok' => false, 'error' => 'Xizmat joyi noto\'g\'ri.']);
        if (!in_array($payment, ['Click / Payme', 'Uzcard / Humo', 'Naqd pul'], true)) json_out(['ok' => false, 'error' => 'To\'lov turi noto\'g\'ri.']);

        $qty = [];
        foreach ($items as $it) {
            $id = (int)($it['id'] ?? 0);
            $n  = (int)($it['qty'] ?? 0);
            if ($id > 0 && $n >= 1 && $n <= 20) $qty[$id] = ($qty[$id] ?? 0) + $n;
        }
        if (!$qty) json_out(['ok' => false, 'error' => 'Savatcha bo\'sh.']);

        // narxlar mijozdan emas, bazadan olinadi
        $ph = implode(',', array_fill(0, count($qty), '?'));
        $st = db()->prepare("SELECT id, name, price FROM dishes WHERE is_active = 1 AND id IN ($ph)");
        $st->execute(array_keys($qty));
        $dishes = $st->fetchAll();
        if (count($dishes) !== count($qty)) json_out(['ok' => false, 'error' => 'Ba\'zi taomlar mavjud emas.']);

        $sub = 0;
        foreach ($dishes as $d) $sub += (int)$d['price'] * $qty[(int)$d['id']];
        $srv = (int)round($sub * 0.10);

        $pdo = db();
        $pdo->beginTransaction();
        $o = $pdo->prepare('INSERT INTO orders (user_id, customer, phone, place, payment, subtotal, service, total) VALUES (?,?,?,?,?,?,?,?)');
        $o->execute([$user['id'], $customer, $phone, $place, $payment, $sub, $srv, $sub + $srv]);
        $oid = (int)$pdo->lastInsertId();
        $li = $pdo->prepare('INSERT INTO order_items (order_id, dish_id, name, price, qty) VALUES (?,?,?,?,?)');
        foreach ($dishes as $d) $li->execute([$oid, $d['id'], $d['name'], $d['price'], $qty[(int)$d['id']]]);
        $pdo->commit();
        json_out(['ok' => true, 'order_id' => $oid, 'total' => $sub + $srv]);

    // AJAX-4: foydalanuvchining o'z buyurtmalari
    case 'my_orders':
        $user = need_login();
        $st = db()->prepare(
            'SELECT o.id, o.total, o.status, o.place, o.created_at,
                    (SELECT GROUP_CONCAT(CONCAT(oi.name, " ×", oi.qty) SEPARATOR ", ") FROM order_items oi WHERE oi.order_id = o.id) AS items
             FROM orders o WHERE o.user_id = ? ORDER BY o.id DESC LIMIT 20'
        );
        $st->execute([$user['id']]);
        $rows = $st->fetchAll();
        if (!$rows) json_out(['ok' => true, 'html' => '<div class="text-center text-muted py-4">Hali buyurtma bermagansiz.</div>']);
        $h = '<div class="table-responsive"><table class="table table-sm table-striped align-middle"><thead><tr><th>№</th><th>Taomlar</th><th>Joy</th><th>Summa</th><th>Holat</th><th>Vaqt</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $h .= '<tr><td>#' . (int)$r['id'] . '</td><td class="small">' . e($r['items']) . '</td><td class="small">' . e($r['place'])
                . '</td><td class="text-nowrap">' . e(money((int)$r['total'])) . '</td><td><span class="badge text-bg-secondary">' . e($r['status'])
                . '</span></td><td class="small text-nowrap">' . e($r['created_at']) . '</td></tr>';
        }
        json_out(['ok' => true, 'html' => $h . '</tbody></table></div>']);

    // AJAX-5: jonli statistika (har 15 soniyada so'raladi)
    case 'stats':
        $n = (int)db()->query('SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()')->fetchColumn();
        json_out(['ok' => true, 'today' => $n]);

    // AJAX-6: admin — buyurtma holatini o'zgartirish (UPDATE)
    case 'admin_status':
        need_admin();
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if ($id < 1 || !in_array($status, STATUSES, true)) json_out(['ok' => false, 'error' => 'Noto\'g\'ri ma\'lumot.']);
        $st = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $st->execute([$status, $id]);
        json_out(['ok' => true]);

    // AJAX-7: admin — buyurtmani o'chirish (DELETE)
    case 'admin_delete_order':
        need_admin();
        $id = (int)($_POST['id'] ?? 0);
        $st = db()->prepare('DELETE FROM orders WHERE id = ?');
        $st->execute([$id]);
        json_out(['ok' => true]);

    // AJAX-8: admin — taom qo'shish (INSERT) yoki tahrirlash (UPDATE)
    case 'admin_dish_save':
        need_admin();
        $id    = (int)($_POST['id'] ?? 0);
        $name  = clean($_POST['name'] ?? '');
        $cat   = $_POST['category'] ?? '';
        $desc  = clean($_POST['description'] ?? '');
        $wt    = clean($_POST['weight'] ?? '');
        $price = (int)($_POST['price'] ?? 0);
        $img   = trim((string)($_POST['image'] ?? ''));
        $act   = isset($_POST['is_active']) ? 1 : 0;

        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) json_out(['ok' => false, 'error' => 'Nom 2–60 belgi bo\'lsin.']);
        if (!isset(CATEGORIES[$cat])) json_out(['ok' => false, 'error' => 'Kategoriya noto\'g\'ri.']);
        if ($price < 1000 || $price > 1000000) json_out(['ok' => false, 'error' => 'Narx 1 000 – 1 000 000 oralig\'ida bo\'lsin.']);
        if (mb_strlen($desc) > 200 || mb_strlen($wt) > 30) json_out(['ok' => false, 'error' => 'Tavsif yoki vazn juda uzun.']);
        if ($img !== '' && (!filter_var($img, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $img) || strlen($img) > 255)) {
            json_out(['ok' => false, 'error' => 'Rasm havolasi noto\'g\'ri (http/https).']);
        }
        if ($id > 0) {
            $st = db()->prepare('UPDATE dishes SET name=?, category=?, description=?, weight=?, price=?, image=?, is_active=? WHERE id=?');
            $st->execute([$name, $cat, $desc, $wt, $price, $img, $act, $id]);
        } else {
            $st = db()->prepare('INSERT INTO dishes (name, category, description, weight, price, image, is_active) VALUES (?,?,?,?,?,?,?)');
            $st->execute([$name, $cat, $desc, $wt, $price, $img, $act]);
        }
        json_out(['ok' => true]);

    // AJAX-9: admin — taomni o'chirish (DELETE)
    case 'admin_dish_delete':
        need_admin();
        $st = db()->prepare('DELETE FROM dishes WHERE id = ?');
        $st->execute([(int)($_POST['id'] ?? 0)]);
        json_out(['ok' => true]);

    default:
        json_out(['ok' => false, 'error' => 'Noma\'lum amal.'], 400);
    }
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok' => false, 'error' => 'Server xatosi. Keyinroq urinib ko\'ring.'], 500);
}
