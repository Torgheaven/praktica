<?php
require_once __DIR__ . '/auth.php';

$me = current_user();

if (!$me || $me['role'] !== 'admin'):
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход администратора — ContentLab</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container py-5" style="max-width: 420px;">
  <a href="index.php" class="navbar-brand fw-bold fs-4 d-inline-block mb-4" style="color:#222;">Content<span style="color:#0645ad;">Lab</span> / admin</a>
  <h1 class="h4 fw-bold mb-4">Вход администратора</h1>
  <form id="loginForm" novalidate>
    <div class="mb-3">
      <label class="form-label">Логин</label>
      <input name="login" class="form-control">
      <div class="invalid-feedback" data-err="login"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Пароль</label>
      <input type="password" name="password" class="form-control">
      <div class="invalid-feedback" data-err="password"></div>
    </div>
    <div class="alert alert-danger d-none" id="formError"></div>
    <button class="btn btn-warning w-100" type="submit">
      <span class="spinner-border spinner-border-sm d-none" id="loginSpinner"></span>
      Войти
    </button>
  </form>
</main>
<script src="assets/auth.js"></script>
</body>
</html>
<?php
exit;
endif;

$halls = db()->query('SELECT id, name FROM halls ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Админка — ContentLab</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container-fluid py-4 px-3 px-lg-5">

  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <a href="index.php" class="small" style="color:#555;">← На сайт</a>
      <h1 class="h3 fw-bold mb-0 mt-1">Панель администратора</h1>
    </div>
    <a href="logout.php" class="btn btn-outline-danger btn-sm">Выйти</a>
  </div>

  <div class="row g-3 mb-4" id="kpiRow">
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="small" style="color:#555;">Всего заявок</div><div class="fs-2 fw-bold" id="kpiTotal">—</div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="small" style="color:#555;">Новых</div><div class="fs-2 fw-bold" style="color:#b8860b;" id="kpiNew">—</div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="small" style="color:#555;">Съёмок сегодня</div><div class="fs-2 fw-bold" style="color:#0d6efd;" id="kpiToday">—</div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="small" style="color:#555;">Оплачено, %</div><div class="fs-2 fw-bold" style="color:#198754;" id="kpiPaid">—</div></div></div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-12 col-lg-5"><div class="card p-3"><h6 class="fw-bold">Популярность залов</h6><canvas id="pieChart" height="220"></canvas></div></div>
    <div class="col-12 col-lg-7"><div class="card p-3"><h6 class="fw-bold">Динамика заявок по дням недели</h6><canvas id="lineChart" height="220"></canvas></div></div>
  </div>

  <div class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-12 col-md-3">
        <label class="form-label small">Поиск (ФИО / телефон)</label>
        <input id="fSearch" class="form-control form-control-sm" placeholder="Иванов / +7...">
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small">Статус</label>
        <select id="fStatus" class="form-select form-select-sm">
          <option value="">Все</option>
          <option value="new">Новая</option>
          <option value="scheduled">Съёмка назначена</option>
          <option value="completed">Завершено</option>
          <option value="cancelled">Отменено</option>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small">Зал</label>
        <select id="fHall" class="form-select form-select-sm">
          <option value="">Все</option>
          <?php foreach ($halls as $h): ?>
            <option value="<?= (int)$h['id'] ?>"><?= e($h['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small">Дата съёмки</label>
        <input type="date" id="fDate" class="form-control form-control-sm">
      </div>
      <div class="col-6 col-md-3 d-flex gap-2">
        <button id="fReset" class="btn btn-outline-secondary btn-sm w-100">Сбросить</button>
        <button id="viewToggle" class="btn btn-outline-info btn-sm w-100" data-view="table">
          <i class="bi bi-grid"></i> Карточки
        </button>
      </div>
    </div>
  </div>

  <div id="bookingsContainer">
    <div class="text-center py-5" style="color:#555;"><div class="spinner-border"></div> Загрузка…</div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/admin.js"></script>
</body>
</html>