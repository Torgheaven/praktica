<?php
require_once __DIR__ . '/auth.php';
$me = require_login();
$halls = db()->query('SELECT * FROM halls ORDER BY id')->fetchAll();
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
<main class="container py-5" style="max-width: 640px;">
  <a href="cabinet.php" class="small" style="color:#555;">← В кабинет</a>
  <h1 class="h3 fw-bold my-3">Новая заявка</h1>

  <form id="bookingForm" novalidate>
    <div class="mb-3">
      <label class="form-label">Съёмочный зал</label>
      <select name="hall_id" class="form-select">
        <?php foreach ($halls as $h): ?>
          <option value="<?= (int)$h['id'] ?>" <?= $h['id'] == $selectedHall ? 'selected' : '' ?>>
            <?= e($h['name']) ?> — <?= number_format((float)$h['price_per_hour'], 0, '.', ' ') ?> ₽/час
          </option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback" data-err="hall_id"></div>
    </div>

    <div class="mb-3">
      <label class="form-label">Дополнительные опции</label>
      <select name="options[]" class="form-select" multiple size="3">
        <option value="Базовый свет">Базовый свет</option>
        <option value="Цветной свет RGB">Цветной свет RGB</option>
        <option value="Дым-машина">Дым-машина</option>
      </select>
      <div class="form-text">Можно выбрать несколько (Ctrl/Cmd + клик).</div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-12 col-md-6">
        <label class="form-label">Дата съёмки</label>
        <input type="date" name="date" class="form-control" min="<?= date('Y-m-d') ?>">
        <div class="invalid-feedback" data-err="date"></div>
      </div>
      <div class="col-12 col-md-6">
        <label class="form-label">Время начала</label>
        <input type="time" name="time" class="form-control" min="09:00" max="22:00">
        <div class="invalid-feedback" data-err="time"></div>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Способ оплаты</label>
      <select name="payment_method" class="form-select">
        <option value="onsite">При очном посещении</option>
        <option value="sbp">Перевод по СБП</option>
      </select>
    </div>

    <div class="alert alert-danger d-none" id="formError"></div>
    <button class="btn btn-primary w-100" type="submit">
      <span class="spinner-border spinner-border-sm d-none" id="bookSpinner"></span>
      Отправить заявку
    </button>
  </form>
</main>
<script src="assets/booking.js"></script>
</body>
</html>