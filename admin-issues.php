<?php
require_once 'admin-auth.php';

$conn = new mysqli('localhost', 'root', '', 'billing_system');
if ($conn->connect_error) {
  die('Connection failed: ' . $conn->connect_error);
}


$conn->query("CREATE TABLE IF NOT EXISTS customer_issues (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subject VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  admin_reply TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (user_id)
)");

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $issueId = (int)($_POST['issue_id'] ?? 0);
  $status = $_POST['status'] ?? 'open';
  $reply = trim($_POST['admin_reply'] ?? '');
  if (!in_array($status, ['open', 'in_progress', 'resolved'], true)) {
    $status = 'open';
  }
  $stmt = $conn->prepare("UPDATE customer_issues SET status = ?, admin_reply = ? WHERE id = ?");
  $stmt->bind_param('ssi', $status, $reply, $issueId);
  $stmt->execute();
  $stmt->close();
  $flash = 'Issue updated.';
}

$issues = [];
$result = $conn->query("
  SELECT i.*, u.full_name, u.email, u.barangay
  FROM customer_issues i
  JOIN users u ON u.id = i.user_id
  ORDER BY FIELD(i.status, 'open', 'in_progress', 'resolved'), i.created_at DESC
");
while ($row = $result->fetch_assoc()) {
  $issues[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alerts & Issues</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root{--deep:#0a1628;--aqua:#22a8d4;--accent:#00e5ff;--warn:#ff6b6b;--success:#4dd9ac;--sidebar-w:240px;--card-bg:rgba(13,23,43,.95);--border:rgba(34,168,212,.18);--text:rgba(255,255,255,.85);--muted:rgba(255,255,255,.42);--glass:rgba(255,255,255,.04)}*{box-sizing:border-box;margin:0;padding:0}body{font-family:'DM Sans',sans-serif;background:linear-gradient(180deg,#040e1e,#0d3a5c);color:var(--text);min-height:100vh;display:flex}.sidebar{position:fixed;inset:0 auto 0 0;width:var(--sidebar-w);background:rgba(8,16,32,.96);border-right:1px solid var(--border);display:flex;flex-direction:column;padding-bottom:20px}.sb-logo{padding:20px;border-bottom:1px solid var(--border);color:white;font-family:'Playfair Display',serif;font-size:1.15rem}.sb-logo span{color:var(--aqua)}.sb-section{padding:16px 12px 4px}.sb-section-label{font-size:.65rem;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);padding:0 8px;margin-bottom:6px}.sb-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:var(--muted);font-size:.875rem;text-decoration:none;margin-bottom:2px;transition:all .18s}.sb-item svg{width:18px;height:18px;fill:currentColor;flex-shrink:0}.sb-item:hover,.sb-item.active{background:var(--glass);color:var(--aqua)}.sb-item.active{border-left:2px solid var(--aqua);padding-left:10px}.sb-bottom{margin-top:auto;padding:0 12px}.logout-btn{display:block;margin-top:8px;padding:9px;text-align:center;border-radius:9px;color:#ff9f9f;text-decoration:none;background:rgba(255,107,107,.1);font-size:.8rem}.main{margin-left:var(--sidebar-w);width:calc(100% - var(--sidebar-w))}.topbar{height:62px;border-bottom:1px solid var(--border);background:rgba(8,16,32,.9);display:flex;align-items:center;padding:0 28px}.topbar-title{font-family:'Playfair Display',serif;color:white;font-size:1.2rem}.content{padding:28px}.flash{margin-bottom:16px;padding:12px 14px;border-radius:10px;background:rgba(77,217,172,.12);border:1px solid rgba(77,217,172,.25);color:var(--success)}.issue{background:var(--card-bg);border:1px solid var(--border);border-radius:16px;padding:18px;margin-bottom:14px}.issue-head{display:flex;justify-content:space-between;gap:16px;margin-bottom:10px}.title{font-size:1rem;color:white;font-weight:700}.muted{color:var(--muted);font-size:.82rem}.msg{line-height:1.6;margin:10px 0}.badge{display:inline-flex;padding:4px 10px;border-radius:999px;font-size:.72rem}.open{background:rgba(255,107,107,.14);color:var(--warn)}.in_progress{background:rgba(255,193,7,.14);color:#ffd36b}.resolved{background:rgba(77,217,172,.14);color:var(--success)}.form{display:grid;grid-template-columns:170px 1fr auto;gap:10px;margin-top:12px}.form select,.form input{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:9px;color:white;padding:10px}.form option{background:#0d2f5e}.btn{border:0;border-radius:9px;padding:10px 14px;background:linear-gradient(135deg,var(--aqua),var(--accent));color:#06101e;font-weight:700;cursor:pointer}
</style>
</head>
<body>
<aside class="sidebar"><div class="sb-logo">Water<span> Billing</span></div><div class="sb-section"><div class="sb-section-label">Main</div><a class="sb-item" href="admin-dashboard.php"><svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>Dashboard</a></div><div class="sb-section"><div class="sb-section-label">Management</div><a class="sb-item" href="admin-users.php"><svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zM8 11c1.66 0 3-1.34 3-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13z"/></svg>Manage Users</a><a class="sb-item" href="admin-bills.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>Manage Bills</a><a class="sb-item" href="admin-payments.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 4H4V6h16v2zm0 10H4v-6h16v6z"/></svg>Payments</a><a class="sb-item active" href="admin-issues.php"><svg viewBox="0 0 24 24"><path d="M12 2 1 21h22L12 2zm1 16h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>Alerts & Issues</a><a class="sb-item" href="admin-settings.php"><svg viewBox="0 0 24 24"><path d="M19.43 12.98c.04-.32.07-.65.07-.98s-.02-.66-.07-.98l2.11-1.65-2-3.46-2.49 1a7.1 7.1 0 0 0-1.69-.98L15 3h-4l-.36 2.93c-.6.23-1.16.56-1.69.98l-2.49-1-2 3.46 2.11 1.65c-.04.32-.07.65-.07.98s.02.66.07.98l-2.11 1.65 2 3.46 2.49-1c.52.4 1.08.73 1.69.98L11 21h4l.36-2.93c.6-.25 1.16-.58 1.69-.98l2.49 1 2-3.46-2.11-1.65zM13 15.5A3.5 3.5 0 1 1 13 8a3.5 3.5 0 0 1 0 7.5z"/></svg>System Settings</a></div><div class="sb-bottom"><a class="logout-btn" href="logout.php">Sign Out</a></div></aside>
<main class="main">
  <div class="topbar"><div class="topbar-title">Alerts & Customer Issues</div></div>
  <div class="content">
    <?php if ($flash): ?><div class="flash"><?php echo htmlspecialchars($flash); ?></div><?php endif; ?>
    <?php foreach ($issues as $issue): ?>
      <div class="issue">
        <div class="issue-head">
          <div><div class="title"><?php echo htmlspecialchars($issue['subject']); ?></div><div class="muted"><?php echo htmlspecialchars($issue['full_name']); ?> · <?php echo htmlspecialchars($issue['barangay']); ?> · <?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($issue['created_at']))); ?></div></div>
          <span class="badge <?php echo htmlspecialchars($issue['status']); ?>"><?php echo str_replace('_', ' ', ucfirst($issue['status'])); ?></span>
        </div>
        <div class="msg"><?php echo nl2br(htmlspecialchars($issue['message'])); ?></div>
        <?php if (!empty($issue['admin_reply'])): ?><div class="muted">Reply: <?php echo htmlspecialchars($issue['admin_reply']); ?></div><?php endif; ?>
        <form method="post" class="form">
          <input type="hidden" name="issue_id" value="<?php echo (int)$issue['id']; ?>">
          <select name="status"><option value="open" <?php echo $issue['status']==='open'?'selected':''; ?>>Open</option><option value="in_progress" <?php echo $issue['status']==='in_progress'?'selected':''; ?>>In Progress</option><option value="resolved" <?php echo $issue['status']==='resolved'?'selected':''; ?>>Resolved</option></select>
          <input name="admin_reply" placeholder="Reply or action taken" value="<?php echo htmlspecialchars($issue['admin_reply'] ?? ''); ?>">
          <button class="btn" type="submit">Update</button>
        </form>
      </div>
    <?php endforeach; ?>
    <?php if (!$issues): ?><div class="issue muted" style="text-align:center">No customer issues have been submitted.</div><?php endif; ?>
  </div>
</main>
</body>
</html>
