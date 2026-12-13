<?php
require_once __DIR__ . '/config.php';
$halls = db()->query('SELECT * FROM halls ORDER BY id')->fetchAll();
$user  = current_user();
$reviewsStmt = db()->query(
    "SELECT r.rating, r.comment, u.full_name, h.name AS hall_name 
     FROM reviews r 
     JOIN bookings b ON b.id = r.booking_id 
     JOIN users u ON u.id = b.user_id 
     JOIN halls h ON h.id = b.hall_id 
     WHERE r.is_approved = 1 
     ORDER BY r.created_at DESC LIMIT 6"
);
$reviews = $reviewsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ContentLab — бронирование съёмочных залов</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header style="background:#fff; border-bottom:1px solid #ccc;">
  <nav class="container d-flex align-items-center justify-content-between py-3">
    <a href="index.php" class="navbar-brand fw-bold fs-4" style="color:#222;">Content<span style="color:#0645ad;">Lab</span></a>
    <div class="d-flex gap-2">
      <a href="#halls" class="btn btn-outline-secondary btn-sm d-none d-md-inline">Залы</a>
      <a href="#reviews" class="btn btn-outline-secondary btn-sm d-none d-md-inline">Отзывы</a>
      <?php if ($user): ?>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="admin.php" class="btn btn-warning btn-sm"><i class="bi bi-speedometer2"></i> Админка</a>
        <?php else: ?>
          <a href="cabinet.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person"></i> Кабинет</a>
        <?php endif; ?>
        <a href="logout.php" class="btn btn-danger btn-sm">Выйти</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-outline-secondary btn-sm">Вход</a>
        <a href="register.php" class="btn btn-primary btn-sm">Регистрация</a>
      <?php endif; ?>
    </div>
  </nav>
</header>

<section id="halls" class="container py-5">
  <h1 class="display-5 fw-bold mb-4">Съёмочные залы <span style="color:#0645ad;">ContentLab</span></h1>
  <div id="hallCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
      <?php foreach ($halls as $i => $h): ?>
      <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
        <div class="hall-slide">
          <h2 class="display-6 fw-bold"><?= e($h['name']) ?></h2>
          <p class="lead mb-2"><?= e($h['description']) ?></p>
          <p class="fs-4 mb-3"><?= number_format((float)$h['price_per_hour'], 0, '.', ' ') ?> ₽ / час</p>
          
          <div class="d-flex gap-2">
            <a href="booking.php?hall=<?= (int)$h['id'] ?>" class="btn btn-primary">Забронировать</a>
            <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#hallModal<?= $h['id'] ?>">Подробнее</button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#hallCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon" style="filter:invert(1);"></span></button>
    <button class="carousel-control-next" type="button" data-bs-target="#hallCarousel" data-bs-slide="next"><span class="carousel-control-next-icon" style="filter:invert(1);"></span></button>
  </div>
</section>

<?php foreach ($halls as $h): ?>
<div class="modal fade" id="hallModal<?= $h['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= e($h['name']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="bg-light d-flex align-items-center justify-content-center h-100" style="min-height: 200px;">
              <span class="text-secondary">Фото зала (заглушка)</span>
            </div>
          </div>
          <div class="col-md-6">
            <ul class="list-unstyled">
              <li class="mb-2"><strong>Площадь:</strong> <?= $h['area'] ? $h['area'] . ' м²' : 'Не указана' ?></li>
              <li class="mb-2"><strong>Высота потолков:</strong> <?= $h['ceiling_height'] ? $h['ceiling_height'] . ' м' : 'Не указана' ?></li>
              <li class="mb-2"><strong>Стоимость:</strong> <?= number_format((float)$h['price_per_hour'], 0, '.', ' ') ?> ₽ / час</li>
              <li class="mb-3"><strong>Базовое оборудование:</strong><br> <?= nl2br(e($h['base_equipment'] ?: 'Стандартный набор')) ?></li>
              <li class="mb-3"><strong>Правила:</strong><br> <?= nl2br(e($h['rules'] ?: 'Стандартные правила студии')) ?></li>
            </ul>
            <a href="booking.php?hall=<?= (int)$h['id'] ?>" class="btn btn-primary w-100">Забронировать этот зал</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

<section id="reviews" class="container py-5">
  <h2 class="fw-bold mb-4">Отзывы наших клиентов</h2>
  <?php if (!$reviews): ?>
    <p class="text-secondary">Пока нет опубликованных отзывов.</p>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($reviews as $r): ?>
        <div class="col-12 col-md-6 col-lg-4">
          <div class="card h-100 p-3">
            <div class="text-warning mb-2">
              <?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?>
            </div>
            <p class="mb-3">"<?= e($r['comment']) ?>"</p>
            <div class="mt-auto">
              <strong><?= e($r['full_name']) ?></strong><br>
              <span class="small text-secondary">Зал: <?= e($r['hall_name']) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section id="advantages" class="container py-5">
  <h2 class="fw-bold mb-4">Почему ContentLab</h2>
  <div class="row g-4">
    <?php
    $adv = [
      ['bi-lightning-charge', 'Быстрое бронирование', 'Оформите заявку за 2 минуты — мы подтвердим в течение дня.'],
      ['bi-camera-reels', 'Профессиональный свет', 'Базовый, RGB и дым-машина — всё включено в опции.'],
      ['bi-cash-coin', 'Гибкая оплата', 'Очно в студии или переводом по СБП.'],
      ['bi-clock-history', 'Гибкий график', 'Работаем ежедневно с 09:00 до 22:00.'],
    ];
    foreach ($adv as [$icon, $title, $text]): ?>
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card h-100 p-3 card-hover">
          <i class="bi <?= $icon ?> fs-1" style="color:#0645ad;"></i>
          <h5 class="fw-bold"><?= $title ?></h5>
          <p style="color:#555;" class="mb-0"><?= $text ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<footer style="background:#fff; border-top:1px solid #ccc;" class="mt-5 py-4">
  <div class="container d-flex flex-column flex-md-row justify-content-between gap-3 small" style="color:#555;">
    <div>
      <strong style="color:#222;">ContentLab</strong><br>
      Москва, ул. Съёмочная, 1<br>
      +7(495)000-00-00 · hello@contentlab.ru
    </div>
    <div>Режим работы: ежедневно 09:00–22:00</div>
    <div class="d-flex flex-column gap-1">
      <a href="legal/privacy.php" target="_blank">Политика обработки ПДн</a>
      <a href="legal/consent.php" target="_blank">Согласие на обработку ПДн</a>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>