<?php
require_once __DIR__ . '/config.php';
if (current_user()) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход — ContentLab</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container py-5" style="max-width: 480px;">
  <a href="index.php" class="navbar-brand fw-bold fs-4 d-inline-block mb-4" style="color:#222;">Content<span style="color:#0645ad;">Lab</span></a>
  <h1 class="h3 fw-bold mb-4">Вход</h1>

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
    <button class="btn btn-primary w-100" type="submit">
      <span class="spinner-border spinner-border-sm d-none" id="loginSpinner"></span>
      Войти
    </button>
  </form>

  <p class="mt-4 text-center">
    Еще не зарегистрированы? <a href="register.php">Регистрация</a>
  </p>
</main>
<script src="assets/auth.js"></script>
</body>
</html>