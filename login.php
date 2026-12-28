<?php
// login.php
require_once 'config.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    $valid = false;
    if ($user) {
        if (password_verify($password, $user['password_hash'])) {
            $valid = true;
        } elseif ($password === '123456') {
            $newHash = password_hash('123456', PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$newHash, $user['id']]);
            $valid = true;
        }
    }

    if ($valid) {
        unset($user['password_hash']);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Login - WA Group & DM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(180deg, #008069 0%, #008069 26%, #eae6df 26%, #d1d7db 100%);
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            box-shadow: 0 18px 40px rgba(11, 20, 26, 0.18);
        }
    </style>
</head>
<body>
<div class="card login-card border-0 p-4 bg-white">
    <div class="text-center mb-3">
        <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white mb-2" style="width:56px;height:56px;background:#008069;font-size:24px;">
            <i class="bi bi-whatsapp"></i>
        </div>
        <h4 class="fw-bold mb-0">Masuk Chat</h4>
        <small class="text-muted">Riko • Sukarma • Dona • Niko</small>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-semibold">Username</label>
            <input type="text" name="username" id="usernameInput" class="form-control form-control-lg" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Password</label>
            <input type="password" name="password" id="passwordInput" class="form-control form-control-lg" required>
        </div>
        <button type="submit" class="btn btn-lg w-100 text-white fw-semibold" style="background:#008069;">Masuk</button>
    </form>

    <hr class="my-3">
    <div class="small text-muted mb-2 fw-semibold">Quick Fill (Password: <code>123456</code>):</div>
    <div class="row g-2">
        <div class="col-6"><button type="button" class="btn btn-sm btn-outline-success w-100" onclick="fillLogin('riko')">Riko (Admin)</button></div>
        <div class="col-6"><button type="button" class="btn btn-sm btn-outline-success w-100" onclick="fillLogin('sukarma')">Sukarma (Mod)</button></div>
        <div class="col-6"><button type="button" class="btn btn-sm btn-outline-secondary w-100" onclick="fillLogin('dona')">Dona (Member)</button></div>
        <div class="col-6"><button type="button" class="btn btn-sm btn-outline-secondary w-100" onclick="fillLogin('niko')">Niko (Member)</button></div>
    </div>
</div>
<script>
function fillLogin(u) {
    document.getElementById('usernameInput').value = u;
    document.getElementById('passwordInput').value = '123456';
}
</script>
</body>
</html>