<?php
require_once "db.php";

$priorities = [
    "low"    => "Düşük",
    "medium" => "Orta",
    "urgent" => "Acil"
];

$statuses = [
    "open"     => "Açık",
    "answered" => "Yanıtlandı",
    "closed"   => "Kapalı"
];

$ticketId = (int)($_GET["id"] ?? 0);
if ($ticketId <= 0) {
    header("Location: index.php");
    exit;
}

// Yanıt Ekleme ve Durum Güncelleme
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $replyMessage = trim($_POST["reply_message"] ?? "");
    $newStatus    = $_POST["status"] ?? "answered";

    if (!array_key_exists($newStatus, $statuses)) {
        $newStatus = "answered";
    }

    if ($replyMessage !== "") {
        $userId = 1;
        $ins = $pdo->prepare(
            "INSERT INTO ticket_replies (ticket_id, user_id, message) VALUES (?, ?, ?)"
        );
        $ins->execute([$ticketId, $userId, $replyMessage]);

        $upd = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?");
        $upd->execute([$newStatus, $ticketId]);
    }

    header("Location: ticket.php?id=" . $ticketId);
    exit;
}

// Talep Bilgisi
$stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ?");
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header("Location: index.php");
    exit;
}

// Yanıtlar
$rStmt = $pdo->prepare(
    "SELECT r.*, u.name AS user_name
     FROM ticket_replies r
     LEFT JOIN users u ON r.user_id = u.id
     WHERE r.ticket_id = ?
     ORDER BY r.id ASC"
);
$rStmt->execute([$ticketId]);
$replies = $rStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Talep #<?= (int)$ticket["id"] ?> - Detay ve Yanıt</title>
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.5;
    }
    .navbar {
      background: linear-gradient(135deg, #1e293b, #0f172a);
      color: #fff;
      padding: 20px;
    }
    .navbar-inner {
      max-width: 900px;
      margin: 0 auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
    }
    .navbar a { color: #93c5fd; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
    .container { max-width: 900px; margin: 24px auto; padding: 0 16px; }
    .card {
      background: var(--card);
      border-radius: 12px;
      padding: 22px;
      border: 1px solid var(--border);
      box-shadow: 0 2px 6px rgba(0,0,0,0.04);
      margin-bottom: 20px;
    }
    .meta { font-size: 0.88rem; color: var(--muted); margin: 8px 0 16px; }
    .msg-box {
      background: #f8fafc;
      border-left: 4px solid var(--primary);
      padding: 14px;
      border-radius: 8px;
      white-space: pre-wrap;
    }
    .reply-item {
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px;
      margin-bottom: 12px;
      background: #fff;
    }
    .reply-head {
      display: flex;
      justify-content: space-between;
      font-size: 0.84rem;
      color: var(--muted);
      margin-bottom: 6px;
      font-weight: 600;
    }
    label { display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 6px; }
    textarea, select {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 0.92rem;
      font-family: inherit;
      margin-bottom: 14px;
    }
    .btn {
      background: var(--primary);
      color: #fff;
      border: none;
      padding: 10px 18px;
      border-radius: 8px;
      font-size: 0.92rem;
      font-weight: 600;
      cursor: pointer;
    }
    .btn:hover { background: var(--primary-hover); }
  </style>
</head>
<body>
  <header class="navbar">
    <div class="navbar-inner">
      <h1>Talep #<?= (int)$ticket["id"] ?>: <?= htmlspecialchars($ticket["subject"], ENT_QUOTES, "UTF-8") ?></h1>
      <a href="index.php">&larr; Tüm Talepler</a>
    </div>
  </header>

  <main class="container">
    <div class="card">
      <div class="meta">
        Müşteri: <strong><?= htmlspecialchars($ticket["customer_name"], ENT_QUOTES, "UTF-8") ?></strong> |
        Öncelik: <strong><?= htmlspecialchars($priorities[$ticket["priority"]] ?? $ticket["priority"], ENT_QUOTES, "UTF-8") ?></strong> |
        Durum: <strong><?= htmlspecialchars($statuses[$ticket["status"]] ?? $ticket["status"], ENT_QUOTES, "UTF-8") ?></strong> |
        Tarih: <?= htmlspecialchars($ticket["created_at"], ENT_QUOTES, "UTF-8") ?>
      </div>
      <div class="msg-box"><?= htmlspecialchars($ticket["message"], ENT_QUOTES, "UTF-8") ?></div>
    </div>

    <div class="card">
      <h2 style="margin-bottom:14px;">Yanıt Geçmişi</h2>
      <?php if (empty($replies)): ?>
        <p style="color:var(--muted);">Henüz yanıt yazılmamış.</p>
      <?php else: ?>
        <?php foreach ($replies as $rep): ?>
          <div class="reply-item">
            <div class="reply-head">
              <span><?= htmlspecialchars($rep["user_name"] ?? "Destek", ENT_QUOTES, "UTF-8") ?></span>
              <span><?= htmlspecialchars($rep["created_at"], ENT_QUOTES, "UTF-8") ?></span>
            </div>
            <div style="white-space:pre-wrap;"><?= htmlspecialchars($rep["message"], ENT_QUOTES, "UTF-8") ?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2 style="margin-bottom:14px;">Yanıt Yaz</h2>
      <form method="POST">
        <label>Yanıt Metni</label>
        <textarea name="reply_message" rows="4" placeholder="Müşteriye yanıtınızı yazın..." required></textarea>

        <label>Talep Durumunu Güncelle</label>
        <select name="status">
          <option value="answered" selected>Yanıtlandı</option>
          <option value="open">Açık</option>
          <option value="closed">Kapalı</option>
        </select>

        <button type="submit" class="btn">Yanıtı Kaydet</button>
      </form>
    </div>
  </main>
</body>
</html>
