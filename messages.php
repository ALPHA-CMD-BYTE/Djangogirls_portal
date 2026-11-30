<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
require_verified_account();
if (!platform_schema_ready()) { set_flash('error', 'Please apply the platform upgrade database migration first.'); redirect('dashboard.php'); }
$user = current_user();
$uid = (int) $user['id'];
$conversationId = (int) ($_GET['c'] ?? 0);
$error = '';

if (isset($_GET['with'])) {
    $targetId = (int) $_GET['with'];
    $existing = db()->prepare(
        'SELECT c.id FROM conversations c
         JOIN conversation_participants a ON a.conversation_id = c.id AND a.user_id = :a
         JOIN conversation_participants b ON b.conversation_id = c.id AND b.user_id = :b LIMIT 1'
    );
    $existing->execute([':a' => $uid, ':b' => $targetId]);
    $existingId = (int) $existing->fetchColumn();
    if ($existingId) {
        redirect('messages.php?c=' . $existingId);
    }
    if (can_start_conversation($uid, $targetId)) {
        $conversationId = get_or_create_conversation($uid, $targetId);
        redirect('messages.php?c=' . $conversationId);
    }
    set_flash('error', 'A private conversation is not available for this relationship. Active mentees and mentors, administrators, and community peers can message within the platform rules.');
    redirect('messages.php');
}

if (post_guard()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'send') {
        $conversationId = (int) ($_POST['conversation_id'] ?? 0);
        $body = trim($_POST['message_body'] ?? '');
        if (!user_is_conversation_participant($conversationId, $uid)) {
            $error = 'You are not a participant in this conversation.';
        } elseif (mb_strlen($body) < 1 || mb_strlen($body) > 5000) {
            $error = 'Messages must contain 1 to 5,000 characters.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, message_body) VALUES (:c, :u, :b)')
                    ->execute([':c' => $conversationId, ':u' => $uid, ':b' => $body]);
                $messageId = (int) $pdo->lastInsertId();
                $pdo->prepare('UPDATE conversations SET last_message_at = UTC_TIMESTAMP() WHERE id = :c')->execute([':c' => $conversationId]);
                $pdo->prepare('UPDATE conversation_participants SET last_read_at = UTC_TIMESTAMP() WHERE conversation_id = :c AND user_id = :u')
                    ->execute([':c' => $conversationId, ':u' => $uid]);
                $other = $pdo->prepare('SELECT user_id FROM conversation_participants WHERE conversation_id = :c AND user_id <> :u');
                $other->execute([':c' => $conversationId, ':u' => $uid]);
                $recipient = (int) $other->fetchColumn();
                if ($recipient) {
                    notify_user($recipient, 'message', 'New private message', full_name($user) . ' sent you a private message.', 'messages.php?c=' . $conversationId, $uid);
                }
                $pdo->commit();
                redirect('messages.php?c=' . $conversationId . '#latest');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Message send failed: ' . $e->getMessage());
                $error = 'The message could not be sent. Please try again.';
            }
        }
    }
}

$conversationRows = db()->prepare(
    'SELECT c.id, c.last_message_at, other.id AS other_id, other.first_name, other.last_name, other.role, other.profile_picture,
       (SELECT message_body FROM messages lm WHERE lm.conversation_id = c.id ORDER BY lm.id DESC LIMIT 1) AS last_body,
       (SELECT COUNT(*) FROM messages um WHERE um.conversation_id = c.id AND um.sender_id <> :sender_user
         AND (mine.last_read_at IS NULL OR um.created_at > mine.last_read_at)) AS unread_count
     FROM conversations c
     JOIN conversation_participants mine ON mine.conversation_id = c.id AND mine.user_id = :mine_user
     JOIN conversation_participants theirs ON theirs.conversation_id = c.id AND theirs.user_id <> :other_user
     JOIN users other ON other.id = theirs.user_id
     ORDER BY COALESCE(c.last_message_at, c.created_at) DESC'
);
$conversationRows->execute([':mine_user' => $uid, ':other_user' => $uid, ':sender_user' => $uid]);
$conversations = $conversationRows->fetchAll();
$active = null;
$messages = [];
$otherUser = null;
$lastId = 0;
if ($conversationId > 0 && user_is_conversation_participant($conversationId, $uid)) {
    $stmt = db()->prepare(
        'SELECT u.id, u.first_name, u.last_name, u.role, u.profile_picture
         FROM conversation_participants cp JOIN users u ON u.id = cp.user_id
         WHERE cp.conversation_id = :c AND cp.user_id <> :u LIMIT 1'
    );
    $stmt->execute([':c' => $conversationId, ':u' => $uid]);
    $otherUser = $stmt->fetch() ?: null;
    if ($otherUser) {
        db()->prepare('UPDATE conversation_participants SET last_read_at = UTC_TIMESTAMP() WHERE conversation_id = :c AND user_id = :u')
            ->execute([':c' => $conversationId, ':u' => $uid]);
        $stmt = db()->prepare(
            'SELECT m.id, m.sender_id, m.message_body, m.created_at, u.first_name, u.last_name
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = :c ORDER BY m.id DESC LIMIT 100'
        );
        $stmt->execute([':c' => $conversationId]);
        $messages = array_reverse($stmt->fetchAll());
        if ($messages) $lastId = (int) end($messages)['id'];
        $active = $conversationId;
    }
}

$pageTitle = 'Private messages';
$activePage = 'messages';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Private messages</h1><p class="muted">One-to-one conversations stay visible only to their participants.</p></div><span class="badge badge-ok">Private by participant access</span></div>
<?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="message-layout">
  <aside class="card" style="margin:0">
    <div class="card-head"><h2>Conversations</h2><a class="link-more" href="members.php">Find people</a></div>
    <div class="conversation-list">
      <?php foreach ($conversations as $c): ?>
        <a class="conversation-link<?= $active === (int) $c['id'] ? ' active' : '' ?>" href="messages.php?c=<?= (int) $c['id'] ?>">
          <?= avatar($c, 'sm') ?><span class="conversation-summary"><strong><?= e(full_name($c)) ?></strong><small><?= e($c['last_body'] ?: 'Start the conversation') ?></small></span>
          <?php if ((int) $c['unread_count'] > 0): ?><span class="badge-count"><?= (int) $c['unread_count'] ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <?php if (!$conversations): ?><div class="empty-state">You do not have a conversation yet. Open a member or mentor profile to start an authorised chat.</div><?php endif; ?>
    </div>
  </aside>
  <section class="chat-panel">
    <?php if ($active && $otherUser): ?>
      <div class="card-head" style="padding:14px 18px;margin:0;border-bottom:1px solid var(--line)"><div class="meta" style="margin:0"><?= avatar($otherUser, 'sm') ?><div><strong><?= e(full_name($otherUser)) ?></strong><small class="muted" style="display:block"><?= e(role_label($otherUser['role'])) ?></small></div></div><a href="member.php?id=<?= (int) $otherUser['id'] ?>" class="btn btn-small btn-outline">View profile</a></div>
      <div class="chat-messages" id="latest" data-message-poll data-conversation="<?= (int) $active ?>" data-last-id="<?= $lastId ?>" data-endpoint="messages_feed.php">
        <?php foreach ($messages as $m): ?><article class="chat-message<?= (int) $m['sender_id'] === $uid ? ' mine' : '' ?>"><p><?= nl($m['message_body']) ?></p><small><?= e(full_name(['first_name' => $m['first_name'], 'last_name' => $m['last_name']])) ?> · <?= e(local_datetime($m['created_at'])) ?></small></article><?php endforeach; ?>
        <?php if (!$messages): ?><p class="muted center">Say hello and start your conversation.</p><?php endif; ?>
      </div>
      <form method="post" class="chat-compose">
        <?= csrf_field() ?><input type="hidden" name="action" value="send"><input type="hidden" name="conversation_id" value="<?= (int) $active ?>">
        <label class="sr-only" for="message_body">Write a message</label><textarea id="message_body" name="message_body" placeholder="Write a private message..." maxlength="5000" required></textarea>
        <button type="submit" class="btn">Send</button>
      </form>
    <?php else: ?>
      <div class="empty-state" style="margin:auto;max-width:420px"><h2>Choose a conversation</h2><p>Messages are refreshed automatically while a conversation is open. Only participants can view the message history.</p></div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
