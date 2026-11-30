<?php
require_once __DIR__.'/includes/functions.php';require_login();$uid=(int)current_user()['id'];$assessmentId=(int)($_GET['id']??0);
$q=db()->prepare('SELECT a.*,c.id course_id,c.title course_title,c.access_type,c.status course_status FROM course_assessments a JOIN courses c ON c.id=a.course_id WHERE a.id=:id');$q->execute([':id'=>$assessmentId]);$assessment=$q->fetch();if(!$assessment||$assessment['course_status']!=='published'){set_flash('error','Assessment not found.');redirect('courses.php');}
if(!can_access_course($uid,['id'=>$assessment['course_id'],'access_type'=>$assessment['access_type']])){set_flash('error','Complete payment or enrol in the course before taking this assessment.');redirect('course.php?id='.$assessment['course_id']);}
$qs=db()->prepare('SELECT id,question_text,options_json FROM assessment_questions WHERE assessment_id=:a ORDER BY sort_order,id');$qs->execute([':a'=>$assessmentId]);$questions=$qs->fetchAll();
$results=null;
if(post_guard()){
 require_verified_account();
 $answers=$_POST['answers']??[];$correct=0;$normal=[];
 foreach($questions as $question){$options=json_decode($question['options_json'],true)?:[];$answer=is_string($answers[$question['id']]??null)?$answers[$question['id']]:'';$normal[$question['id']]=$answer;if(isset($options[$answer])){$qcorrect=db()->prepare('SELECT correct_option FROM assessment_questions WHERE id=:id');$qcorrect->execute([':id'=>$question['id']]);if(hash_equals((string)$qcorrect->fetchColumn(),$answer))$correct++;}}
 $total=count($questions);$score=$total?round(($correct/$total)*100,2):0;$passed=$total>0 && $score >= (int)$assessment['passing_score'];
 db()->prepare('INSERT INTO assessment_attempts (assessment_id,user_id,score,passed,answers_json) VALUES (:a,:u,:s,:p,:answers)')->execute([':a'=>$assessmentId,':u'=>$uid,':s'=>$score,':p'=>$passed?1:0,':answers'=>json_encode($normal)]);
 audit_log('course.assessment_submitted','assessment',$assessmentId,null,['user_id'=>$uid,'score'=>$score,'passed'=>$passed]);
 $code=$passed && $assessment['is_final'] ? issue_course_certificate($uid,(int)$assessment['course_id']) : null;
 $results=['score'=>$score,'passed'=>$passed,'certificate'=>$code];
}
$attempts=db()->prepare('SELECT score,passed,submitted_at FROM assessment_attempts WHERE assessment_id=:a AND user_id=:u ORDER BY submitted_at DESC LIMIT 5');$attempts->execute([':a'=>$assessmentId,':u'=>$uid]);$history=$attempts->fetchAll();
$pageTitle=$assessment['title'];$activePage='courses';require __DIR__.'/includes/header.php';
?>
<div class="page-head"><div><p class="eyebrow"><?= e($assessment['course_title']) ?></p><h1><?= e($assessment['title']) ?></h1><p class="muted">Pass mark: <?= (int)$assessment['passing_score'] ?>% · <?= $assessment['is_final']?'Final assessment':'Practice assessment' ?></p></div></div>
<?php if($results): ?><div class="card <?= $results['passed']?'course-result-pass':'course-result-fail' ?>"><h2><?= $results['passed']?'Assessment passed':'Keep practising' ?></h2><p>Your score: <strong><?= number_format($results['score'],2) ?>%</strong></p><?php if($results['certificate']): ?><p><a class="btn" href="certificate.php?code=<?= e(urlencode($results['certificate'])) ?>">View your certificate</a></p><?php else: ?><p class="muted">You can review the lessons and try again. Your latest passing attempt is used for certificate eligibility.</p><?php endif; ?></div><?php endif; ?>
<?php if(!$questions): ?><div class="empty-state">Questions have not been added to this assessment yet.</div><?php else: ?><form method="post" class="stack"><?= csrf_field() ?><?php foreach($questions as $i=>$question): $opts=json_decode($question['options_json'],true)?:[]; ?><section class="card"><h3><?= ($i+1).'. '.e($question['question_text']) ?></h3><?php foreach($opts as $key=>$value): ?><label class="assessment-option"><input type="radio" name="answers[<?= (int)$question['id'] ?>]" value="<?= e($key) ?>" required> <span><strong><?= e($key) ?>.</strong> <?= e($value) ?></span></label><?php endforeach; ?></section><?php endforeach; ?><button class="btn" type="submit">Submit assessment</button></form><?php endif; ?>
<?php if($history): ?><section><h2>Previous attempts</h2><div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Score</th><th>Result</th></tr></thead><tbody><?php foreach($history as $h): ?><tr><td><?= e(local_datetime($h['submitted_at'])) ?></td><td><?= number_format((float)$h['score'],2) ?>%</td><td><?= $h['passed']?'Passed':'Not passed' ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
