<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
$uid = (int)$user['id'];
$canModerate = is_platform_owner() || has_permission('community.moderate');
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT t.*,u.id uid,u.first_name,u.last_name,u.profile_picture,u.role urole FROM forum_topics t JOIN users u ON u.id=t.user_id WHERE t.id=:id');
$stmt->execute([':id'=>$id]); $topic=$stmt->fetch();
if(!$topic){set_flash('error','That discussion could not be found.');redirect('forum.php');}
$error='';
if(post_guard()){
 require_verified_account();
 $action=$_POST['action']??'';
 if($action==='reply'){
  $body=trim($_POST['body']??'');$parentId=(int)($_POST['parent_reply_id']??0);$parent=null;
  if($parentId){$p=db()->prepare('SELECT id,user_id FROM forum_replies WHERE id=:id AND topic_id=:topic');$p->execute([':id'=>$parentId,':topic'=>$id]);$parent=$p->fetch();}
  if($topic['is_locked'])$error='This discussion is locked.';
  elseif($parentId && !$parent)$error='The comment you are replying to could not be found.';
  elseif(mb_strlen($body)<2||mb_strlen($body)>5000)$error='Your reply must be 2 to 5,000 characters.';
  else{
   $replyTo=$parent?(int)$parent['user_id']:(int)$topic['user_id'];
   db()->prepare('INSERT INTO forum_replies (topic_id,user_id,parent_reply_id,reply_to_user_id,body) VALUES (:t,:u,:parent,:reply_to,:body)')->execute([':t'=>$id,':u'=>$uid,':parent'=>$parentId?:null,':reply_to'=>$replyTo!==$uid?$replyTo:null,':body'=>$body]);
   $replyId=(int)db()->lastInsertId(); db()->prepare('UPDATE forum_topics SET last_activity=UTC_TIMESTAMP() WHERE id=:id')->execute([':id'=>$id]);
   if($replyTo!==$uid){$actor=full_name($user);notify_user($replyTo,'forum_reply','New reply to your discussion activity',$actor.' replied to a comment in “'.$topic['title'].'”.','topic.php?id='.$id.'#reply-'.$replyId,$uid);}
   audit_log('community.reply_created','forum_reply',$replyId,null,['topic_id'=>$id,'parent_reply_id'=>$parentId?:null]);set_flash('success','Reply posted.');redirect('topic.php?id='.$id.'#reply-'.$replyId);
  }
 }elseif($action==='edit_reply'){
  $rid=(int)($_POST['reply_id']??0);$body=trim($_POST['body']??'');
  if(mb_strlen($body)<2||mb_strlen($body)>5000)$error='Your edited reply must be 2 to 5,000 characters.';
  else{$q=db()->prepare('SELECT id,user_id,body FROM forum_replies WHERE id=:id AND topic_id=:t');$q->execute([':id'=>$rid,':t'=>$id]);$old=$q->fetch();if(!$old||((int)$old['user_id']!==$uid&&!$canModerate))$error='You are not authorised to edit that reply.';else{db()->prepare('UPDATE forum_replies SET body=:body WHERE id=:id')->execute([':body'=>$body,':id'=>$rid]);audit_log('community.reply_edited','forum_reply',$rid,['body'=>$old['body']],['body'=>$body]);set_flash('success','Reply updated.');redirect('topic.php?id='.$id.'#reply-'.$rid);}}
 }elseif($action==='delete_reply'){
  $rid=(int)($_POST['reply_id']??0);$q=db()->prepare('SELECT id,user_id FROM forum_replies WHERE id=:id AND topic_id=:t');$q->execute([':id'=>$rid,':t'=>$id]);$reply=$q->fetch();
  if($reply && ((int)$reply['user_id']===$uid||$canModerate)){db()->prepare('DELETE FROM forum_replies WHERE id=:id')->execute([':id'=>$rid]);audit_log('community.reply_deleted','forum_reply',$rid,null,['topic_id'=>$id]);set_flash('info','Reply deleted.');}else set_flash('error','You are not authorised to delete that reply.');redirect('topic.php?id='.$id);
 }elseif($action==='delete_topic' && ($canModerate||(int)$topic['uid']===$uid)){
  db()->prepare('DELETE FROM forum_topics WHERE id=:id')->execute([':id'=>$id]);audit_log('community.topic_deleted','forum_topic',$id,['title'=>$topic['title']],null);set_flash('info','Discussion deleted.');redirect('forum.php');
 }elseif($action==='toggle_lock' && $canModerate){db()->prepare('UPDATE forum_topics SET is_locked=1-is_locked WHERE id=:id')->execute([':id'=>$id]);audit_log('community.topic_lock_toggled','forum_topic',$id,['locked'=>(int)$topic['is_locked']],['locked'=>1-(int)$topic['is_locked']]);redirect('topic.php?id='.$id);}
}
$stmt=db()->prepare('SELECT r.*,u.id uid,u.first_name,u.last_name,u.profile_picture,u.role urole,reply_to.first_name reply_to_first,reply_to.last_name reply_to_last FROM forum_replies r JOIN users u ON u.id=r.user_id LEFT JOIN users reply_to ON reply_to.id=r.reply_to_user_id WHERE r.topic_id=:t ORDER BY r.created_at,r.id');$stmt->execute([':t'=>$id]);$allReplies=$stmt->fetchAll();$tree=[];foreach($allReplies as $r){$r['children']=[];$tree[(int)$r['id']]=$r;} $roots=[];foreach(array_keys($tree) as $rid){$parent=(int)($tree[$rid]['parent_reply_id']??0);if($parent&&isset($tree[$parent]))$tree[$parent]['children'][]=&$tree[$rid];else$roots[]=&$tree[$rid];}unset($r);
$pageTitle=$topic['title'];$activePage='forum';require __DIR__.'/includes/header.php';
function render_reply_tree(array $replies,int $depth,int $uid,bool $canModerate,int $topicId):void{
 foreach($replies as $r){$owner=(int)$r['uid']===$uid;$style = 'margin-left:' . (min(3, $depth) * 22) . 'px';?>
 <article class="thread-reply" id="reply-<?= (int)$r['id'] ?>" style="<?= e($style) ?>">
  <div class="post"><?= avatar($r,'sm') ?><div class="post-body"><div class="post-head"><a href="member.php?id=<?= (int)$r['uid'] ?>"><?= e(full_name($r)) ?></a><?php if($r['urole']!=='member'): ?><span class="badge badge-ok"><?= e(role_label($r['urole'])) ?></span><?php endif; ?><span class="muted small"><?= e(time_ago($r['created_at'])) ?></span></div>
   <?php if($r['reply_to_first']): ?><p class="reply-context">Replying to <strong><?= e($r['reply_to_first'].' '.$r['reply_to_last']) ?></strong></p><?php endif; ?><p><?= nl($r['body']) ?></p><div class="thread-actions"><details><summary>Reply</summary><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="parent_reply_id" value="<?= (int)$r['id'] ?>"><textarea name="body" maxlength="5000" required placeholder="Write a reply to <?= e($r['first_name']) ?>"></textarea><button class="btn btn-small">Post reply</button></form></details><?php if($owner||$canModerate): ?><details><summary>Edit</summary><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="edit_reply"><input type="hidden" name="reply_id" value="<?= (int)$r['id'] ?>"><textarea name="body" maxlength="5000" required><?= e($r['body']) ?></textarea><button class="btn btn-small">Save changes</button></form></details><form method="post" class="inline-form" onsubmit="return confirm('Delete this reply and any replies underneath it?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_reply"><input type="hidden" name="reply_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-small btn-outline" type="submit">Delete</button></form><?php endif; ?></div>
  </div></div>
  <?php if(!empty($r['children'])): ?><div class="thread-children"><?php render_reply_tree($r['children'],$depth+1,$uid,$canModerate,$topicId); ?></div><?php endif; ?></article>
 <?php }
}
?>
<p><a href="forum.php">← All discussions</a></p>
<div class="page-head"><div><h1><?= e($topic['title']) ?></h1><p class="meta"><span class="tag tag-soft"><?= e($topic['category']) ?></span><?php if($topic['is_locked']): ?><span class="badge">Locked</span><?php endif; ?></p></div><?php if($canModerate): ?><form method="post" class="inline-form no-print"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_lock"><button class="btn btn-small btn-outline"><?= $topic['is_locked']?'Unlock':'Lock' ?> discussion</button></form><?php endif; ?></div>
<article class="post topic-post"><?= avatar($topic,'sm') ?><div class="post-body"><div class="post-head"><a href="member.php?id=<?= (int)$topic['uid'] ?>"><?= e(full_name($topic)) ?></a><span class="muted small"><?= e(time_ago($topic['created_at'])) ?></span></div><p><?= nl($topic['body']) ?></p><?php if($canModerate||(int)$topic['uid']===$uid): ?><form method="post" class="inline-form" onsubmit="return confirm('Delete this discussion and all replies?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_topic"><button class="btn btn-small btn-danger">Delete discussion</button></form><?php endif; ?></div></article>
<section class="thread-list"><h2>Comments and replies</h2><?php if($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><?php if($roots): render_reply_tree($roots,0,$uid,$canModerate,$id); else: ?><p class="empty">No replies yet. Start the conversation.</p><?php endif; ?></section>
<div id="end"></div><?php if($topic['is_locked']): ?><p class="alert alert-info">This discussion is locked, so new replies are turned off.</p><?php else: ?><section class="card"><h2>Add a comment</h2><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="reply"><textarea name="body" maxlength="5000" required></textarea><button class="btn btn-small">Post comment</button></form></section><?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
