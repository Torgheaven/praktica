<?php
require_once __DIR__ . '/config.php';
if (current_user()) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Регистрация — ContentLab</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container py-5" style="max-width: 560px;">
  <a href="index.php" class="navbar-brand fw-bold fs-4 d-inline-block mb-4" style="color:#222;">Content<span style="color:#0645ad;">Lab</span></a>
  <h1 class="h3 fw-bold mb-4">Регистрация</h1>

  <form id="registerForm" novalidate>
    <div class="mb-3">
      <label class="form-label">Логин</label>
      <input name="login" class="form-control" placeholder="латиница и цифры, от 6 символов">
      <div class="invalid-feedback" data-err="login"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Пароль</label>
      <input type="password" name="password" class="form-control" placeholder="минимум 8 символов">
      <div class="invalid-feedback" data-err="password"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">ФИО</label>
      <input name="full_name" class="form-control" placeholder="Иванов Иван Иванович">
      <div class="invalid-feedback" data-err="full_name"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Телефон</label>
      <input name="phone" class="form-control" placeholder="+7(999)123-45-67">
      <div class="invalid-feedback" data-err="phone"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" placeholder="you@mail.ru">
      <div class="invalid-feedback" data-err="email"></div>
    </div>
    <div class="form-check mb-3">
      <input type="checkbox" name="consent" id="consent" class="form-check-input">
      <label for="consent" class="form-check-label">
        Я даю согласие на обработку моих персональных данных
        (<a href="legal/consent.php" target="_blank">Согласие</a>,
         <a href="legal/privacy.php" target="_blank">Политика</a>)
      </label>
      <div class="invalid-feedback d-block" data-err="consent"></div>
    </div>
    <div class="alert alert-danger d-none" id="formError"></div>
    <button class="btn btn-primary w-100" type="submit">
      <span class="spinner-border spinner-border-sm d-none" id="regSpinner"></span>
      Создать пользователя
    </button>
  </form>

  <p class="mt-4 text-center">
    Уже зарегистрированы? <a href="login.php">Войти</a>
  </p>
</main>
<script src="assets/auth.js"></script>
</body>
</html>