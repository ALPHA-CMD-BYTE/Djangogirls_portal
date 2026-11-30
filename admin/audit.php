<?php
$base='../'; require_once __DIR__.'/../includes/functions.php'; require_permission('audit.view');
$actor=(int)($_GET['actor']??0); $where=$actor?'WHERE a.actor_id=:actor':'';
$sql="SELECT a.*,u.first_name,u.last_name,u.email FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_id $where ORDER BY a.created_at DESC LIMIT 300";
$stmt=db()->prepare($sql); $stmt->execute($actor?[':actor'=>$actor]:[]); $logs=$stmt->fetchAll();
$pageTitle='Administrative audit log'; $activePage='admin'; $adminActive='audit'; require __DIR__.'/../includes/header.php'; require __DIR__.'/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Administrative audit log</h1><p class="muted">A record of permission-controlled administrative decisions and platform changes.</p></div></div>
<?php if($actor): ?><p class="small"><a href="audit.php">Clear administrator filter</a></p><?php endif; ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Date / time</th><th>Administrator</th><th>Action</th><th>Target</th><th>Previous values</th><th>Updated values</th><th>IP address</th></tr></thead><tbody><?php foreach($logs as $r): ?><tr><td><?= e(local_datetime($r['created_at'])) ?></td><td><?= e(trim(($r['first_name']??'').' '.($r['last_name']??'')) ?: 'System') ?><br><small class="muted"><?= e($r['email']??'') ?></small></td><td><?= e($r['action_key']) ?></td><td><?= e($r['target_type']) ?> #<?= (int)$r['target_id'] ?></td><td><code><?= e($r['before_data']??'—') ?></code></td><td><code><?= e($r['after_data']??'—') ?></code></td><td><?= e($r['ip_address']??'—') ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php if(!$logs): ?><p class="empty-state">No audit events have been recorded yet.</p><?php endif; ?>
<?php require __DIR__.'/../includes/footer.php'; ?>
