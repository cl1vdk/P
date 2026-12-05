<?php
// ВКЛЮЧАЕМ ОШИБКИ
error_reporting(E_ALL);
ini_set('display_errors', 1);

// НАСТРОЙКИ БАЗЫ ДАННЫХ (ВЗЯТЫ С ТВОЕГО СКРИНШОТА)
define('DB_HOST', 'localhost');
define('DB_NAME', 'neyzna46_content'); // Имя базы
define('DB_USER', 'neyzna46_content'); // Логин (совпадает с именем базы)
define('DB_PASS', '123123Aa');         // Твой пароль

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4;connect_timeout=5';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            die("<div style='padding:20px; background:#f8d7da; color:#721c24; font-family:sans-serif; border-radius:8px;'>
                    <h3>Ошибка подключения к базе данных!</h3>
                    <p>Проверь настройки в файле <b>config.php</b>.</p>
                    <p>Текст ошибки: " . $e->getMessage() . "</p>
                 </div>");
        }
    }
    return $pdo;
}

function is_logged_in() { return isset($_SESSION['user_id']); }
function is_admin() { return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin'; }
function redirect($url) { header("Location: $url"); exit; }
function e($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }
function json_response($data, $code = 200) {
    http_response_code($code); 
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE); 
    exit;
}