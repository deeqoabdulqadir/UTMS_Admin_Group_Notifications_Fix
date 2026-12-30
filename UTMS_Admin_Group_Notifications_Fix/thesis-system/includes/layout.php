<?php
// Shared header and footer
function page_top($title, $links) { ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | UTMS</title><link rel="stylesheet" href="/thesis-system/assets/css/style.css"></head><body>
<header><h1>University Thesis Management System</h1></header>
<nav><?php foreach ($links as $text => $url): ?><a href="<?= e($url) ?>"><?= e($text) ?></a> <?php endforeach; ?></nav>
<div class="container ui">
<?php }
function page_bottom() { echo '</div><footer><p>&copy; ' . date('Y') . ' UTMS</p></footer></body></html>'; }

// Run a prepared statement; returns the result set for SELECT
function q($sql, $params = []) { global $conn; $s = $conn->prepare($sql); $s->execute($params); return $s->get_result(); }
// Navigation for the signed-in role: label => [icon, url]
function app_links($up = '') {
    $role = $_SESSION['user_type'];
    $top = ['Dashboard' => ['⌂', "$up$role/dashboard.php"]];
    $end = ['Notifications' => ['●', "{$up}notifications.php"], 'Profile' => ['☺', "{$up}profile.php"], 'Logout' => ['↩', "{$up}auth/logout.php"]];
    $props = ['Topic Proposals' => ['▤', "{$up}proposals.php"]];
    $mid = [
        'admin' => ['Users' => ['👥', "{$up}admin/users.php"], 'Theses' => ['🎓', "{$up}admin/theses.php"], 'Group members' => ['♙', "{$up}admin/thesis-students.php"]] + $props + ['Defense & files' => ['✓', "{$up}work.php"], 'Content' => ['✎', "{$up}admin/content.php"], 'Reports' => ['▦', "{$up}admin/reports.php"]],
        'supervisor' => $props + ['Review submissions' => ['✓', "{$up}work.php"]],
        'student' => ['My group' => ['👥', "{$up}student/create-group.php"]] + $props + ['Upload thesis' => ['⇪', "{$up}work.php"]],
    ][$role];
    return $top + $mid + $end;
}
// Six-step progress bar and next action, from the database
function student_steps() {
    $me = (int) $_SESSION['user_id'];
    $t = q("SELECT t.* FROM theses t JOIN thesis_students s USING (thesis_id) WHERE s.student_id=?", [$me])->fetch_assoc();
    $id = $t['thesis_id'] ?? 0;
    $has = fn($sql) => q($sql, [$id])->num_rows > 0;
    $done = [
        'Group' => in_array($t['group_status'] ?? '', ['approved', 'assigned']),
        'Topic' => $has("SELECT 1 FROM topic_proposals WHERE thesis_id=? AND proposal_status='approved'"),
        'Supervisor' => !empty($t['supervisor_id']),
        'Submissions' => $has("SELECT 1 FROM submissions JOIN reviews USING (submission_id) WHERE thesis_id=? AND decision='approved'"),
        'Defense' => ($t['defense_outcome'] ?? '') === 'passed',
        'Completed' => ($t['thesis_status'] ?? '') === 'completed',
    ];
    $next = array_search(false, $done, true);
    $html = '<article class="steps">'; $n = 0;
    foreach ($done as $name => $ok) { $n++; $html .= '<div class="' . ($ok ? 'ok' : ($name === $next ? 'now' : '')) . '"><i>' . ($ok ? '✓' : $n) . "</i>$name</div>"; }
    $hint = ['Group' => ['Create your group and wait for approval', 'student/create-group.php'], 'Topic' => ['Submit your topic proposal', 'proposals.php'], 'Supervisor' => ['Wait for a supervisor to be assigned', 'student/dashboard.php'], 'Submissions' => ['Upload your thesis and read feedback', 'work.php'], 'Defense' => ['Prepare for your defense', 'work.php']][$next] ?? null;
    return $html . '</article>' . ($hint ? "<article><h3>Next step: {$hint[0]}</h3><a class=\"btn\" href=\"/thesis-system/{$hint[1]}\">Continue</a></article>" : '');
}
