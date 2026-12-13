<?php
require_once __DIR__ . '/auth.php';
$me = require_login();

$stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$me['id']]);
$user = $stmt->fetch();
$stmt = db()->prepare(
  'SELECT b.*, h.name AS hall_name, r.id as review_id, r.rating, r.comment, r.is_approved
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

<header style="background:#fff; border-bottom:1px solid #ccc;">
  <nav class="container d-flex align-items-center justify-content-between py-3">
    <a href="index.php" class="navbar-brand fw-bold fs-4" style="color:#222;">Content<span style="color:#0645ad;">Lab</span></a>
    <div class="d-flex gap-3 align-items-center">
      <a href="#" class="text-dark position-relative text-decoration-none" id="notifBell" data-bs-toggle="modal" data-bs-target="#notifModal">
        <i class="bi bi-bell fs-5"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="notifCount">0</span>
      </a>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Выйти</a>
    </div>
  </nav>
</header>

<main class="container py-4">
  <h2 class="h4 fw-bold mb-4">Здравствуйте, <?= e($user['full_name']) ?></h2>

  <ul class="nav nav-tabs mb-4" id="cabinetTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="bookings-tab" data-bs-toggle="tab" data-bs-target="#bookings" type="button" role="tab">Мои заявки</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">Мои отзывы</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">Профиль</button>
    </li>
  </ul>

  <div class="tab-content" id="cabinetTabsContent">
    <div class="tab-pane fade show active" id="bookings" role="tabpanel">
      <div class="row g-3">
        <?php if (!$bookings): ?>
          <div class="col-12"><div class="alert alert-secondary">У вас пока нет заявок. <a href="booking.php">Создать первую</a>.</div></div>
        <?php endif; ?>
        
        <?php foreach ($bookings as $b): [$label, $color] = $statusLabels[$b['status']]; ?>
          <div class="col-12 col-lg-6">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <h5 class="fw-bold mb-0">Заявка #<?= $b['id'] ?> — <?= e($b['hall_name']) ?></h5>
                  <span class="badge text-bg-<?= $color ?>"><?= $label ?></span>
                </div>
                <p class="mb-1"><i class="bi bi-calendar-event"></i> <?= e(date('d.m.Y H:i', strtotime($b['start_datetime']))) ?> (<?= $b['duration_hours'] ?> ч.)</p>
                <p class="mb-1"><i class="bi bi-cash-coin"></i> Итого: <?= number_format((float)$b['total_price'], 0, '.', ' ') ?> ₽</p>
                
                <div class="mt-3 d-flex gap-2 flex-wrap">
                  <?php if ($b['status'] === 'new' || $b['status'] === 'scheduled'): ?>
                    <?php 
                      $hoursLeft = (strtotime($b['start_datetime']) - time()) / 3600;
                      if ($hoursLeft > 24): 
                    ?>
                      <button class="btn btn-sm btn-outline-primary edit-booking-btn" data-id="<?= $b['id'] ?>" data-date="<?= date('Y-m-d', strtotime($b['start_datetime'])) ?>" data-time="<?= date('H:i', strtotime($b['start_datetime'])) ?>" data-duration="<?= $b['duration_hours'] ?>">
                        <i class="bi bi-pencil"></i> Перенести
                      </button>
                      <button class="btn btn-sm btn-outline-danger cancel-booking-btn" data-id="<?= $b['id'] ?>">
                        <i class="bi bi-x-circle"></i> Отменить
                      </button>
                    <?php else: ?>
                      <span class="text-muted small">Отмена/перенос недоступны (менее 24 ч)</span>
                    <?php endif; ?>
                  <?php endif; ?>

                  <?php if ($b['status'] === 'completed'): ?>
                    <?php if ($b['review_id']): ?>
                      <span class="text-success small"><i class="bi bi-check-circle"></i> Отзыв оставлен</span>
                    <?php else: ?>
                      <button class="btn btn-sm btn-warning review-btn" data-id="<?= (int)$b['id'] ?>">
                        <i class="bi bi-star"></i> Оставить отзыв
                      </button>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="tab-pane fade" id="reviews" role="tabpanel">
      <div class="row g-3">
        <?php 
        $hasReviews = false;
        foreach ($bookings as $b) {
          if ($b['review_id']) {
            $hasReviews = true;
            ?>
            <div class="col-12 col-lg-6">
              <div class="card p-3">
                <div class="d-flex justify-content-between mb-2">
                  <strong><?= e($b['hall_name']) ?></strong>
                  <span class="text-warning"><?= str_repeat('★', (int)$b['rating']) . str_repeat('☆', 5 - (int)$b['rating']) ?></span>
                </div>
                <p class="mb-2"><?= e($b['comment']) ?></p>
                <div class="d-flex justify-content-between align-items-center">
                  <span class="badge <?= $b['is_approved'] ? 'bg-success' : 'bg-secondary' ?>"><?= $b['is_approved'] ? 'Опубликован' : 'На модерации' ?></span>
                  <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary edit-review-btn" data-bid="<?= $b['id'] ?>" data-rating="<?= $b['rating'] ?>" data-comment="<?= e($b['comment']) ?>">Изменить</button>
                    <button class="btn btn-sm btn-outline-danger delete-review-btn" data-bid="<?= $b['id'] ?>">Удалить</button>
                  </div>
                </div>
              </div>
            </div>
            <?php
          }
        }
        if (!$hasReviews) echo '<div class="col-12"><div class="alert alert-secondary">У вас пока нет отзывов.</div></div>';
        ?>
      </div>
    </div>

    <div class="tab-pane fade" id="profile" role="tabpanel">
      <div class="row g-4">
        <div class="col-12 col-md-6">
          <div class="card p-4">
            <h5 class="fw-bold mb-3">Контактные данные</h5>
            <form id="profileForm">
              <div class="mb-3">
                <label class="form-label">ФИО (не меняется)</label>
                <input type="text" class="form-control" value="<?= e($user['full_name']) ?>" disabled>
              </div>
              <div class="mb-3">
                <label class="form-label">Телефон</label>
                <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>" placeholder="+7(999)123-45-67">
                <div class="invalid-feedback" data-err="phone"></div>
              </div>
              <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>">
                <div class="invalid-feedback" data-err="email"></div>
              </div>
              <button type="submit" class="btn btn-primary w-100">Сохранить изменения</button>
            </form>
          </div>
        </div>
        
        <div class="col-12 col-md-6">
          <div class="card p-4">
            <h5 class="fw-bold mb-3">Смена пароля</h5>
            <form id="passwordForm">
              <div class="mb-3">
                <label class="form-label">Текущий пароль</label>
                <input type="password" name="old_password" class="form-control">
                <div class="invalid-feedback" data-err="old_password"></div>
              </div>
              <div class="mb-3">
                <label class="form-label">Новый пароль</label>
                <input type="password" name="new_password" class="form-control" placeholder="минимум 8 символов">
                <div class="invalid-feedback" data-err="new_password"></div>
              </div>
              <button type="submit" class="btn btn-warning w-100">Изменить пароль</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<div class="modal fade" id="notifModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Уведомления</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="notifList">
        <div class="text-center text-secondary py-3"><div class="spinner-border spinner-border-sm"></div> Загрузка...</div>
      </div>
    </div>
  </div>
</div>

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
            <textarea name="comment" class="form-control" rows="3" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-warning">Отправить</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="editBookingModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="editBookingForm">
        <div class="modal-header">
          <h5 class="modal-title">Перенос съемки</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="booking_id">
          <div class="mb-3">
            <label class="form-label">Новая дата</label>
            <input type="date" name="new_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Новое время</label>
            <input type="time" name="new_time" class="form-control" min="09:00" max="22:00" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Длительность (часов)</label>
            <input type="number" name="new_duration" class="form-control" min="1" max="12" required>
          </div>
          <div class="alert alert-danger d-none" id="editBookingError"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-primary">Сохранить</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="editReviewModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="editReviewForm">
        <div class="modal-header">
          <h5 class="modal-title">Редактирование отзыва</h5>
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
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-warning">Обновить</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/cabinet.js"></script>
</body>
</html>