<?php
require_once __DIR__ . '/auth.php';
$me = require_login();

$stmt = db()->prepare(
  'SELECT b.*, h.name AS hall_name, r.rating, r.comment
   FROM bookings b
   JOIN halls h ON h.id = b.hall_id
   LEFT JOIN reviews r ON r.booking_id = b.id
   WHERE b.user_id = ?
   ORDER BY b.created_at DESC'
);
$stmt->execute([$me['id']]);
$bookings = $stmt->fetchAll();

$statusLabels = [
  'new'       => ['Новая', 'secondary'],
  'scheduled' => ['Съёмка назначена', 'info'],
  'completed' => ['Завершено', 'success'],
  'cancelled' => ['Отменено', 'danger'],
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Личный кабинет — ContentLab</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <a href="index.php" class="small" style="color:#555;">← На главную</a>
      <h1 class="h3 fw-bold mb-0 mt-1">Здравствуйте, <?= e($me['full_name']) ?></h1>
    </div>
    <div class="d-flex gap-2">
      <a href="booking.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Новая заявка</a>
      <a href="logout.php" class="btn btn-outline-danger">Выйти</a>
    </div>
  </div>

  <?php if (!$bookings): ?>
    <div class="alert alert-secondary">У вас пока нет заявок. <a href="booking.php">Создать первую</a>.</div>
  <?php endif; ?>

  <div class="row g-3">
    <?php foreach ($bookings as $b): [$label, $color] = $statusLabels[$b['status']]; ?>
      <div class="col-12 col-lg-6">
        <div class="card h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h5 class="fw-bold mb-0"><?= e($b['hall_name']) ?></h5>
              <span class="badge text-bg-<?= $color ?>"><?= $label ?></span>
            </div>
            <p class="mb-1"><i class="bi bi-calendar-event"></i> <?= e(date('d.m.Y H:i', strtotime($b['start_datetime']))) ?></p>
            <p class="mb-1"><i class="bi bi-credit-card"></i> <?= $b['payment_method'] === 'sbp' ? 'СБП' : 'Очно' ?></p>
            <?php $opts = $b['options'] ? json_decode($b['options'], true) : []; ?>
            <?php if ($opts): ?>
              <p class="mb-2 small" style="color:#555;">Опции: <?= e(implode(', ', $opts)) ?></p>
            <?php endif; ?>

            <?php if ($b['status'] === 'completed'): ?>
              <?php if ($b['rating']): ?>
                <div class="border-top pt-2 mt-2">
                  <strong>Ваш отзыв:</strong>
                  <span class="text-warning"><?= str_repeat('★', (int)$b['rating']) . str_repeat('☆', 5 - (int)$b['rating']) ?></span>
                  <p class="mb-0 small"><?= e($b['comment']) ?></p>
                </div>
              <?php else: ?>
                <button class="btn btn-outline-warning btn-sm mt-2 review-btn" data-id="<?= (int)$b['id'] ?>">
                  <i class="bi bi-star"></i> Оставить отзыв
                </button>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</main>

<!-- Модалка отзыва -->
<div class="modal fade" id="reviewModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="reviewForm">
        <div class="modal-header">
          <h5 class="modal-title">Отзыв о съёмке</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="booking_id">
          <div class="mb-3">
            <label class="form-label">Оценка</label>
            <select name="rating" class="form-select">
              <option value="5">5 — отлично</option>
              <option value="4">4 — хорошо</option>
              <option value="3">3 — нормально</option>
              <option value="2">2 — плохо</option>
              <option value="1">1 — ужасно</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Комментарий</label>
            <textarea name="comment" class="form-control" rows="3"></textarea>
          </div>
          <div class="alert alert-danger d-none" id="reviewError"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-warning">Отправить</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/booking.js"></script>
</body>
</html>