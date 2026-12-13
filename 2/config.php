<?php
declare(strict_types=1);
session_start();
const DB_HOST = '127.0.1.31';
const DB_PORT = '3306';         
const DB_NAME = 'contentlab';
const DB_USER = 'root';
const DB_PASS = '';            
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}
function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}
function validate_login(string $login): ?string
{
    if (!preg_match('/^[A-Za-z0-9]{6,}$/', $login)) {
        return 'Логин: латиница и цифры, не менее 6 символов';
    }
    return null;
}
function validate_password(string $pass): ?string
{
    if (mb_strlen($pass) < 8) {
        return 'Пароль: минимум 8 символов';
    }
    return null;
}
function validate_full_name(string $name): ?string
{
    if (!preg_match('/^[А-Яа-яЁё\s]+$/u', $name) || trim($name) === '') {
        return 'ФИО: только кириллица и пробелы';
    }
    return null;
}
function validate_phone(string $phone): ?string
{
    if (!preg_match('/^\+7\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $phone)) {
        return 'Телефон в формате +7(XXX)XXX-XX-XX';
    }
    return null;
}
function validate_email(string $email): ?string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Некорректный email';
    }
    return null;
}

spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});