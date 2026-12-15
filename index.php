<?php
require_once "db.php";
require_once "auth.php";
requireLogin();

$user      = currentUser();
$userId    = (int)$user["id"];
$userIsAdm = isAdmin();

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

// Yeni Talep Ekleme (CREATE)
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "create") {
    $customerName = trim($_POST["customer_name"] ?? "");
    $subject      = trim($_POST["subject"] ?? "");
    $priority     = $_POST["priority"] ?? "medium";
    $message      = trim($_POST["message"] ?? "");

    if (!array_key_exists($priority, $priorities)) {
        $priority = "medium";
    }

    if ($customerName !== "" && $subject !== "" && $message !== "") {
        $stmt = $pdo->prepare(
            "INSERT INTO tickets (user_id, customer_name, subject, priority, message) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $customerName, $subject, $priority, $message]);
        header("Location: index.php");
        exit;
    }
}

// Hızlı Durum Güncelleme (UPDATE - Sadece Admin)
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "update_status") {
    if ($userIsAdm) {
        $ticketId  = (int)($_POST["ticket_id"] ?? 0);
        $newStatus = $_POST["status"] ?? "open";
        if ($ticketId > 0 && array_key_exists($newStatus, $statuses)) {
            $stmt = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $ticketId]);
        }
    }
    header("Location: index.php");
    exit;
}

// Talep Silme (DELETE - Sadece Admin)
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    if ($userIsAdm) {
        $ticketId = (int)($_POST["ticket_id"] ?? 0);
        if ($ticketId > 0) {
            $stmt = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
            $stmt->execute([$ticketId]);
        }
    }
    header("Location: index.php");
    exit;
}

// Filtreleme ve Arama (READ)
$filterPriority = $_GET["priority"] ?? "";
$filterStatus   = $_GET["status"] ?? "";
$search         = trim($_GET["q"] ?? "");

$where  = [];
$params = [];

if (array_key_exists($filterPriority, $priorities)) {
    $where[]  = "priority = ?";
    $params[] = $filterPriority;
}
if (array_key_exists($filterStatus, $statuses)) {
    $where[]  = "status = ?";
    $params[] = $filterStatus;
}
if ($search !== "") {
    $where[]  = "(subject LIKE ? OR customer_name LIKE ?)";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}

$sql = "SELECT * FROM tickets";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Genel İstatistikler
$allTickets  = $pdo->query("SELECT status, priority FROM tickets")->fetchAll();
$totalCount  = count($allTickets);
$openCount   = 0;
$urgentCount = 0;
foreach ($allTickets as $item) {
    if (($item["status"] ?? "") === "open") $openCount++;
    if (($item["priority"] ?? "") === "urgent") $urgentCount++;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Help Desk - Müşteri Destek Sistemi</title>
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --danger: #dc2626;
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
      padding: 18px 20px;
    }
    .navbar-inner {
      max-width: 1100px;
      margin: 0 auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .navbar h1 { font-size: 1.3rem; font-weight: 700; }
    .user-bar { display: flex; align-items: center; gap: 10px; font-size: 0.88rem; }
    .role-tag {
      background: #334155;
      color: #f8fafc;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 0.76rem;
      font-weight: 700;
      text-transform: uppercase;
    }
    .logout-btn {
      background: #ef4444;
      color: #fff;
      text-decoration: none;
      padding: 6px 12px;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.84rem;
    }
    .logout-btn:hover { background: #dc2626; }
    .container { max-width: 1100px; margin: 24px auto; padding: 0 16px; }
    .stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 16px;
      margin-bottom: 22px;
    }
    .stat-card {
      background: var(--card);
      padding: 16px 20px;
      border-radius: 12px;
      border: 1px solid var(--border);
    }
    .stat-card .label { font-size: 0.8rem; color: var(--muted); font-weight: 700; text-transform: uppercase; }
    .stat-card .value { font-size: 1.75rem; font-weight: 700; margin-top: 4px; }
    .stat-open .value { color: #2563eb; }
    .stat-urgent .value { color: #dc2626; }
    .card {
      background: var(--card);
      border-radius: 12px;
      padding: 22px;
      border: 1px solid var(--border);
      box-shadow: 0 2px 6px rgba(0,0,0,0.04);
      margin-bottom: 22px;
    }
    .card h2 {
      font-size: 1.1rem;
      margin-bottom: 16px;
      padding-bottom: 10px;
      border-bottom: 1px solid var(--border);
    }
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 14px;
    }
    .form-group { margin-bottom: 14px; }
    label { display: block; font-size: 0.86rem; font-weight: 600; margin-bottom: 6px; color: #334155; }
    input, select, textarea {
      width: 100%;
      padding: 9px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 0.92rem;
      font-family: inherit;
      background: #fff;
    }
    input:focus, select:focus, textarea:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }
    .btn {
      background: var(--primary);
      color: #fff;
      border: none;
      padding: 10px 18px;
      border-radius: 8px;
      font-size: 0.9rem;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn:hover { background: var(--primary-hover); }
    .btn-secondary { background: #e2e8f0; color: #1e293b; }
    .btn-secondary:hover { background: #cbd5e1; }
    .btn-danger { background: #fee2e2; color: var(--danger); padding: 6px 10px; font-size: 0.82rem; }
    .btn-danger:hover { background: #fecaca; }
    .filter-bar {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 10px;
      margin-bottom: 16px;
      align-items: end;
    }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    th {
      background: #f8fafc;
      color: #475569;
      font-weight: 600;
      text-align: left;
      padding: 11px 12px;
      border-bottom: 2px solid var(--border);
      white-space: nowrap;
    }
    td { padding: 11px 12px; border-bottom: 1px solid var(--border); vertical-align: middle; }
    tr:hover td { background: #f8fafc; }
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 700;
    }
    .priority-urgent { background: #fee2e2; color: #b91c1c; }
    .priority-medium { background: #fef3c7; color: #b45309; }
    .priority-low    { background: #dcfce7; color: #15803d; }
    .status-open     { background: #dbeafe; color: #1d4ed8; }
    .status-answered { background: #e0e7ff; color: #4338ca; }
    .status-closed   { background: #f1f5f9; color: #475569; }
    .action-link {
      display: inline-block;
      padding: 6px 10px;
      background: #eff6ff;
      color: var(--primary);
      text-decoration: none;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.82rem;
    }
    .action-link:hover { background: #dbeafe; }
    .inline-form { display: inline-flex; gap: 6px; align-items: center; }
    .inline-form select { width: auto; padding: 5px 8px; font-size: 0.82rem; }
    .empty-msg { text-align: center; color: var(--muted); padding: 24px; }
  </style>
</head>
<body>

  <header class="navbar">
    <div class="navbar-inner">
      <h1>Müşteri Destek &amp; Help Desk</h1>
      <div class="user-bar">
        <span><?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?></span>
        <span class="role-tag"><?= htmlspecialchars($user["role"], ENT_QUOTES, "UTF-8") ?></span>
        <a class="logout-btn" href="logout.php">Çıkış Yap</a>
      </div>
    </div>
  </header>

  <main class="container">

    <div class="stats">
      <div class="stat-card">
        <div class="label">Toplam Talep</div>
        <div class="value"><?= $totalCount ?></div>
      </div>
      <div class="stat-card stat-open">
        <div class="label">Açık Talepler</div>
        <div class="value"><?= $openCount ?></div>
      </div>
      <div class="stat-card stat-urgent">
        <div class="label">Acil Öncelikli</div>
        <div class="value"><?= $urgentCount ?></div>
      </div>
    </div>

    <div class="card">
      <h2>Yeni Destek Talebi Oluştur</h2>
      <form method="POST">
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="form-group">
            <label>Müşteri Adı</label>
            <input type="text" name="customer_name" placeholder="Ad Soyad" required>
          </div>
          <div class="form-group">
            <label>Konu</label>
            <input type="text" name="subject" placeholder="Sorunun kısa başlığı" required>
          </div>
          <div class="form-group">
            <label>Öncelik Seviyesi</label>
            <select name="priority">
              <option value="low">Düşük</option>
              <option value="medium" selected>Orta</option>
              <option value="urgent">Acil</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Açıklama / Mesaj</label>
          <textarea name="message" rows="3" placeholder="Yaşadığınız sorunu detaylıca yazın..." required></textarea>
        </div>
        <button type="submit" class="btn">Talebi Gönder</button>
      </form>
    </div>

    <div class="card">
      <h2>Açılan Destek Talepleri</h2>

      <form method="GET" class="filter-bar">
        <div>
          <label>Arama</label>
          <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>" placeholder="Konu veya müşteri ara...">
        </div>
        <div>
          <label>Öncelik</label>
          <select name="priority">
            <option value="">Tümü</option>
            <?php foreach ($priorities as $k => $v): ?>
              <option value="<?= $k ?>" <?= $filterPriority === $k ? "selected" : "" ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Durum</label>
          <select name="status">
            <option value="">Tümü</option>
            <?php foreach ($statuses as $k => $v): ?>
              <option value="<?= $k ?>" <?= $filterStatus === $k ? "selected" : "" ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex; gap:8px;">
          <button type="submit" class="btn">Filtrele</button>
          <a href="index.php" class="btn btn-secondary">Sıfırla</a>
        </div>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Konu</th>
              <th>Müşteri</th>
              <th>Öncelik</th>
              <th>Durum</th>
              <th>Tarih</th>
              <?php if ($userIsAdm): ?>
                <th>Durum Güncelle</th>
              <?php endif; ?>
              <th>İşlem</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($tickets)): ?>
              <tr>
                <td colspan="<?= $userIsAdm ? 8 : 7 ?>" class="empty-msg">Kriterlere uygun destek talebi bulunamadı.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($tickets as $t): ?>
                <?php
                  $p = $t["priority"] ?? "medium";
                  $s = $t["status"] ?? "open";
                ?>
                <tr>
                  <td><strong>#<?= (int)$t["id"] ?></strong></td>
                  <td><?= htmlspecialchars($t["subject"], ENT_QUOTES, "UTF-8") ?></td>
                  <td><?= htmlspecialchars($t["customer_name"], ENT_QUOTES, "UTF-8") ?></td>
                  <td>
                    <span class="badge priority-<?= htmlspecialchars($p, ENT_QUOTES, "UTF-8") ?>">
                      <?= htmlspecialchars($priorities[$p] ?? "Orta", ENT_QUOTES, "UTF-8") ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge status-<?= htmlspecialchars($s, ENT_QUOTES, "UTF-8") ?>">
                      <?= htmlspecialchars($statuses[$s] ?? $s, ENT_QUOTES, "UTF-8") ?>
                    </span>
                  </td>
                  <td><?= htmlspecialchars($t["created_at"], ENT_QUOTES, "UTF-8") ?></td>
                  <?php if ($userIsAdm): ?>
                    <td>
                      <form method="POST" class="inline-form">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="ticket_id" value="<?= (int)$t["id"] ?>">
                        <select name="status">
                          <?php foreach ($statuses as $sk => $sv): ?>
                            <option value="<?= $sk ?>" <?= $s === $sk ? "selected" : "" ?>><?= $sv ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-secondary" style="padding:5px 9px; font-size:0.8rem;">Kaydet</button>
                      </form>
                    </td>
                  <?php endif; ?>
                  <td style="white-space:nowrap;">
                    <a class="action-link" href="ticket.php?id=<?= (int)$t["id"] ?>">Yanıtla / Detay</a>
                    <?php if ($userIsAdm): ?>
                      <form method="POST" class="inline-form" onsubmit="return confirm('Bu talebi silmek istediğine emin misin?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="ticket_id" value="<?= (int)$t["id"] ?>">
                        <button type="submit" class="btn btn-danger">Sil</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</body>
</html>
