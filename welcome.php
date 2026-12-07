<?php
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
header('Cache-Control: no-store');
if (isset($_GET['logout'])) { $_SESSION = []; session_destroy(); header('Location: index.html'); exit; }
if (empty($_SESSION['logged_in'])) { header('Location: index.html'); exit; }
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>الصفحة الرئيسية</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<link href="style.css" rel="stylesheet">
</head>
<body>
<main class="card">
  <h1>تم الدخول بنجاح</h1>
  <p class="sub">ضع محتوى موقعك المحمي هنا.</p>
  <a class="btn" href="?logout=1">تسجيل الخروج</a>
</main>
</body>
</html>
