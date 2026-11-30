<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
require_verified_account();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$uid = (int) current_user()['id'];
$conversationId = (int) ($_GET['conversation'] ?? 0);
$afterId = max(0, (int) ($_GET['after'] ?? 0));
if (!user_is_conversation_participant($conversationId, $uid)) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}
$stmt = db()->prepare(
    'SELECT m.id, m.sender_id, m.message_body, m.created_at, u.first_name, u.last_name
     FROM messages m JOIN users u ON u.id = m.sender_id
     WHERE m.conversation_id = :c AND m.id > :after ORDER BY m.id ASC LIMIT 50'
);
$stmt->execute([':c' => $conversationId, ':after' => $afterId]);
$out = [];
foreach ($stmt->fetchAll() as $m) {
    $out[] = [
        'id' => (int) $m['id'],
        'mine' => (int) $m['sender_id'] === $uid,
        'sender' => $m['first_name'] . ' ' . $m['last_name'],
        'body' => $m['message_body'],
        'time' => local_datetime($m['created_at']),
    ];
}
if ($out) {
    db()->prepare('UPDATE conversation_participants SET last_read_at = UTC_TIMESTAMP() WHERE conversation_id = :c AND user_id = :u')
        ->execute([':c' => $conversationId, ':u' => $uid]);
}
echo json_encode(['messages' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
