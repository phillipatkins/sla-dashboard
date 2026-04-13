<?php
if (!file_exists(__DIR__ . '/config.php')) { header('Location: install.php'); exit; }
require __DIR__ . '/config.php';

$db = get_db();

// Handle actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare('INSERT INTO tickets (title, priority, assignee, created_at, status) VALUES (?, ?, ?, datetime("now"), "Open")');
    $stmt->execute([
        trim($_POST['title'] ?? ''),
        $_POST['priority'] ?? 'P3',
        trim($_POST['assignee'] ?? 'Unassigned'),
    ]);
    header('Location: index.php'); exit;
}

if ($action === 'close' && isset($_GET['id'])) {
    $db->prepare('UPDATE tickets SET status = "Closed", closed_at = datetime("now") WHERE id = ?')
       ->execute([(int)$_GET['id']]);
    header('Location: index.php'); exit;
}

if ($action === 'import' && !empty($_FILES['csv'])) {
    $lines = file($_FILES['csv']['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $headers = array_map('trim', str_getcsv(array_shift($lines)));
    $idxOf = array_flip(array_map('strtolower', $headers));
    $imported = 0;
    foreach ($lines as $line) {
        $row = array_map('trim', str_getcsv($line));
        $title    = $row[$idxOf['title'] ?? -1] ?? null;
        $priority = strtoupper($row[$idxOf['priority'] ?? -1] ?? 'P3');
        $assignee = $row[$idxOf['assignee'] ?? -1] ?? 'Unassigned';
        $created  = $row[$idxOf['created_at'] ?? -1] ?? date('Y-m-d H:i:s');
        if (!$title || !in_array($priority, ['P1','P2','P3','P4'])) continue;
        $db->prepare('INSERT INTO tickets (title, priority, assignee, created_at, status) VALUES (?, ?, ?, ?, "Open")')
           ->execute([$title, $priority, $assignee, $created]);
        $imported++;
    }
    header('Location: index.php?imported=' . $imported); exit;
}

// Load open tickets
$tickets = $db->query("SELECT * FROM tickets WHERE status = 'Open' ORDER BY created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
$slaMins = ['P1' => 60, 'P2' => 240, 'P3' => 480, 'P4' => 1440];

foreach ($tickets as &$t) {
    $sla     = $slaMins[$t['priority']] ?? 240;
    $created = strtotime($t['created_at']);
    $elapsed = (time() - $created) / 60;
    $remaining = $sla - $elapsed;

    if ($remaining <= 0) {
        $t['status_class']  = 'breached';
        $t['time_display']  = 'BREACHED +' . abs((int)$remaining) . 'm';
    } elseif ($remaining <= $sla * 0.25) {
        $t['status_class']  = 'critical';
        $t['time_display']  = (int)$remaining . 'm left';
    } elseif ($remaining <= $sla * 0.5) {
        $t['status_class']  = 'warning';
        $t['time_display']  = (int)$remaining . 'm left';
    } else {
        $h = (int)($remaining / 60);
        $m = (int)($remaining % 60);
        $t['status_class']  = 'ok';
        $t['time_display']  = $h > 0 ? "{$h}h {$m}m left" : "{$m}m left";
    }
    $t['sort_key'] = $remaining;
}

usort($tickets, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);

// Analyst workload
$workload = [];
foreach ($tickets as $t) {
    $workload[$t['assignee']] = ($workload[$t['assignee']] ?? 0) + 1;
}
arsort($workload);

$breached = count(array_filter($tickets, fn($t) => $t['status_class'] === 'breached'));
$critical = count(array_filter($tickets, fn($t) => $t['status_class'] === 'critical'));

// Recent closed
$closedRecent = $db->query("SELECT * FROM tickets WHERE status='Closed' ORDER BY closed_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="refresh" content="30">
<title>SLA Dashboard</title>
<link rel="stylesheet" href="assets/style.css">
<style>
  .layout { display: flex; min-height: calc(100vh - 57px); }
  .main-area { flex: 1; padding: 20px; overflow-y: auto; }
  .sidebar-panel { width: 240px; background: #1a1d27; border-left: 1px solid #2d3148; padding: 20px 16px; }
  .add-form input, .add-form select { margin-bottom: 8px; }
  .p-badge { display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; }
  .P1 { background:#7f1d1d; color:#fca5a5; } .P2 { background:#78350f; color:#fcd34d; }
  .P3 { background:#1e3a5f; color:#93c5fd; } .P4 { background:#1e2d1e; color:#86efac; }
  .time-breached { color:#f87171; font-weight:700; }
  .time-critical  { color:#fb923c; font-weight:700; }
  .time-warning   { color:#fbbf24; }
  .time-ok        { color:#4ade80; }
  tr.breached { background: rgba(248,113,113,0.07); }
  tr.critical  { background: rgba(251,146,60,0.05); }
  .section-title { font-size:11px; text-transform:uppercase; letter-spacing:.5px; color:#64748b; margin-bottom:10px; margin-top:16px; }
  .analyst-row { display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid #1e2235; font-size:13px; }
  .analyst-count { font-weight:700; padding:2px 8px; border-radius:12px; background:#23263a; font-size:12px; }
  .analyst-count.busy { background:#7f1d1d; color:#fca5a5; }
</style>
</head>
<body>

<div class="topbar">
  <div><h1>SLA Dashboard</h1></div>
  <div style="display:flex;gap:10px;align-items:center">
    <?php if ($breached > 0): ?><span class="badge badge-red"><?= $breached ?> BREACHED</span><?php endif; ?>
    <?php if ($critical > 0): ?><span class="badge badge-orange"><?= $critical ?> CRITICAL</span><?php endif; ?>
    <span class="badge badge-blue"><?= count($tickets) ?> OPEN</span>
    <span class="text-muted" style="font-size:12px">Auto-refreshes every 30s</span>
    <a href="install.php" class="text-muted" style="font-size:12px">Setup</a>
  </div>
</div>

<div class="layout">

  <div class="main-area">

    <?php if (isset($_GET['imported'])): ?>
    <div class="alert alert-ok" style="margin-bottom:16px">✓ Imported <?= (int)$_GET['imported'] ?> tickets from CSV</div>
    <?php endif; ?>

    <?php if (empty($tickets)): ?>
    <div class="alert alert-info">No open tickets. Add one using the form on the right, or import a CSV.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Ticket</th><th>Priority</th><th>Assignee</th><th>Time Remaining</th><th>Opened</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tickets as $t): ?>
        <tr class="<?= $t['status_class'] ?>">
          <td class="mono text-muted">#<?= $t['id'] ?></td>
          <td><?= htmlspecialchars($t['title']) ?></td>
          <td><span class="p-badge <?= $t['priority'] ?>"><?= $t['priority'] ?></span></td>
          <td class="text-muted"><?= htmlspecialchars($t['assignee']) ?></td>
          <td class="time-<?= $t['status_class'] ?>"><?= $t['time_display'] ?></td>
          <td class="text-muted" style="font-size:12px"><?= date('d/m H:i', strtotime($t['created_at'])) ?></td>
          <td><a href="?action=close&id=<?= $t['id'] ?>" onclick="return confirm('Close ticket #<?= $t['id'] ?>?')" style="font-size:12px;color:#64748b">Close</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <?php if ($closedRecent): ?>
    <div class="section-title" style="margin-top:28px">Recently Closed</div>
    <table style="opacity:.6">
      <thead><tr><th>ID</th><th>Ticket</th><th>Priority</th><th>Assignee</th><th>Closed</th></tr></thead>
      <tbody>
        <?php foreach ($closedRecent as $t): ?>
        <tr>
          <td class="mono text-muted">#<?= $t['id'] ?></td>
          <td><?= htmlspecialchars($t['title']) ?></td>
          <td><span class="p-badge <?= $t['priority'] ?>"><?= $t['priority'] ?></span></td>
          <td class="text-muted"><?= htmlspecialchars($t['assignee']) ?></td>
          <td class="text-muted" style="font-size:12px"><?= $t['closed_at'] ? date('d/m H:i', strtotime($t['closed_at'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <div class="sidebar-panel">

    <div class="section-title">Add Ticket</div>
    <form method="POST" class="add-form">
      <input type="hidden" name="action" value="add">
      <label>Title</label>
      <input type="text" name="title" placeholder="Ticket description" required>
      <label>Priority</label>
      <select name="priority">
        <option value="P1">P1 — 1 hour</option>
        <option value="P2">P2 — 4 hours</option>
        <option value="P3" selected>P3 — 8 hours</option>
        <option value="P4">P4 — 24 hours</option>
      </select>
      <label>Assignee</label>
      <input type="text" name="assignee" placeholder="Name">
      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:4px">Add Ticket</button>
    </form>

    <div class="section-title" style="margin-top:20px">Import CSV</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="import">
      <input type="file" name="csv" accept=".csv" style="display:block;margin-bottom:8px;font-size:12px;color:#94a3b8">
      <button type="submit" class="btn btn-secondary" style="width:100%;font-size:12px">Import</button>
    </form>

    <div class="section-title" style="margin-top:20px">Analyst Workload</div>
    <?php foreach ($workload as $analyst => $count): ?>
    <div class="analyst-row">
      <span><?= htmlspecialchars($analyst) ?></span>
      <span class="analyst-count <?= $count >= 5 ? 'busy' : '' ?>"><?= $count ?></span>
    </div>
    <?php endforeach; ?>

    <div style="margin-top:20px; font-size:11px; color:#475569; line-height:1.8">
      P1 = 1h &nbsp; P2 = 4h<br>P3 = 8h &nbsp; P4 = 24h
    </div>
  </div>

</div>
</body>
</html>
