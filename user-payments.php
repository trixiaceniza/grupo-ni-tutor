<?php
require_once 'user-auth.php';

$conn->query("CREATE TABLE IF NOT EXISTS payment_methods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  method_name VARCHAR(80) NOT NULL DEFAULT 'GCash',
  account_name VARCHAR(120) NOT NULL DEFAULT '',
  account_number VARCHAR(80) NOT NULL DEFAULT '',
  qr_payload TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS payment_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bill_id INT NOT NULL,
  user_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method_name VARCHAR(80) NOT NULL,
  reference_no VARCHAR(120) NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (bill_id),
  INDEX (user_id)
)");

$conn->query("UPDATE payment_methods SET method_name = 'GCash' WHERE is_active = 1");
$method = $conn->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetch_assoc();
if (!$method) {
  $payload = "GCash Payment\nAccount: Water Billing Office\nNumber: 09XX XXX XXXX";
  $stmt = $conn->prepare("INSERT INTO payment_methods (method_name, account_name, account_number, qr_payload, is_active) VALUES ('GCash', 'Water Billing Office', '09XX XXX XXXX', ?, 1)");
  $stmt->bind_param('s', $payload);
  $stmt->execute();
  $stmt->close();
  $method = $conn->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetch_assoc();
}


$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $billId = (int)($_POST['bill_id'] ?? 0);
  $reference = trim($_POST['reference_no'] ?? '');
  $amount = 0.0;
  $stmt = $conn->prepare("SELECT amount FROM bills WHERE id = ? AND user_id = ? AND status = 'unpaid' LIMIT 1");
  $stmt->bind_param('ii', $billId, $user_id);
  $stmt->execute();
  $bill = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$bill) {
    $flash = 'Please select a valid unpaid bill.';
  } elseif ($reference === '') {
    $flash = 'Please enter your payment reference number.';
  } else {
    $amount = (float)$bill['amount'];
    $methodName = 'GCash';
    $stmt = $conn->prepare("INSERT INTO payment_records (bill_id, user_id, amount, method_name, reference_no) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('iidss', $billId, $user_id, $amount, $methodName, $reference);
    $stmt->execute();
    $stmt->close();
    $flash = 'Payment submitted. Please wait for admin approval.';
  }
}

$unpaid = [];
$stmt = $conn->prepare("SELECT * FROM bills WHERE user_id = ? AND status = 'unpaid' ORDER BY billing_year DESC, billing_month DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $unpaid[] = $row;
}
$stmt->close();

$payments = [];
$stmt = $conn->prepare("SELECT p.*, b.billing_month, b.billing_year FROM payment_records p JOIN bills b ON b.id = p.bill_id WHERE p.user_id = ? ORDER BY p.created_at DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $payments[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Payments</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root{--deep:#0a1628;--aqua:#22a8d4;--accent:#00e5ff;--warn:#ff6b6b;--success:#4dd9ac;--sidebar-w:240px;--card-bg:rgba(13,23,43,.95);--border:rgba(34,168,212,.18);--text:rgba(255,255,255,.85);--muted:rgba(255,255,255,.42);--glass:rgba(255,255,255,.04)}*{box-sizing:border-box;margin:0;padding:0}body{font-family:'DM Sans',sans-serif;background:linear-gradient(180deg,#040e1e,#0d3a5c);color:var(--text);min-height:100vh;display:flex}.sidebar{position:fixed;inset:0 auto 0 0;width:var(--sidebar-w);background:rgba(8,16,32,.96);border-right:1px solid var(--border);display:flex;flex-direction:column;padding-bottom:20px}.sb-logo{padding:20px;border-bottom:1px solid var(--border);color:white;font-family:'Playfair Display',serif;font-size:1.15rem}.sb-logo span{color:var(--aqua)}.sb-section{padding:16px 12px 4px}.sb-section-label{font-size:.65rem;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);padding:0 8px;margin-bottom:6px}.sb-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:var(--muted);font-size:.875rem;text-decoration:none;margin-bottom:2px;transition:all .18s}.sb-item svg{width:18px;height:18px;fill:currentColor;flex-shrink:0}.sb-item:hover,.sb-item.active{background:var(--glass);color:var(--aqua)}.sb-item.active{border-left:2px solid var(--aqua);padding-left:10px}.sb-bottom{margin-top:auto;padding:0 12px}.sb-user{padding:12px;border:1px solid var(--border);border-radius:10px;background:var(--glass)}.logout-btn{display:block;margin-top:8px;padding:9px;text-align:center;border-radius:9px;color:#ff9f9f;text-decoration:none;background:rgba(255,107,107,.1);font-size:.8rem}.main{margin-left:var(--sidebar-w);width:calc(100% - var(--sidebar-w))}.topbar{height:62px;border-bottom:1px solid var(--border);background:rgba(8,16,32,.9);display:flex;align-items:center;padding:0 28px}.topbar-title{font-family:'Playfair Display',serif;color:white;font-size:1.2rem}.content{padding:28px}.grid{display:grid;grid-template-columns:.85fr 1.15fr;gap:18px}.card{background:var(--card-bg);border:1px solid var(--border);border-radius:16px;padding:22px}.card h2{font-size:1rem;color:white;margin-bottom:14px}.qr{width:220px;height:220px;background:white;border-radius:12px;padding:10px;display:block;margin-bottom:14px}.field{margin-bottom:14px}.field label{display:block;font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px}.field input,.field select{width:100%;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:11px 13px;color:white}.field option{background:#0d2f5e}.btn{border:0;border-radius:10px;padding:11px 18px;background:linear-gradient(135deg,var(--aqua),var(--accent));color:#06101e;font-weight:700;cursor:pointer}.flash{margin-bottom:16px;padding:12px 14px;border-radius:10px;background:rgba(34,168,212,.13);border:1px solid rgba(34,168,212,.25);color:var(--aqua)}table{width:100%;border-collapse:collapse}th{font-size:.68rem;letter-spacing:1px;text-transform:uppercase;color:var(--muted);padding:9px 10px;text-align:left;border-bottom:1px solid var(--border)}td{padding:12px 10px;border-bottom:1px solid rgba(255,255,255,.05);font-size:.84rem}.badge{display:inline-flex;padding:4px 10px;border-radius:999px;font-size:.72rem}.pending{background:rgba(255,193,7,.14);color:#ffd36b}.approved{background:rgba(77,217,172,.14);color:var(--success)}.rejected{background:rgba(255,107,107,.14);color:var(--warn)}.muted{color:var(--muted);font-size:.84rem;line-height:1.6}
</style>
</head>
<body>
<aside class="sidebar"><div class="sb-logo">Water<span> Billing</span></div><div class="sb-section"><div class="sb-section-label">Menu</div><a class="sb-item" href="user-dashboard.php"><svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>My Dashboard</a><a class="sb-item" href="user-bills.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>My Bills</a><a class="sb-item active" href="user-payments.php"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 4H4V6h16v2zm0 10H4v-6h16v6z"/></svg>Payments</a><a class="sb-item" href="user-settings.php"><svg viewBox="0 0 24 24"><path d="M19.43 12.98c.04-.32.07-.65.07-.98s-.02-.66-.07-.98l2.11-1.65-2-3.46-2.49 1a7.1 7.1 0 0 0-1.69-.98L15 3h-4l-.36 2.93c-.6.23-1.16.56-1.69.98l-2.49-1-2 3.46 2.11 1.65c-.04.32-.07.65-.07.98s.02.66.07.98l-2.11 1.65 2 3.46 2.49-1c.52.4 1.08.73 1.69.98L11 21h4l.36-2.93c.6-.25 1.16-.58 1.69-.98l2.49 1 2-3.46-2.11-1.65zM13 15.5A3.5 3.5 0 1 1 13 8a3.5 3.5 0 0 1 0 7.5z"/></svg>Account & Settings</a></div><div class="sb-bottom"><div class="sb-user"><div style="color:white;font-weight:600"><?php echo htmlspecialchars($user_name); ?></div><div style="color:var(--muted);font-size:.75rem">Account Holder</div></div><a class="logout-btn" href="logout.php">Sign Out</a></div></aside>
<main class="main">
  <div class="topbar"><div class="topbar-title">Payments</div></div>
  <div class="content">
    <?php if ($flash): ?><div class="flash"><?php echo htmlspecialchars($flash); ?></div><?php endif; ?>
    <div class="grid">
      <div class="card">
        <h2>Scan GCash QR to Pay</h2>
        <img class="qr" alt="GCash payment QR code" src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?php echo urlencode($method['qr_payload'] ?? 'GCash Water Billing Payment'); ?>">
        <div class="muted">
          GCash<br>
          <?php echo htmlspecialchars($method['account_name'] ?? 'Water Billing Office'); ?><br>
          <?php echo htmlspecialchars($method['account_number'] ?? ''); ?>
        </div>
      </div>
      <div class="card">
        <h2>Submit Payment</h2>
        <form method="post">
          <div class="field"><label>Unpaid Bill</label><select name="bill_id" required><option value="">Select bill</option><?php foreach ($unpaid as $bill): ?><option value="<?php echo (int)$bill['id']; ?>">#<?php echo (int)$bill['id']; ?> · <?php echo date('F Y', mktime(0,0,0,(int)$bill['billing_month'],1,(int)$bill['billing_year'])); ?> · ₱<?php echo number_format((float)$bill['amount'], 2); ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Reference Number</label><input name="reference_no" placeholder="Enter payment reference" required></div>
          <button class="btn" type="submit">Submit for Approval</button>
        </form>
      </div>
    </div>
    <div class="card" style="margin-top:18px">
      <h2>Payment History</h2>
      <table><thead><tr><th>Date</th><th>Bill</th><th>Amount</th><th>Reference</th><th>Status</th><th>Admin Note</th></tr></thead><tbody>
        <?php foreach ($payments as $payment): ?><tr><td><?php echo date('M d, Y', strtotime($payment['created_at'])); ?></td><td>#<?php echo (int)$payment['bill_id']; ?> <?php echo date('F Y', mktime(0,0,0,(int)$payment['billing_month'],1,(int)$payment['billing_year'])); ?></td><td>₱<?php echo number_format((float)$payment['amount'], 2); ?></td><td><?php echo htmlspecialchars($payment['reference_no']); ?></td><td><span class="badge <?php echo htmlspecialchars($payment['status']); ?>"><?php echo ucfirst($payment['status']); ?></span></td><td class="muted"><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></td></tr><?php endforeach; ?>
        <?php if (!$payments): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:28px">No payment submissions yet.</td></tr><?php endif; ?>
      </tbody></table>
    </div>
  </div>
</main>
</body>
</html>
