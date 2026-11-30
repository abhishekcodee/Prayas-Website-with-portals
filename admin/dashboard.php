<?php
require_once dirname(__DIR__) . '/config/app.php';
requireAdmin();

$pdo = getDb();

// Handle inline status update if submitted via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $enquiryId = (int)($_POST['enquiry_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $allowed = ['new', 'in_progress', 'contacted', 'converted', 'closed'];
    if ($enquiryId > 0 && in_array($newStatus, $allowed, true)) {
        $stmt = $pdo->prepare("UPDATE enquiries SET status = ?, notes = ? WHERE id = ?");
        $stmt->execute([$newStatus, $notes, $enquiryId]);
        header("Location: dashboard.php?msg=updated");
        exit;
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $enquiryId = (int)($_POST['enquiry_id'] ?? 0);
    if ($enquiryId > 0) {
        $stmt = $pdo->prepare("DELETE FROM enquiries WHERE id = ?");
        $stmt->execute([$enquiryId]);
        header("Location: dashboard.php?msg=deleted");
        exit;
    }
}

// Metrics
$totalEnquiries = (int)$pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn();
$newEnquiries = (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn();
$contactedEnquiries = (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE status IN ('contacted', 'in_progress')")->fetchColumn();

$totalCandidates = 0;
try {
    $totalCandidates = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
} catch (Exception $e) {}

// Filters
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ? OR organisation LIKE ?)";
    $term = "%$search%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}
if (!empty($roleFilter)) {
    $where[] = "role = ?";
    $params[] = $roleFilter;
}
if (!empty($statusFilter)) {
    $where[] = "status = ?";
    $params[] = $statusFilter;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT * FROM enquiries $whereSql ORDER BY created_at DESC LIMIT 50");
$stmt->execute($params);
$enquiries = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — PRAYAS Platform</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#060f20;--surface:#0d1a33;--card:#12223f;--line:#1f3256;--ink:#f8fafc;--muted:#93a1ba;--brand:#e4572e;--green:#22c55e;--blue:#60a5fa;--amber:#f59e0b}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',system-ui,sans-serif}
body{background:var(--bg);color:var(--ink);min-height:100vh;-webkit-font-smoothing:antialiased;
  background-image:radial-gradient(900px 400px at 100% -10%,rgba(228,87,46,.10),transparent 60%),radial-gradient(900px 400px at 0% 0%,rgba(56,108,196,.14),transparent 60%)}
header{position:sticky;top:0;z-index:50;background:rgba(13,26,51,.85);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border-bottom:1px solid var(--line);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
header::after{content:"";position:absolute;left:0;right:0;bottom:-1px;height:2px;background:linear-gradient(90deg,var(--brand),#f5a172 35%,transparent 70%)}
.brand{display:flex;align-items:center;gap:12px}
.brand h2{font-family:'Sora',sans-serif;font-size:21px;font-weight:800;letter-spacing:-.02em;color:#fff}
.brand span{background:rgba(228,87,46,.14);border:1px solid rgba(228,87,46,.35);color:#ffc9a8;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em}
.nav-actions{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.nav-actions a{color:#cdd6e6;text-decoration:none;font-size:14px;font-weight:600;transition:color .15s}
.nav-actions a:hover{color:#fff}
.btn{background:linear-gradient(180deg,#ee6a3f,var(--brand) 55%,#c9441d);color:#fff;padding:10px 18px;min-height:40px;border-radius:999px;text-decoration:none;font-size:13.5px;font-weight:700;border:1px solid transparent;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;box-shadow:0 8px 20px -8px rgba(228,87,46,.6);transition:transform .15s,box-shadow .15s,background-color .15s}
.btn:hover{transform:translateY(-1px)}
.btn-secondary{background:var(--card);border:1px solid var(--line);box-shadow:none;color:#e6ebf3}
.btn-secondary:hover{background:#1a2d50;border-color:#2c4473}
.wrap{max-width:1320px;margin:32px auto;padding:0 28px}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-bottom:28px}
.stat-card{position:relative;overflow:hidden;background:linear-gradient(180deg,var(--card),var(--surface));border:1px solid var(--line);border-radius:16px;padding:22px 24px;box-shadow:0 12px 30px -18px rgba(0,0,0,.7)}
.stat-card::after{content:"";position:absolute;right:-40px;top:-40px;width:120px;height:120px;border-radius:50%;border:22px solid rgba(255,255,255,.03)}
.stat-card span{display:block;font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;font-weight:700}
.stat-card h3{font-family:'Sora',sans-serif;font-size:36px;font-weight:800;letter-spacing:-.03em;margin-top:8px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:26px;margin-bottom:28px;box-shadow:0 16px 40px -24px rgba(0,0,0,.8)}
.card h3{font-size:19px;letter-spacing:-.01em}
.filter-bar{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:22px;padding:14px;background:rgba(6,15,32,.55);border:1px solid var(--line);border-radius:14px}
.filter-bar input,.filter-bar select{background:var(--bg);border:1.5px solid var(--line);color:#fff;padding:10px 14px;min-height:42px;border-radius:10px;font-size:14px;outline:none;transition:border-color .15s,box-shadow .15s}
.filter-bar input:focus,.filter-bar select:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(228,87,46,.2)}
.filter-bar input{flex:1;min-width:240px}
.table-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:14px}
table{width:100%;border-collapse:collapse;text-align:left;font-size:13.5px;min-width:900px}
th{position:sticky;top:0;background:#0a1630;padding:13px 16px;font-weight:700;font-size:11.5px;color:var(--muted);border-bottom:1px solid var(--line);text-transform:uppercase;letter-spacing:.08em;white-space:nowrap}
td{padding:16px;border-bottom:1px solid var(--line);vertical-align:top;line-height:1.55}
tbody tr:last-child td{border-bottom:0}
tbody tr{transition:background-color .15s}
tbody tr:hover{background:rgba(255,255,255,.025)}
.badge{display:inline-block;padding:4px 10px;border-radius:99px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}
.badge-new{background:rgba(228,87,46,.16);color:#ffb495;border:1px solid rgba(228,87,46,.4)}
.badge-in_progress{background:rgba(245,158,11,.16);color:#fde68a;border:1px solid rgba(245,158,11,.4)}
.badge-contacted{background:rgba(96,165,250,.16);color:#bfdbfe;border:1px solid rgba(96,165,250,.4)}
.badge-converted{background:rgba(34,197,94,.16);color:#bbf7d0;border:1px solid rgba(34,197,94,.4)}
.badge-closed{background:rgba(148,163,184,.16);color:#cbd5e1;border:1px solid rgba(148,163,184,.4)}
.action-btn{background:transparent;border:1px solid var(--line);color:#cdd6e6;padding:6px 10px;margin:0 4px 4px 0;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;transition:background-color .15s,color .15s}
.action-btn:hover{background:var(--line);color:#fff}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(3,8,18,.72);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);z-index:999;align-items:center;justify-content:center;padding:16px}
.modal.on{display:flex}
.modal-content{background:var(--surface);border:1px solid var(--line);border-radius:18px;max-width:540px;width:100%;padding:28px;box-shadow:0 30px 60px -20px rgba(0,0,0,.8)}
.modal-content h3{font-family:'Sora',sans-serif;font-size:19px;margin-bottom:16px}
.modal-content label{display:block;font-size:12.5px;font-weight:600;margin-bottom:6px;color:var(--muted)}
.modal-content select,.modal-content textarea{width:100%;background:var(--bg);border:1.5px solid var(--line);color:#fff;padding:11px 12px;border-radius:10px;font-size:14px;margin-bottom:14px;outline:none;font-family:inherit}
.modal-content select:focus,.modal-content textarea:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(228,87,46,.2)}
@media (max-width:720px){header{padding:12px 18px}.nav-actions{gap:12px;font-size:13px}.wrap{padding:0 16px;margin:20px auto}.card{padding:18px}.stat-card h3{font-size:30px}.filter-bar input{min-width:0;flex-basis:100%}}
</style>
</head>
<body>

<header>
  <div class="brand">
    <h2>PRAYAS</h2>
    <span>Master Admin</span>
  </div>
  <div class="nav-actions">
    <a href="../student-portal/admin/dashboard.php" target="_blank">Candidate Portal Admin ↗</a>
    <a href="../index.html" target="_blank">View Site ↗</a>
    <span style="color:var(--muted);font-size:13px">Logged in as: <strong><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></strong></span>
    <a href="logout.php" class="btn btn-secondary" style="padding:6px 12px">Logout</a>
  </div>
</header>

<div class="wrap">
  <div class="stats-grid">
    <div class="stat-card">
      <span>Total Website Enquiries</span>
      <h3 style="color:var(--blue)"><?= number_format($totalEnquiries) ?></h3>
    </div>
    <div class="stat-card">
      <span>New Unhandled</span>
      <h3 style="color:var(--brand)"><?= number_format($newEnquiries) ?></h3>
    </div>
    <div class="stat-card">
      <span>In Progress / Contacted</span>
      <h3 style="color:var(--amber)"><?= number_format($contactedEnquiries) ?></h3>
    </div>
    <div class="stat-card">
      <span>Student Candidates</span>
      <h3 style="color:var(--green)"><?= number_format($totalCandidates) ?></h3>
    </div>
  </div>

  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
      <div>
        <h3 style="font-family:'Sora',sans-serif">Website Enquiries & Leads</h3>
        <p style="color:var(--muted);font-size:13px;margin-top:4px">All enquiries submitted through the contact and application forms.</p>
      </div>
      <div>
        <a href="../api/enquiries-export.php?search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>" class="btn btn-secondary">📥 Export to CSV</a>
      </div>
    </div>

    <form method="GET" class="filter-bar">
      <input type="text" name="search" placeholder="Search by name, email, phone, organisation..." value="<?= htmlspecialchars($search) ?>">
      <select name="role">
        <option value="">All Roles</option>
        <option value="Student / Graduate" <?= $roleFilter === 'Student / Graduate' ? 'selected' : '' ?>>Student / Graduate</option>
        <option value="MSME / Manufacturer" <?= $roleFilter === 'MSME / Manufacturer' ? 'selected' : '' ?>>MSME / Manufacturer</option>
        <option value="Government / Policy" <?= $roleFilter === 'Government / Policy' ? 'selected' : '' ?>>Government / Policy</option>
        <option value="Academic Institution" <?= $roleFilter === 'Academic Institution' ? 'selected' : '' ?>>Academic Institution</option>
        <option value="CSR / Foundation" <?= $roleFilter === 'CSR / Foundation' ? 'selected' : '' ?>>CSR / Foundation</option>
      </select>
      <select name="status">
        <option value="">All Statuses</option>
        <option value="new" <?= $statusFilter === 'new' ? 'selected' : '' ?>>New</option>
        <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
        <option value="contacted" <?= $statusFilter === 'contacted' ? 'selected' : '' ?>>Contacted</option>
        <option value="converted" <?= $statusFilter === 'converted' ? 'selected' : '' ?>>Converted</option>
        <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Closed</option>
      </select>
      <button type="submit" class="btn">Filter</button>
      <?php if (!empty($search) || !empty($roleFilter) || !empty($statusFilter)): ?>
        <a href="dashboard.php" class="btn btn-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Name & Contact</th>
            <th>Organisation</th>
            <th>Role</th>
            <th>Message</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($enquiries)): ?>
            <tr>
              <td colspan="8" style="text-align:center;padding:30px;color:var(--muted)">No enquiries match the criteria.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($enquiries as $row): ?>
              <tr>
                <td>#<?= $row['id'] ?></td>
                <td>
                  <strong><?= htmlspecialchars($row['name']) ?></strong><br>
                  <a href="mailto:<?= htmlspecialchars($row['email']) ?>" style="color:var(--blue);text-decoration:none"><?= htmlspecialchars($row['email']) ?></a><br>
                  <a href="tel:<?= htmlspecialchars($row['phone']) ?>" style="color:var(--muted);text-decoration:none"><?= htmlspecialchars($row['phone']) ?></a>
                </td>
                <td><?= htmlspecialchars($row['organisation'] ?: '-') ?></td>
                <td><span style="font-weight:600"><?= htmlspecialchars($row['role']) ?></span></td>
                <td style="max-width:320px;word-break:break-word">
                  <?= nl2br(htmlspecialchars($row['message'])) ?>
                  <?php if (!empty($row['notes'])): ?>
                    <div style="margin-top:6px;background:#0d1627;padding:6px 10px;border-radius:6px;font-size:12px;color:#cbd5e1">
                      <strong>Note:</strong> <?= htmlspecialchars($row['notes']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge badge-<?= htmlspecialchars($row['status']) ?>">
                    <?= htmlspecialchars(str_replace('_', ' ', $row['status'])) ?>
                  </span>
                </td>
                <td style="color:var(--muted);font-size:12px;white-space:nowrap">
                  <?= date('M d, Y h:i A', strtotime($row['created_at'])) ?>
                </td>
                <td>
                  <button class="action-btn" onclick="openEditModal(<?= htmlspecialchars(json_encode($row)) ?>)">Edit Status</button>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Delete enquiry #<?= $row['id'] ?>?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="enquiry_id" value="<?= $row['id'] ?>">
                    <button type="submit" class="action-btn" style="color:#fda4af;border-color:rgba(225,29,72,.3)">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
  <div class="modal-content">
    <h3>Update Enquiry Status</h3>
    <form method="POST" id="editForm">
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="enquiry_id" id="modalEnquiryId">
      
      <p id="modalName" style="font-weight:700;margin-bottom:12px"></p>

      <label for="modalStatus">Status</label>
      <select name="status" id="modalStatus">
        <option value="new">New</option>
        <option value="in_progress">In Progress</option>
        <option value="contacted">Contacted</option>
        <option value="converted">Converted</option>
        <option value="closed">Closed</option>
      </select>

      <label for="modalNotes">Internal Admin Notes</label>
      <textarea name="notes" id="modalNotes" rows="3" placeholder="Add follow-up notes, conversation logs, etc."></textarea>

      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px">
        <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
        <button type="submit" class="btn">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(row) {
  document.getElementById('modalEnquiryId').value = row.id;
  document.getElementById('modalName').textContent = '#' + row.id + ' — ' + row.name + ' (' + row.role + ')';
  document.getElementById('modalStatus').value = row.status;
  document.getElementById('modalNotes').value = row.notes || '';
  document.getElementById('editModal').classList.add('on');
}
function closeEditModal() {
  document.getElementById('editModal').classList.remove('on');
}
window.onclick = function(e) {
  if (e.target === document.getElementById('editModal')) {
    closeEditModal();
  }
};
</script>
</body>
</html>
