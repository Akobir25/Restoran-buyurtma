<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

// SELECT: faol taomlarni bazadan olish
$dishes = db()->query('SELECT * FROM dishes WHERE is_active = 1 ORDER BY id')->fetchAll();
$user = current_user();

page_head('Onlayn taomnoma');
?>
<header class="bg-body border-bottom py-3 mb-4">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
    <div>
      <h1 class="h4 fw-bold mb-1">Onlayn taomnoma va tezkor buyurtma tizimi</h1>
      <p class="text-muted small mb-0">Milliy taomlar, Fast Food va salqin ichimliklarni stolga yoki yetkazib berishga buyurtma qiling</p>
    </div>
    <div class="d-flex gap-2">
      <span class="badge text-bg-success py-2 px-3"><i class="bi bi-lightning-charge"></i> 15-25 daqiqada tayyor</span>
      <span class="badge text-bg-secondary py-2 px-3">10% xizmat haqi</span>
    </div>
  </div>
</header>

<main class="container">
  <div class="row g-4">
    <section class="col-12 col-lg-8">
      <div class="row g-2 mb-3">
        <div class="col-12 col-md-7">
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" id="searchInput" class="form-control" placeholder="Taom nomi yoki tarkibi bo'yicha qidirish…" maxlength="50">
          </div>
        </div>
        <div class="col-12 col-md-5">
          <select id="sortSelect" class="form-select">
            <option value="">Saralash: standart</option>
            <option value="price_asc">Narx: arzondan qimmatga</option>
            <option value="price_desc">Narx: qimmatdan arzonga</option>
            <option value="name">Nomi bo'yicha (A–Z)</option>
          </select>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-2 mb-3" id="categoryButtons">
        <button type="button" class="btn btn-danger rounded-pill px-3 fw-semibold cat-btn active" data-cat="all">Barchasi</button>
        <?php foreach (CATEGORIES as $key => [$label]): ?>
          <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold cat-btn" data-cat="<?= e($key) ?>"><?= e($label) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="small text-muted mb-2">Topildi: <b id="resultCount"><?= count($dishes) ?></b> ta taom</div>

      <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3" id="menuGrid">
        <?= render_cards($dishes) ?>
      </div>
    </section>

    <aside class="col-12 col-lg-4" id="cartSection">
      <div class="card border-0 shadow-sm rounded-4 sticky-lg-top cart-box">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="h5 fw-bold mb-0"><i class="bi bi-bag-check text-danger"></i> Joriy Buyurtma</h3>
            <button type="button" class="btn btn-link btn-sm text-decoration-none text-muted p-0" id="clearCartBtn">Tozalash</button>
          </div>
          <div id="cartItems" class="small text-muted mb-3">Savatcha bo'sh</div>
          <div class="border-top pt-3 mb-3 small">
            <div class="d-flex justify-content-between mb-1"><span>Taomlar:</span><span id="subtotalText" class="fw-semibold">0 so'm</span></div>
            <div class="d-flex justify-content-between mb-2"><span>Xizmat haqi (10%):</span><span id="serviceText" class="fw-semibold">0 so'm</span></div>
            <div class="d-flex justify-content-between fs-6 fw-bold text-danger border-top pt-2"><span>Jami to'lov:</span><span id="totalText">0 so'm</span></div>
          </div>

          <?php if (!$user): ?>
            <div class="alert alert-warning small mb-0">
              Buyurtma berish uchun <a href="login.php" class="alert-link">tizimga kiring</a>
              yoki <a href="register.php" class="alert-link">ro'yxatdan o'ting</a>.
            </div>
          <?php else: ?>
          <form id="orderForm" autocomplete="off" novalidate>
            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1" for="f_customer">Mijoz ismi</label>
              <input type="text" id="f_customer" name="customer" class="form-control form-control-sm" value="<?= e($user['full_name']) ?>" maxlength="60" required>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1" for="f_phone">Telefon</label>
              <input type="tel" id="f_phone" name="phone" class="form-control form-control-sm" placeholder="+998901234567" maxlength="17" required>
              <div class="invalid-feedback">Format: +998901234567</div>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1" for="f_place">Xizmat joyi</label>
              <select name="place" id="f_place" class="form-select form-select-sm">
                <optgroup label="Restoran ichida">
                  <option value="Zal — 4-stol" selected>Zal — 4-stol</option>
                  <option value="VIP Kabina #2">VIP Kabina #2</option>
                </optgroup>
                <optgroup label="Tashqariga">
                  <option value="Yetkazib berish">Yetkazib berish (Dostavka)</option>
                </optgroup>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold mb-1" for="f_payment">To'lov turi</label>
              <select name="payment" id="f_payment" class="form-select form-select-sm">
                <option value="Click / Payme" selected>Click / Payme (QR-kod)</option>
                <option value="Uzcard / Humo">Uzcard / Humo terminal</option>
                <option value="Naqd pul">Naqd pul</option>
              </select>
            </div>
            <button type="submit" class="btn btn-success w-100 fw-bold py-2 rounded-3" id="orderBtn">Buyurtmani tasdiqlash</button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </aside>
  </div>
</main>
<?php page_foot(); ?>
