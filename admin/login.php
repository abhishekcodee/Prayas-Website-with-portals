<?php
require_once dirname(__DIR__) . '/config/app.php';

$error = '';
if (isAdminLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT id, name, email, password, role, status FROM admin WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            if (($admin['status'] ?? 'active') !== 'active') {
                $error = "This admin account is inactive.";
            } else {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['admin_logged_in'] = true;

                $pdo->prepare("UPDATE admin SET last_login = CURRENT_TIMESTAMP WHERE id = ?")->execute([$admin['id']]);
                header("Location: dashboard.php");
                exit;
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — PRAYAS Platform</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#060f20;--surface:#0d1a33;--card:#12223f;--line:#1f3256;--ink:#f8fafc;--muted:#93a1ba;--brand:#e4572e;--brand-hover:#c9441d;--navy:#0c2d5e}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',system-ui,sans-serif}
body{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;color:var(--ink);-webkit-font-smoothing:antialiased;
  background:radial-gradient(700px 420px at 85% -10%,rgba(228,87,46,.28),transparent 60%),radial-gradient(700px 420px at -10% 110%,rgba(56,108,196,.32),transparent 60%),linear-gradient(135deg,#0c2d5e 0%,#081d3f 55%,#060f22 100%)}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background-image:linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);background-size:48px 48px;-webkit-mask-image:radial-gradient(ellipse at 50% 40%,#000 20%,transparent 70%);mask-image:radial-gradient(ellipse at 50% 40%,#000 20%,transparent 70%)}
.login-box{position:relative;background:rgba(13,26,51,.82);-webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.1);border-radius:24px;max-width:440px;width:100%;padding:44px 40px;box-shadow:0 30px 60px -20px rgba(0,0,0,.6)}
.login-box::before{content:"";position:absolute;top:0;left:40px;right:40px;height:3px;border-radius:0 0 3px 3px;background:linear-gradient(90deg,var(--brand),#f5a172)}
.brand{text-align:center;margin-bottom:32px}
.brand h1{font-family:'Sora',sans-serif;font-size:28px;font-weight:800;letter-spacing:-.02em;color:#fff}
.brand span{display:inline-block;font-size:11.5px;color:#ffc9a8;text-transform:uppercase;letter-spacing:.14em;font-weight:700;margin-top:10px;padding:6px 12px;border-radius:999px;background:rgba(228,87,46,.12);border:1px solid rgba(228,87,46,.3)}
.field{margin-bottom:18px}
label{display:block;font-size:13px;font-weight:600;margin-bottom:8px;color:#cdd6e6}
input{width:100%;padding:13px 15px;background:rgba(6,15,32,.7);border:1.5px solid var(--line);border-radius:12px;color:#fff;font-size:15px;outline:none;transition:border-color .2s,box-shadow .2s}
input::placeholder{color:#5f6f8c}
input:focus{border-color:var(--brand);box-shadow:0 0 0 4px rgba(228,87,46,.2)}
.btn{width:100%;margin-top:6px;padding:14px;min-height:48px;background:linear-gradient(180deg,#ee6a3f,var(--brand) 55%,var(--brand-hover));color:#fff;border:none;border-radius:999px;font-weight:700;font-size:15px;cursor:pointer;box-shadow:0 10px 24px -8px rgba(228,87,46,.6);transition:transform .18s,box-shadow .18s}
.btn:hover{transform:translateY(-1px);box-shadow:0 14px 30px -8px rgba(228,87,46,.7)}
.alert{background:rgba(228,87,46,.12);border:1px solid rgba(228,87,46,.45);border-left:4px solid var(--brand);color:#ffc9a8;padding:12px 14px;border-radius:10px;font-size:13.5px;margin-bottom:20px}
.meta-links{margin-top:26px;padding-top:20px;border-top:1px solid rgba(255,255,255,.08);text-align:center;font-size:13px;color:var(--muted);line-height:2}
.meta-links a{color:#9cc1ff;text-decoration:none;font-weight:600}
.meta-links a:hover{color:#fff}
@media (max-width:480px){.login-box{padding:34px 22px}}
</style>
</head>
<body>
<div class="login-box">
  <div class="brand">
    <h1>PRAYAS</h1>
    <span>Administration Portal</span>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="field">
      <label for="email">Admin Email</label>
      <input type="email" id="email" name="email" placeholder="admin@prayas.org" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="••••••••" required>
    </div>
    <button type="submit" class="btn">Sign In to Dashboard</button>
  </form>

  <div class="meta-links">
    <a href="../index.html">← Back to Main Website</a> &nbsp;|&nbsp; 
    <a href="../student-portal/admin/login.php">Candidate Admin Panel →</a>
  </div>
</div>
</body>
</html>
