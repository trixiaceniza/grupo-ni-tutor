<?php

require_once 'user-auth.php';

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
  $action = $_POST['action'] ?? '';
  if ($action === 'save_account') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    if ($name === '' || $email === '' || $barangay === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $flash = 'Please complete your name, valid email, and barangay.';
    } else {
      $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, address = ?, barangay = ? WHERE id = ? AND role = 'user'");
      $stmt->bind_param('ssssi', $name, $email, $barangay, $barangay, $user_id);
      $stmt->execute();
      $stmt->close();
      $user_name = $name;
      $user_email = $email;
      $user_barangay = $barangay;
      $flash = 'Account settings saved.';
    }
  }

  if ($action === 'submit_issue') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($subject === '' || $message === '') {
      $flash = 'Please complete the issue subject and message.';
    } else {
      $stmt = $conn->prepare("INSERT INTO customer_issues (user_id, subject, message) VALUES (?, ?, ?)");
      $stmt->bind_param('iss', $user_id, $subject, $message);
      $stmt->execute();
      $stmt->close();
      $flash = 'Issue submitted to the admin.';
    }
  }
}

$issues = [];
$stmt = $conn->prepare("SELECT * FROM customer_issues WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $issues[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Account & Settings</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root{--deep:#0a1628;--aqua:#22a8d4;--accent:#00e5ff;--warn:#ff6b6b;--success:#4dd9ac;--sidebar-w:240px;--card-bg:rgba(13,23,43,.95);--border:rgba(34,168,212,.18);--text:rgba(255,255,255,.85);--muted:rgba(255,255,255,.42);--glass:rgba(255,255,255,.04)}*{box-sizing:border-box;margin:0;padding:0}body{font-family:'DM Sans',sans-serif;background:linear-gradient(180deg,#040e1e,#0d3a5c);color:var(--text);min-height:100vh;display:flex}.sidebar{position:fixed;inset:0 auto 0 0;width:var(--sidebar-w);background:rgba(8,16,32,.96);border-right:1px solid var(--border);display:flex;flex-direction:column;padding-bottom:20px}.sb-logo{padding:20px;border-bottom:1px solid var(--border);color:white;font-family:'Playfair Display',serif;font-size:1.15rem}.sb-logo span{color:var(--aqua)}.sb-section{padding:16px 12px 4px}.sb-section-label{font-size:.65rem;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);padding:0 8px;margin-bottom:6px}.sb-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:var(--muted);font-size:.875rem;text-decoration:none;margin-bottom:2px;transition:all .18s}.sb-item svg{width:18px;height:18px;fill:currentColor;flex-shrink:0}.sb-item:hover,.sb-item.active{background:var(--glass);color:var(--aqua)}.sb-item.active{border-left:2px solid var(--aqua);padding-left:10px}.sb-bottom{margin-top:auto;padding:0 12px}.sb-user{padding:12px;border:1px solid var(--border);border-radius:10px;background:var(--glass)}.logout-btn{display:block;margin-top:8px;padding:9px;text-align:center;border-radius:9px;color:#ff9f9f;text-decoration:none;background:rgba(255,107,107,.1);font-size:.8rem}.main{margin-left:var(--sidebar-w);width:calc(100% - var(--sidebar-w))}.topbar{height:62px;border-bottom:1px solid var(--border);background:rgba(8,16,32,.9);display:flex;align-items:center;padding:0 28px}.topbar-title{font-family:'Playfair Display',serif;color:white;font-size:1.2rem}.content{padding:28px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}.card{background:var(--card-bg);border:1px solid var(--border);border-radius:16px;padding:22px}.card h2{font-size:1rem;color:white;margin-bottom:14px}.field{margin-bottom:14px}.field label{display:block;font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px}.field input,.field textarea{width:100%;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:11px 13px;color:white;font-family:inherit}.field textarea{min-height:130px;resize:vertical}.btn{border:0;border-radius:10px;padding:11px 18px;background:linear-gradient(135deg,var(--aqua),var(--accent));color:#06101e;font-weight:700;cursor:pointer}.flash{margin-bottom:16px;padding:12px 14px;border-radius:10px;background:rgba(34,168,212,.13);border:1px solid rgba(34,168,212,.25);color:var(--aqua)}.issue{padding:13px 0;border-bottom:1px solid rgba(255,255,255,.06)}.issue:last-child{border-bottom:0}.badge{display:inline-flex;padding:4px 10px;border-radius:999px;font-size:.72rem}.open{background:rgba(255,107,107,.14);color:var(--warn)}.in_progress{background:rgba(255,193,7,.14);color:#ffd36b}.resolved{background:rgba(77,217,172,.14);color:var(--success)}.muted{color:var(--muted);font-size:.84rem;line-height:1.6}
</style>
</head>
<body>
<aside class="sidebar"><div class="sb-logo">Water<span> Billing</span></div><div class="sb-section"><div class="sb-section-label">Menu</div><a class="sb-item" href="user-dashboard.php"><svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>My Dashboard</a><a class="sb-item" href="user-bills.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>My Bills</a><a class="sb-item" href="user-payments.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 4H4V6h16v2zm0 10H4v-6h16v6z"/></svg>Payments</a><a class="sb-item active" href="user-settings.php"><svg viewBox="0 0 24 24"><path d="M19.43 12.98c.04-.32.07-.65.07-.98s-.02-.66-.07-.98l2.11-1.65-2-3.46-2.49 1a7.1 7.1 0 0 0-1.69-.98L15 3h-4l-.36 2.93c-.6.23-1.16.56-1.69.98l-2.49-1-2 3.46 2.11 1.65c-.04.32-.07.65-.07.98s.02.66.07.98l-2.11 1.65 2 3.46 2.49-1c.52.4 1.08.73 1.69.98L11 21h4l.36-2.93c.6-.25 1.16-.58 1.69-.98l2.49 1 2-3.46-2.11-1.65zM13 15.5A3.5 3.5 0 1 1 13 8a3.5 3.5 0 0 1 0 7.5z"/></svg>Account & Settings</a></div><div class="sb-bottom"><div class="sb-user"><div style="color:white;font-weight:600"><?php echo htmlspecialchars($user_name); ?></div><div style="color:var(--muted);font-size:.75rem">Account Holder</div></div><a class="logout-btn" href="logout.php">Sign Out</a></div></aside>
<main class="main">
  <div class="topbar"><div class="topbar-title">Account & Settings</div></div>
  <div class="content">
    <?php if ($flash): ?><div class="flash"><?php echo htmlspecialchars($flash); ?></div><?php endif; ?>
    <div class="grid">
      <form method="post" class="card">
        <input type="hidden" name="action" value="save_account">
        <h2>Account Details</h2>
        <div class="field"><label>Full Name</label><input name="full_name" value="<?php echo htmlspecialchars($user_name); ?>" required></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($user_email); ?>" required></div>
        <div class="field"><label>Barangay</label><input name="barangay" value="<?php echo htmlspecialchars($user_barangay); ?>" required></div>
        <button class="btn" type="submit">Save Account</button>
      </form>
      <form method="post" class="card">
        <input type="hidden" name="action" value="submit_issue">
        <h2>Report Alert or Issue</h2>
        <div class="field"><label>Subject</label><input name="subject" placeholder="Billing concern, leak report, account issue" required></div>
        <div class="field"><label>Message</label><textarea name="message" placeholder="Describe the issue clearly" required></textarea></div>
        <button class="btn" type="submit">Send to Admin</button>
      </form>
    </div>
    <div class="card" style="margin-top:18px">
      <h2>My Issues</h2>
      <?php foreach ($issues as $issue): ?>
        <div class="issue">
          <div style="display:flex;justify-content:space-between;gap:12px"><strong><?php echo htmlspecialchars($issue['subject']); ?></strong><span class="badge <?php echo htmlspecialchars($issue['status']); ?>"><?php echo str_replace('_', ' ', ucfirst($issue['status'])); ?></span></div>
          <div class="muted"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($issue['created_at']))); ?></div>
          <div style="margin:8px 0"><?php echo nl2br(htmlspecialchars($issue['message'])); ?></div>
          <?php if (!empty($issue['admin_reply'])): ?><div class="muted">Admin reply: <?php echo htmlspecialchars($issue['admin_reply']); ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$issues): ?><div class="muted" style="text-align:center;padding:24px">No issues submitted yet.</div><?php endif; ?>
    </div>
  </div>
</main>
</body>
</html>
