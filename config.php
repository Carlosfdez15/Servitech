<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'servicios_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            die("Error de conexión: ".$e->getMessage());
        }
    }
    return $pdo;
}

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function usuario_actual() { return $_SESSION['usuario'] ?? null; }

function require_login() {
    if (!usuario_actual()) { header('Location: login.php'); exit; }
}

function require_rol(...$roles) {
    require_login();
    if (!in_array(usuario_actual()['rol'], $roles)) {
        http_response_code(403); die("Acceso denegado.");
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_verificar($token) {
    if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        die("Token CSRF inválido.");
    }
}