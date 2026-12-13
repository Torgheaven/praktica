<?php
require_once __DIR__ . '/auth.php';
$me = require_login();
$halls = db()->query('SELECT * FROM halls ORDER BY id')->fetchAll();
$services = db()->query('SELECT * FROM services WHERE is_active = 1')->fetchAll();
$selectedHall = (int)($_GET['hall'] ?? 0);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Новая заявка — ContentLab</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container py-5" style="max-width: 900px;">
  <a href="cabinet.php" class="small" style="color:#555;">← В кабинет</a>
  <h1 class="h3 fw-bold my-3">Новая заявка</h1>

  <form id="bookingForm" novalidate>
    <div class="row g-4">

      <div class="col-12 col-lg-7">
        <div class="card p-3 mb-3">
          <label class="form-label fw-bold">1. Выберите зал</label>
          <select name="hall_id" id="hallSelect" class="form-select mb-2">
            <?php foreach ($halls as $h): ?>
              <option value="<?= (int)$h['id'] ?>" data-price="<?= (float)$h['price_per_hour'] ?>" <?= $h['id'] == $selectedHall ? 'selected' : '' ?>>
                <?= e($h['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label class="form-label fw-bold mt-3">2. Дата и время</label>
          <div class="row g-2">
            <div class="col-12">
              <input type="date" name="date" id="dateInput" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-6">
              <input type="time" name="time" id="timeInput" class="form-control" min="09:00" max="22:00" value="10:00">
            </div>
            <div class="col-6">
              <select name="duration" id="durationInput" class="form-select">
                <?php for ($i = 1; $i <= 12; $i++): ?>
                  <option value="<?= $i ?>"><?= $i ?> час(ов)</option>
                <?php endfor; ?>
              </select>
            </div>
          </div>
          <div class="invalid-feedback d-block" data-err="date"></div>
          <div class="text-danger small mt-2 d-none" id="slotError">Это время уже занято, выберите другое.</div>

          <label class="form-label fw-bold mt-3">3. Дополнительные услуги</label>
          <?php foreach ($services as $s): ?>
            <div class="form-check">
              <input class="form-check-input service-checkbox" type="checkbox" name="options[]" value="<?= (int)$s['id'] ?>" data-price="<?= (float)$s['price'] ?>" id="srv_<?= $s['id'] ?>">
              <label class="form-check-label" for="srv_<?= $s['id'] ?>">
                <?= e($s['name']) ?> (+<?= number_format((float)$s['price'], 0, '.', ' ') ?> ₽)
              </label>
            </div>
          <?php endforeach; ?>

          <label class="form-label fw-bold mt-3">4. Способ оплаты</label>
          <select name="payment_method" class="form-select">
            <option value="onsite">При очном посещении</option>
            <option value="sbp">Перевод по СБП</option>
          </select>

          <label class="form-label fw-bold mt-3">5. Промокод</label>
          <input type="text" name="promocode" id="promocodeInput" class="form-control" placeholder="Введите промокод (если есть)">
        </div>
      </div>

      <div class="col-12 col-lg-5">
        <div class="card p-3 mb-3 sticky-top" style="top: 20px;">
          <h5 class="fw-bold mb-3">Итого</h5>
          <div class="d-flex justify-content-between mb-1"><span>Аренда:</span> <span id="calcBase">0 ₽</span></div>
          <div class="d-flex justify-content-between mb-1"><span>Услуги:</span> <span id="calcServices">0 ₽</span></div>
          <div class="d-flex justify-content-between mb-1 text-success d-none" id="calcDiscountRow"><span>Скидка:</span> <span id="calcDiscount">0 ₽</span></div>
          <hr>
          <div class="d-flex justify-content-between fs-4 fw-bold"><span>К оплате:</span> <span id="calcTotal">0 ₽</span></div>
          
          <div class="alert alert-danger d-none mt-3" id="formError"></div>
          <button class="btn btn-primary w-100 mt-3" type="submit" id="submitBtn">
            <span class="spinner-border spinner-border-sm d-none" id="bookSpinner"></span>
            Отправить заявку
          </button>
        </div>
      </div>
    </div>

    <div class="card p-3 mt-3">
      <h5 class="fw-bold">Занятость зала на <span id="scheduleDateLabel"><?= date('d.m.Y') ?></span></h5>
      <div id="scheduleGrid" class="d-flex flex-wrap gap-1 mt-2">

        <div class="text-secondary small">Загрузка...</div>
      </div>
    </div>
  </form>
</main>
<script src="assets/booking.js"></script>
</body>
</html>