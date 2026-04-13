<?php
$checks = [];
$phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
$checks[] = ['label' => 'PHP ' . PHP_VERSION, 'ok' => $phpOk, 'note' => $phpOk ? 'Good.' : 'Need PHP 7.4+'];
$pdoOk = class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers());
$checks[] = ['label' => 'PHP PDO SQLite', 'ok' => $pdoOk, 'note' => $pdoOk ? 'Available.' : 'Enable pdo_sqlite in php.ini'];

$dbDir = __DIR__ . '/data/';
if (!is_dir($dbDir)) @mkdir($dbDir, 0755, true);
$dbOk = is_writable($dbDir);
$checks[] = ['label' => 'Data folder writable', 'ok' => $dbOk, 'note' => $dbOk ? 'Writable.' : 'chmod 755 web/data'];

$allOk = $phpOk && $pdoOk && $dbOk;
if ($allOk) {
    $dbPath = $dbDir . 'sla.sqlite';
    $db = new PDO('sqlite:' . $dbPath);
    $db->exec('CREATE TABLE IF NOT EXISTS tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        priority TEXT NOT NULL DEFAULT "P3",
        assignee TEXT DEFAULT "Unassigned",
        created_at TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT "Open",
        closed_at TEXT
    )');
    $cfg = "<?php\ndefine('DB_PATH', " . var_export($dbPath, true) . ");\nfunction get_db() { static \$db; if (!\$db) \$db = new PDO('sqlite:' . DB_PATH); return \$db; }\n";
    file_put_contents(__DIR__ . '/config.php', $cfg);
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>SLA Dashboard — Setup</title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="topbar"><div><h1>SLA Dashboard — Setup</h1><div class="sub">One-time setup</div></div></div>
<div class="container" style="max-width:680px"><div class="card"><h2>System Check</h2>
<?php foreach ($checks as $c): ?>
<div class="install-step">
  <div class="step-num <?= $c['ok'] ? 'done' : 'fail' ?>"><?= $c['ok'] ? '✓' : '✗' ?></div>
  <div class="step-content"><div class="step-title"><?= htmlspecialchars($c['label']) ?></div><div class="step-desc"><?= htmlspecialchars($c['note']) ?></div></div>
</div>
<?php endforeach; ?>
<?php if ($allOk): ?>
  <div class="alert alert-ok" style="margin-top:16px">✓ Database created. <a href="index.php">→ Open the dashboard</a></div>
<?php else: ?>
  <div class="alert alert-warn" style="margin-top:16px">Fix the issues above then refresh.</div>
<?php endif; ?>
</div>

<div class="card">
  <h2>How to use</h2>
  <ol style="padding-left:18px;color:#94a3b8;font-size:13px;line-height:2">
    <li>Visit this page — get all ticks — click Open the dashboard</li>
    <li>Add tickets manually using the form, or import a CSV</li>
    <li>Put it on a TV screen — it auto-refreshes every 30 seconds</li>
    <li>Red = breached, orange = critical, amber = warning, green = fine</li>
    <li>Close tickets with the Close link when resolved</li>
  </ol>
</div>
</div></body></html>
