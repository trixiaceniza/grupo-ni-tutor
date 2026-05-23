<?php
require_once 'admin-auth.php';

$conn = new mysqli('localhost', 'root', '', 'billing_system');
if ($conn->connect_error) {
  die('Connection failed: ' . $conn->connect_error);
}


function ensureTable($conn, $sql) {
  if (!$conn->query($sql)) {
    die('Unable to prepare settings tables: ' . $conn->error);
  }
}

ensureTable($conn, "CREATE TABLE IF NOT EXISTS system_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

ensureTable($conn, "CREATE TABLE IF NOT EXISTS payment_methods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  method_name VARCHAR(80) NOT NULL DEFAULT 'GCash',
  account_name VARCHAR(120) NOT NULL DEFAULT '',
  account_number VARCHAR(80) NOT NULL DEFAULT '',
  qr_payload TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$defaults = [
  'site_name' => 'Water Billing Management System',
  'rate_per_m3' => '20',
  'minimum_charge' => '100',
  'office_notice' => 'Please settle unpaid bills on or before the due date.'
];

foreach ($defaults as $key => $value) {
  $stmt = $conn->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
  $stmt->bind_param('ss', $key, $value);
  $stmt->execute();
  $stmt->close();
}

$countResult = $conn->query("SELECT COUNT(*) AS total FROM payment_methods");
$methodCount = (int)($countResult->fetch_assoc()['total'] ?? 0);
if ($methodCount === 0) {
  $payload = "GCash Payment\nAccount: Water Billing Office\nNumber: 09XX XXX XXXX";
  $stmt = $conn->prepare("INSERT INTO payment_methods (method_name, account_name, account_number, qr_payload, is_active) VALUES ('GCash', 'Water Billing Office', '09XX XXX XXXX', ?, 1)");
  $stmt->bind_param('s', $payload);
  $stmt->execute();
  $stmt->close();
}

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $siteName = trim($_POST['site_name'] ?? $defaults['site_name']);
  $rate = max(0, (float)($_POST['rate_per_m3'] ?? 20));
  $minimum = max(0, (float)($_POST['minimum_charge'] ?? 100));
  $notice = trim($_POST['office_notice'] ?? '');
  $methodName = 'GCash';
  $accountName = trim($_POST['account_name'] ?? '');
  $accountNumber = trim($_POST['account_number'] ?? '');
  $qrPayload = trim($_POST['qr_payload'] ?? '');

  if ($siteName === '' || $accountName === '' || $accountNumber === '' || $qrPayload === '') {
    $flash = 'Please complete all required settings.';
  } else {
    foreach ([
      'site_name' => $siteName,
      'rate_per_m3' => number_format($rate, 2, '.', ''),
      'minimum_charge' => number_format($minimum, 2, '.', ''),
      'office_notice' => $notice
    ] as $key => $value) {
      $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
      $stmt->bind_param('ss', $key, $value);
      $stmt->execute();
      $stmt->close();
    }

    $conn->query("UPDATE payment_methods SET is_active = 0");
    $stmt = $conn->prepare("INSERT INTO payment_methods (method_name, account_name, account_number, qr_payload, is_active) VALUES (?, ?, ?, ?, 1)");
    $stmt->bind_param('ssss', $methodName, $accountName, $accountNumber, $qrPayload);
    $stmt->execute();
    $stmt->close();
    $flash = 'System settings saved successfully.';
  }
}

$settings = $defaults;
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $result->fetch_assoc()) {
  $settings[$row['setting_key']] = $row['setting_value'];
}

$conn->query("UPDATE payment_methods SET method_name = 'GCash' WHERE is_active = 1");
$method = $conn->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetch_assoc();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>System Settings</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root{--deep:#0a1628;--aqua:#22a8d4;--accent:#00e5ff;--foam:#7dd4ef;--warn:#ff6b6b;--success:#4dd9ac;--sidebar-w:240px;--card-bg:rgba(13,23,43,0.95);--border:rgba(34,168,212,0.18);--text:rgba(255,255,255,0.85);--muted:rgba(255,255,255,0.42);--glass:rgba(255,255,255,0.04);}
  *{box-sizing:border-box;margin:0;padding:0} body{font-family:'DM Sans',sans-serif;background:linear-gradient(180deg,#040e1e,#0d3a5c);color:var(--text);min-height:100vh;display:flex}
  .sidebar{position:fixed;inset:0 auto 0 0;width:var(--sidebar-w);background:rgba(8,16,32,.96);border-right:1px solid var(--border);padding-bottom:20px;display:flex;flex-direction:column}
  .sb-logo{padding:20px;border-bottom:1px solid var(--border);display:flex;gap:10px;align-items:center}.sb-logo-icon{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,var(--aqua),var(--accent));display:grid;place-items:center}.sb-logo-icon svg{width:20px;fill:#fff}.sb-brand{font-family:'Playfair Display',serif;color:white;font-size:1.15rem}.sb-brand span{color:var(--aqua)}
  .sb-section{padding:16px 12px 4px}.sb-section-label{font-size:.65rem;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);padding:0 8px;margin-bottom:6px}.sb-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:var(--muted);font-size:.875rem;text-decoration:none;margin-bottom:2px}.sb-item:hover,.sb-item.active{background:var(--glass);color:var(--foam)}.sb-item.active{border-left:2px solid var(--aqua);color:var(--aqua)}.sb-item svg{width:18px;fill:currentColor}.sb-bottom{margin-top:auto;padding:0 12px}.sb-user{padding:12px;border:1px solid var(--border);border-radius:10px;background:var(--glass)}.logout-btn{display:block;margin-top:8px;padding:9px;text-align:center;border-radius:9px;color:#ff9f9f;text-decoration:none;background:rgba(255,107,107,.1);border:1px solid rgba(255,107,107,.2);font-size:.8rem}
  .main{margin-left:var(--sidebar-w);width:calc(100% - var(--sidebar-w));min-height:100vh}.topbar{height:62px;border-bottom:1px solid var(--border);background:rgba(8,16,32,.9);display:flex;align-items:center;padding:0 28px}.topbar-title{font-family:'Playfair Display',serif;color:white;font-size:1.2rem}.content{padding:28px}
  .grid{display:grid;grid-template-columns:1.2fr .8fr;gap:18px}.card{background:var(--card-bg);border:1px solid var(--border);border-radius:16px;padding:22px}.card h2{font-size:1rem;color:white;margin-bottom:16px}.field{margin-bottom:14px}.field label{display:block;font-size:.72rem;color:var(--muted);letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px}.field input,.field textarea{width:100%;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:11px 13px;color:white;font-family:inherit}.field textarea{min-height:118px;resize:vertical}.row{display:grid;grid-template-columns:1fr 1fr;gap:12px}.btn{border:0;border-radius:10px;padding:11px 18px;background:linear-gradient(135deg,var(--aqua),var(--accent));color:#06101e;font-weight:700;cursor:pointer}.flash{margin-bottom:16px;padding:12px 14px;border-radius:10px;background:rgba(77,217,172,.12);border:1px solid rgba(77,217,172,.25);color:var(--success)}.qr{width:220px;height:220px;background:white;border-radius:12px;padding:10px;display:block;margin-bottom:14px}.muted{color:var(--muted);font-size:.84rem;line-height:1.6}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="sb-logo"><div class="sb-logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2c-5.33 4-8 8-8 11a8 8 0 0 0 16 0c0-3-2.67-7-8-11z"/></svg></div><div class="sb-brand">Water<span> Billing</span></div></div>
  <div class="sb-section"><div class="sb-section-label">Main</div><a class="sb-item" href="admin-dashboard.php"><svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>Dashboard</a></div>
  <div class="sb-section"><div class="sb-section-label">Management</div><a class="sb-item" href="admin-users.php"><svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zM8 11c1.66 0 3-1.34 3-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13z"/></svg>Manage Users</a><a class="sb-item" href="admin-bills.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>Manage Bills</a><a class="sb-item" href="admin-payments.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 4H4V6h16v2zm0 10H4v-6h16v6z"/></svg>Payments</a><a class="sb-item" href="admin-issues.php"><svg viewBox="0 0 24 24"><path d="M12 2 1 21h22L12 2zm1 16h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>Alerts & Issues</a><a class="sb-item active" href="admin-settings.php"><svg viewBox="0 0 24 24"><path d="M19.43 12.98c.04-.32.07-.65.07-.98s-.02-.66-.07-.98l2.11-1.65-2-3.46-2.49 1a7.1 7.1 0 0 0-1.69-.98L15 3h-4l-.36 2.93c-.6.23-1.16.56-1.69.98l-2.49-1-2 3.46 2.11 1.65c-.04.32-.07.65-.07.98s.02.66.07.98l-2.11 1.65 2 3.46 2.49-1c.52.4 1.08.73 1.69.98L11 21h4l.36-2.93c.6-.25 1.16-.58 1.69-.98l2.49 1 2-3.46-2.11-1.65zM13 15.5A3.5 3.5 0 1 1 13 8a3.5 3.5 0 0 1 0 7.5z"/></svg>System Settings</a></div>
  <div class="sb-bottom"><div class="sb-user"><div style="color:white;font-weight:600">Administrator</div><div style="color:var(--muted);font-size:.75rem">Super Admin</div></div><a class="logout-btn" href="logout.php">Sign Out</a></div>
</aside>
<main class="main">
  <div class="topbar"><div class="topbar-title">System Settings</div></div>
  <div class="content">
    <?php if ($flash): ?><div class="flash"><?php echo htmlspecialchars($flash); ?></div><?php endif; ?>
    <form method="post" class="grid">
      <div class="card">
        <h2>Billing Settings</h2>
        <div class="field"><label>System Name</label><input name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required></div>
        <div class="row">
          <div class="field"><label>Rate per m3</label><input type="number" step="0.01" min="0" name="rate_per_m3" value="<?php echo htmlspecialchars($settings['rate_per_m3']); ?>" required></div>
          <div class="field"><label>Minimum Charge</label><input type="number" step="0.01" min="0" name="minimum_charge" value="<?php echo htmlspecialchars($settings['minimum_charge']); ?>" required></div>
        </div>
        <div class="field"><label>Customer Notice</label><textarea name="office_notice"><?php echo htmlspecialchars($settings['office_notice']); ?></textarea></div>
        <h2>GCash QR Settings</h2>
        <div class="row">
          <div class="field"><label>Payment Method</label><input value="GCash" readonly></div>
          <div class="field"><label>GCash Number</label><input name="account_number" value="<?php echo htmlspecialchars($method['account_number'] ?? ''); ?>" required></div>
        </div>
        <div class="field"><label>GCash Account Name</label><input name="account_name" value="<?php echo htmlspecialchars($method['account_name'] ?? ''); ?>" required></div>
        <div class="field"><label>GCash QR Code Payload</label><textarea name="qr_payload" required><?php echo htmlspecialchars($method['qr_payload'] ?? ''); ?></textarea></div>
        <button class="btn" type="submit">Save Settings</button>
      </div>
      <div class="card">
        <h2>Current Customer GCash QR</h2>
        <?php $payload = $method['qr_payload'] ?? ''; ?>
        <img class="qr" alt="GCash payment QR code" src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?php echo urlencode($payload); ?>">
        <div class="muted">
          This QR code appears on the customer Payments page. Customers submit the bill, amount, and reference number; admins approve it in the Payments page.
        </div>
      </div>
    </form>
  </div>
</main>
</body>
</html>
