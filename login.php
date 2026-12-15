<?php
require_once "db.php";
require_once "auth.php";

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"] ?? "");
    $password = (string)($_POST["password"] ?? "");

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $storedPass = $user["password"] ?? ($user["password_hash"] ?? "");

    $isValid = false;
    if ($user && $storedPass !== "") {
        if (password_verify($password, $storedPass) || hash_equals($storedPass, $password)) {
            $isValid = true;
        }
    }

    if ($isValid) {
        session_regenerate_id(true);
        $_SESSION["user"] = [
            "id"    => (int)$user["id"],
            "name"  => $user["name"] ?? $user["email"],
            "email" => $user["email"],
            "role"  => $user["role"] ?? "user"
        ];
        header("Location: index.php");
        exit;
    } else {
        $error = "E-posta adresi veya şifre hatalı.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Giriş Yap - Help Desk</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: #f1f5f9;
      color: #0f172a;
      display: flex;
      min-height: 100vh;
      align-items: center;
      justify-content: center;
      padding: 16px;
    }
    .login-card {
      background: #fff;
      width: 100%;
      max-width: 400px;
      padding: 26px;
      border-radius: 12px;
      border: 1px solid #e2e8f0;
    }
    h1 { font-size: 1.3rem; margin-bottom: 16px; }
    label { display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 6px; }
    input {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 0.95rem;
      margin-bottom: 14px;
    }
    .btn {
      width: 100%;
      background: #2563eb;
      color: #fff;
      border: none;
      padding: 11px;
      border-radius: 8px;
      font-size: 0.95rem;
      font-weight: 600;
      cursor: pointer;
    }
    .err {
      background: #fee2e2;
      color: #b91c1c;
      padding: 10px 12px;
      border-radius: 8px;
      font-size: 0.88rem;
      margin-bottom: 14px;
    }
  </style>
</head>
<body>
  <div class="login-card">
    <h1>Help Desk Giriş</h1>
    <?php if ($error !== ""): ?>
      <div class="err"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
    <?php endif; ?>
    <form method="POST">
      <label>E-posta</label>
      <input type="email" name="email" required>
      <label>Şifre</label>
      <input type="password" name="password" required>
      <button type="submit" class="btn">Giriş Yap</button>
    </form>
  </div>
</body>
</html>
