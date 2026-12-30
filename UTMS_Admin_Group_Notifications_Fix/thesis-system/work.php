<?php
require 'includes/bootstrap.php'; requireLogin();
$me=(int)$_SESSION['user_id']; $role=$_SESSION['user_type'];
$where=['admin'=>'1=1','supervisor'=>'t.supervisor_id='.$me,'student'=>'t.thesis_id IN (SELECT thesis_id FROM thesis_students WHERE student_id='.$me.')'][$role];
$mine=q("SELECT t.* FROM theses t WHERE $where ORDER BY t.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$msg=''; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $tid=(int)($_POST['tid']??0); $t=array_column($mine,null,'thesis_id')[$tid]??null; $do=$_POST['do']??'';
 if(!$t){http_response_code(403);exit('Access denied');}
 if($do==='upload' && $role==='student'){
  if(!in_array($t['group_status'],['approved','assigned'],true)) $error='Your group must be approved first.';
  elseif(!q("SELECT 1 FROM topic_proposals WHERE thesis_id=? AND proposal_status='approved'",[$tid])->num_rows) $error='Your topic proposal must be approved first.';
  else { $f=$_FILES['doc']??null; $ext=strtolower(pathinfo($f['name']??'',PATHINFO_EXTENSION)); $head=($f && $f['error']===UPLOAD_ERR_OK)?file_get_contents($f['tmp_name'],false,null,0,4):'';
   if(!$f || $f['error']!==UPLOAD_ERR_OK || !(($ext==='pdf' && $head==='%PDF') || ($ext==='docx' && str_starts_with($head,'PK'))) || $f['size']>10*1024*1024) $error='Upload a valid PDF or DOCX file up to 10 MB.';
   else { $stored=bin2hex(random_bytes(16)).'.'.$ext; $dir=__DIR__.'/uploads/theses'; if(!is_dir($dir)) mkdir($dir,0755,true); if(move_uploaded_file($f['tmp_name'],$dir.'/'.$stored)){ q("INSERT INTO submissions (thesis_id,version_number,uploaded_by,file_name,file_path) SELECT ?,COALESCE(MAX(version_number),0)+1,?,?,? FROM submissions WHERE thesis_id=?",[$tid,$me,mb_substr(basename($f['name']),0,255),$stored,$tid]); q("UPDATE theses SET thesis_status='in_progress' WHERE thesis_id=? AND thesis_status='not_started'",[$tid]); if(!empty($t['supervisor_id'])) notifyUser((int)$t['supervisor_id'],'New thesis submission','A group has uploaded a thesis document for your review.','/thesis-system/work.php'); redirect('work.php?uploaded=1'); } else $error='The upload could not be saved.'; }
  }
 } elseif($do==='defense_upload' && $role==='student'){
  if(!in_array($t['thesis_status'],['ready_for_defense','in_progress'],true)) $error='Defense files are available after thesis review.';
  else { $f=$_FILES['doc']??null; $ext=strtolower(pathinfo($f['name']??'',PATHINFO_EXTENSION)); $head=($f && $f['error']===UPLOAD_ERR_OK)?file_get_contents($f['tmp_name'],false,null,0,4):'';
   if(!$f || $f['error']!==UPLOAD_ERR_OK || !(($ext==='pdf' && $head==='%PDF') || ($ext==='pptx' && str_starts_with($head,'PK')) || ($ext==='docx' && str_starts_with($head,'PK'))) || $f['size']>20*1024*1024) $error='Upload a valid PDF, PPTX or DOCX file up to 20 MB.';
   else { $stored='def_'.bin2hex(random_bytes(16)).'.'.$ext; $dir=__DIR__.'/uploads/theses'; if(!is_dir($dir)) mkdir($dir,0755,true); if(move_uploaded_file($f['tmp_name'],$dir.'/'.$stored)){ q("INSERT INTO defense_files (thesis_id,uploaded_by,file_name,file_path) VALUES (?,?,?,?)",[$tid,$me,mb_substr(basename($f['name']),0,255),$stored]); if(!empty($t['supervisor_id'])) notifyUser((int)$t['supervisor_id'],'New defense file uploaded','A group uploaded defense material.','/thesis-system/work.php'); redirect('work.php?defense_uploaded=1'); } else $error='The upload could not be saved.'; }
  }
 } elseif($do==='review' && $role==='supervisor'){
  $sid=(int)($_POST['id']??0); $decision=$_POST['choice']??''; $comment=trim($_POST['text']??'');
  if(!in_array($decision,['approved','revision_required','rejected'],true)) $error='Select a valid review decision.';
  elseif(!q("SELECT 1 FROM submissions WHERE submission_id=? AND thesis_id=?",[$sid,$tid])->num_rows) $error='Submission not found.';
  else { q("INSERT INTO reviews (submission_id,reviewer_id,decision,comments) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reviewer_id=VALUES(reviewer_id),decision=VALUES(decision),comments=VALUES(comments),reviewed_at=NOW()",[$sid,$me,$decision,$comment]); if($decision==='approved') q("UPDATE theses SET thesis_status='ready_for_defense' WHERE thesis_id=?",[$tid]); foreach(q("SELECT student_id FROM thesis_students WHERE thesis_id=?",[$tid]) as $m) notifyUser((int)$m['student_id'],'Thesis submission reviewed','Your submission review decision is: '.str_replace('_',' ',$decision).($comment?' Feedback: '.$comment:''),'/thesis-system/work.php'); redirect('work.php?reviewed=1'); }
 } elseif($do==='defense' && $role==='admin'){
  if($t['thesis_status']!=='ready_for_defense' && empty($t['defense_outcome'])) { $error='The thesis must be approved for defense before recording a result.'; }
  $choice=$_POST['choice']??''; $date=$_POST['date']??''; $text=trim($_POST['text']??'');
  if(!$error && (!in_array($choice,['passed','failed'],true) || !$date || !strtotime($date))) $error='Enter a valid defense date and result.';
  if(!$error) { q("UPDATE theses SET defense_date=?,defense_outcome=?,defense_remarks=?,thesis_status=? WHERE thesis_id=?",[date('Y-m-d H:i:s',strtotime($date)),$choice,$text,$choice==='passed'?'completed':'ready_for_defense',$tid]); foreach(q("SELECT student_id FROM thesis_students WHERE thesis_id=?",[$tid]) as $m) notifyUser((int)$m['student_id'],'Defense result recorded','Your defense result is: '.ucfirst($choice).($text?' — '.$text:''),'/thesis-system/work.php'); redirect('work.php?defense_saved=1'); }
 } else {http_response_code(403);exit('Action not allowed');}
}
function workForm($tid,$do,$id=0){echo '<form method="post" enctype="multipart/form-data"><input type="hidden" name="tid" value="'.(int)$tid.'"><input type="hidden" name="do" value="'.e($do).'"><input type="hidden" name="id" value="'.(int)$id.'">';}
page_top('Thesis Work',app_links());
echo '<div class="page-heading"><div><h2>Thesis Work & Defense</h2><p>Upload documents, review submissions and manage defense results.</p></div></div>';
if(isset($_GET['uploaded'])) echo '<div class="success">Thesis document uploaded successfully.</div>'; if(isset($_GET['defense_uploaded'])) echo '<div class="success">Defense file uploaded successfully.</div>'; if(isset($_GET['reviewed'])) echo '<div class="success">Review saved successfully.</div>'; if(isset($_GET['defense_saved'])) echo '<div class="success">Defense result saved.</div>'; if($error) echo '<div class="alert">'.e($error).'</div>';
if(!$mine) echo '<article>No thesis groups are available for your account.</article>';
foreach($mine as $t){$tid=(int)$t['thesis_id']; $approved=q("SELECT 1 FROM topic_proposals WHERE thesis_id=? AND proposal_status='approved'",[$tid])->num_rows>0;
 echo '<article><div class="section-head"><div><h3>'.e($t['group_name']).'</h3><p>Group: <b>'.e($t['group_status']).'</b> · Thesis: <b>'.e(str_replace('_',' ',$t['thesis_status'])).'</b></p></div><span class="badge">'.($approved?'Topic approved':'Topic not approved').'</span></div>';
 echo '<h4>Thesis submissions</h4>'; $subs=q("SELECT s.*,r.decision,r.comments FROM submissions s LEFT JOIN reviews r USING(submission_id) WHERE s.thesis_id=? ORDER BY s.version_number DESC",[$tid]);
 if(!$subs->num_rows) echo '<p>No thesis documents uploaded yet.</p>';
 foreach($subs as $s){echo '<div class="file-row"><div><b>Version '.(int)$s['version_number'].':</b> '.e($s['file_name']).'<p><small>'.e($s['uploaded_at']).' · '.e(str_replace('_',' ',$s['decision']??'Awaiting review')).'</small></p>'.($s['comments']?'<p>'.e($s['comments']).'</p>':'').'</div><a class="btn btn-light" href="download.php?id='.(int)$s['submission_id'].'">Download</a></div>'; if($role==='supervisor'){workForm($tid,'review',$s['submission_id']); echo '<select name="choice"><option value="approved">Approve</option><option value="revision_required">Request revision</option><option value="rejected">Reject</option></select><textarea name="text" placeholder="Review feedback"></textarea><button class="btn">Save review</button></form>';}}
 if($role==='student' && $approved && in_array($t['group_status'],['approved','assigned'],true)){workForm($tid,'upload');echo '<label>Upload thesis (PDF/DOCX, max 10 MB)<input type="file" name="doc" accept=".pdf,.docx" required></label><button class="btn">Upload thesis</button></form>';}
 echo '<h4>Defense files</h4>'; $dfs=q("SELECT * FROM defense_files WHERE thesis_id=? ORDER BY created_at DESC",[$tid]); if(!$dfs->num_rows) echo '<p>No defense files uploaded yet.</p>'; foreach($dfs as $df) echo '<div class="file-row"><span>'.e($df['file_name']).' <small>'.e($df['created_at']).'</small></span><a class="btn btn-light" href="download.php?defense='.(int)$df['defense_file_id'].'">Download</a></div>';
 if($role==='student' && $approved && in_array($t['thesis_status'],['ready_for_defense','in_progress'],true)){workForm($tid,'defense_upload');echo '<label>Upload defense presentation/document (PDF, PPTX or DOCX, max 20 MB)<input type="file" name="doc" accept=".pdf,.pptx,.docx" required></label><button class="btn btn-light">Upload defense file</button></form>';}
 if($role==='admin' && ($t['thesis_status']==='ready_for_defense' || !empty($t['defense_outcome']))){echo '<h4>Defense result</h4>'; workForm($tid,'defense'); echo '<label>Defense date<input type="datetime-local" name="date" required></label><select name="choice"><option value="passed">Passed</option><option value="failed">Failed</option></select><textarea name="text" placeholder="Defense remarks"></textarea><button class="btn">Save defense result</button></form>'; if($t['defense_outcome']) echo '<p>Recorded result: <b>'.e($t['defense_outcome']).'</b> · '.e($t['defense_date']).'</p>'; }
 echo '</article>'; }
page_bottom();
