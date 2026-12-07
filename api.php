<?php
declare(strict_types=1);
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
date_default_timezone_set('Asia/Hebron');

const DATA_DIR     = __DIR__ . '/private';
const MAX_FAILS    = 10;   // أقصى عدد محاولات خاطئة
const LOCK_SECONDS = 900;  // خلال 15 دقيقة

function reply(bool $ok, string $message, int $status = 200): never {
    http_response_code($status);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(false, 'طلب غير مسموح.', 405);

$code = $_POST['code'] ?? '';
$code = is_string($code) ? trim($code) : '';
if ($code === '' || strlen($code) > 64) reply(false, 'الرجاء إدخال رمز صحيح.');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';

// قفل واحد يمنع شخصين من استخدام الرمز نفسه في اللحظة نفسها
$lock = fopen(DATA_DIR . '/.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX)) reply(false, 'خطأ في الخادم: تأكد من صلاحية الكتابة.', 500);

// الحد من تخمين الرموز
$failsFile = DATA_DIR . '/attempts.json';
$fails = is_file($failsFile) ? (json_decode((string)file_get_contents($failsFile), true) ?: []) : [];
$now = time();
foreach ($fails as $k => $times) {
    $fails[$k] = array_values(array_filter($times, fn($t) => $t > $now - LOCK_SECONDS));
    if (!$fails[$k]) unset($fails[$k]);
}
if (count($fails[$ip] ?? []) >= MAX_FAILS) reply(false, 'محاولات كثيرة. حاول مرة أخرى بعد 15 دقيقة.', 429);

function fail(string $message): never {
    global $fails, $failsFile, $ip, $now;
    $fails[$ip][] = $now;
    file_put_contents($failsFile, json_encode($fails));
    reply(false, $message);
}

function readCodes(string $file): array {
    $rows = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($rows === false) reply(false, 'خطأ في الخادم: تعذر قراءة ملف الرموز.', 500);
    array_shift($rows); // سطر العنوان
    return array_map(fn($r) => trim(explode(',', $r)[0], " \t\r\""), $rows);
}

if (!in_array($code, readCodes(DATA_DIR . '/data.csv'), true)) fail('الرمز غير صحيح.');

$expired = DATA_DIR . '/expired.csv';
if (!is_file($expired) && file_put_contents($expired, "Code,UsedAt,IP\n") === false) {
    reply(false, 'خطأ في الخادم: تأكد من صلاحية الكتابة.', 500);
}
if (in_array($code, readCodes($expired), true)) fail('هذا الرمز قد استُخدم سابقاً.');

$line = $code . ',' . date('Y-m-d H:i:s') . ',' . $ip . "\n";
if (file_put_contents($expired, $line, FILE_APPEND) === false) {
    reply(false, 'خطأ في الخادم: تعذر حفظ الرمز.', 500);
}

session_regenerate_id(true);
$_SESSION['logged_in'] = true;
reply(true, 'تم التحقق بنجاح، جارٍ تحويلك...');
