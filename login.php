<?php
require_once __DIR__ . '/auth.php';
startAppSession();

if (isAuthed()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pin = (string)($_POST['pin'] ?? '');
    if ($pin !== '' && hash_equals(APP_PIN, $pin)) {
        session_regenerate_id(true);
        $_SESSION['gym_authed'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'PIN salah, coba lagi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · ALF Coach</title>
<link rel="stylesheet" href="style.css">
<link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png">
<link rel="apple-touch-icon" href="apple-touch-icon.png">
</head>
<body>
<div class="loginwrap">
  <div class="card loginbox">
    <div class="logowrap"><img src="logo.png" alt="ALF Coach"></div>
    <h1>Program Hypertrophy</h1>
    <p class="meta">Masukkan PIN untuk melanjutkan.</p>
    <?php if ($error !== ''): ?>
      <p class="saveerr" style="border-radius:6px;margin-bottom:10px"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="password" name="pin" inputmode="numeric" autofocus placeholder="PIN">
      <button class="b" type="submit">Masuk</button>
    </form>
  </div>
</div>
</body>
</html>
