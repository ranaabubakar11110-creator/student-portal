<?php
/**
 * Student Portal - academic business logic
 * (grades, attendance, performance tracker, recommendations, results, enrolment)
 */

/* ------------------------------ GRADES ---------------------------- */
function grade_scale(): array
{
    return [
        [90, 'A', 4.0], [85, 'A-', 3.7], [80, 'B+', 3.3], [75, 'B', 3.0], [70, 'B-', 2.7],
        [65, 'C+', 2.3], [60, 'C', 2.0], [50, 'D', 1.0], [0, 'F', 0.0],
    ];
}

function grade_from_pct(float $pct): array
{
    foreach (grade_scale() as $g) {
        if ($pct >= $g[0]) {
            return ['letter' => $g[1], 'point' => $g[2]];
        }
    }
    return ['letter' => 'F', 'point' => 0.0];
}

function grade_class(?string $letter): string
{
    if (!$letter) {
        return 'muted';
    }
    $c = $letter[0];
    if ($c === 'A') {
        return 'success';
    }
    if ($c === 'B') {
        return 'primary';
    }
    if ($c === 'C') {
        return 'warning';
    }
    return 'danger';
}

function pct_class($pct): string
{
    if ($pct === null) {
        return 'muted';
    }
    if ($pct >= 80) {
        return 'success';
    }
    if ($pct >= 65) {
        return 'primary';
    }
    if ($pct >= 50) {
        return 'warning';
    }
    return 'danger';
}

/* ------------------------- SEMESTER HELPERS ----------------------- */
function current_semester(): ?array
{
    static $s = false;
    if ($s === false) {
        $s = fetch_one('SELECT * FROM semesters WHERE is_current = 1 ORDER BY start_date DESC LIMIT 1')
            ?: fetch_one('SELECT * FROM semesters ORDER BY start_date DESC LIMIT 1');
    }
    return $s;
}

function semester_progress(?array $sem): int
{
    if (!$sem) {
        return 0;
    }
    $a = strtotime($sem['start_date']);
    $b = strtotime($sem['end_date']);
    if ($b <= $a) {
        return 0;
    }
    return (int) max(0, min(100, round((time() - $a) / ($b - $a) * 100)));
}

/* ----------------------------- ATTENDANCE ------------------------- */
function attendance_pct(array $row): ?float
{
    $total = (int) ($row['total'] ?? 0) - (int) ($row['excused'] ?? 0);
    if ($total <= 0) {
        return null;
    }
    return round(((int) $row['present'] + (int) $row['late']) * 100 / $total, 1);
}

function attendance_summary(int $studentId, ?int $courseId = null): array
{
    $sql = "SELECT COUNT(*) AS total, COALESCE(SUM(status='present'),0) AS present, COALESCE(SUM(status='late'),0) AS late,
                   COALESCE(SUM(status='absent'),0) AS absent, COALESCE(SUM(status='excused'),0) AS excused
            FROM attendance WHERE student_id = ?";
    $p = [$studentId];
    if ($courseId) {
        $sql .= ' AND course_id = ?';
        $p[] = $courseId;
    }
    $r = fetch_one($sql, $p) ?: ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
    $r['pct'] = attendance_pct($r);
    return $r;
}

function attendance_by_course(int $studentId): array
{
    $rows = fetch_all(
        "SELECT c.id, c.code, c.title, COUNT(a.id) AS total, COALESCE(SUM(a.status='present'),0) AS present,
                COALESCE(SUM(a.status='late'),0) AS late, COALESCE(SUM(a.status='absent'),0) AS absent,
                COALESCE(SUM(a.status='excused'),0) AS excused
         FROM enrollments e JOIN courses c ON c.id = e.course_id
         LEFT JOIN attendance a ON a.course_id = c.id AND a.student_id = e.student_id
         WHERE e.student_id = ? AND e.status = 'enrolled'
         GROUP BY c.id, c.code, c.title ORDER BY c.code",
        [$studentId]
    );
    foreach ($rows as &$r) {
        $r['pct'] = attendance_pct($r);
    }
    return $rows;
}

function attendance_status_class(?float $pct): string
{
    if ($pct === null) {
        return 'muted';
    }
    return $pct >= 85 ? 'success' : ($pct >= 75 ? 'primary' : ($pct >= 60 ? 'warning' : 'danger'));
}

/* ---------------------- PERFORMANCE TRACKER ----------------------- */
/** Course-wise performance for one student (assignments 40% + exams 60%). */
function student_course_grades(int $sid): array
{
    $rows = fetch_all(
        "SELECT c.id, c.code, c.title, c.credits, s.name AS semester_name, s.start_date, s.is_current, e.status AS enroll_status,
            (SELECT AVG(r.marks_obtained / ex.total_marks * 100) FROM results r JOIN exams ex ON ex.id = r.exam_id
              WHERE ex.course_id = c.id AND r.student_id = e.student_id AND ex.total_marks > 0) AS exam_pct,
            (SELECT AVG(sub.marks / a.max_marks * 100) FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id
              WHERE a.course_id = c.id AND sub.student_id = e.student_id AND sub.marks IS NOT NULL AND a.max_marks > 0) AS assign_pct,
            (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assign_total,
            (SELECT COUNT(*) FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id
              WHERE a.course_id = c.id AND sub.student_id = e.student_id) AS assign_submitted
         FROM enrollments e JOIN courses c ON c.id = e.course_id JOIN semesters s ON s.id = c.semester_id
         WHERE e.student_id = ? AND e.status <> 'dropped'
         ORDER BY s.start_date DESC, c.code",
        [$sid]
    );
    foreach ($rows as &$r) {
        $a = $r['assign_pct'] !== null ? (float) $r['assign_pct'] : null;
        $x = $r['exam_pct'] !== null ? (float) $r['exam_pct'] : null;
        if ($a !== null && $x !== null) {
            $overall = $a * 0.4 + $x * 0.6;
        } else {
            $overall = $x ?? $a;
        }
        $r['overall'] = $overall !== null ? round($overall, 1) : null;
        $g = $overall !== null ? grade_from_pct($overall) : null;
        $r['letter'] = $g['letter'] ?? null;
        $r['gp'] = $g['point'] ?? null;
        $r['completion'] = (int) $r['assign_total'] > 0 ? round($r['assign_submitted'] * 100 / $r['assign_total']) : null;
    }
    return $rows;
}

function student_summary(int $sid): array
{
    $courses = student_course_grades($sid);
    $pts = 0.0;
    $cr = 0;
    $earned = 0;
    $inProgress = 0;
    $sum = 0.0;
    $n = 0;
    $semesters = [];
    foreach ($courses as $c) {
        if ($c['enroll_status'] === 'enrolled') {
            $inProgress += (int) $c['credits'];
        }
        if ($c['overall'] === null) {
            continue;
        }
        $pts += $c['gp'] * $c['credits'];
        $cr += (int) $c['credits'];
        $sum += $c['overall'];
        $n++;
        if ($c['gp'] > 0 && !$c['is_current']) {
            $earned += (int) $c['credits'];
        }
        $k = $c['semester_name'];
        $semesters[$k] = $semesters[$k] ?? ['pts' => 0.0, 'cr' => 0, 'order' => $c['start_date']];
        $semesters[$k]['pts'] += $c['gp'] * $c['credits'];
        $semesters[$k]['cr'] += (int) $c['credits'];
    }
    uasort($semesters, function ($a, $b) {
        return strcmp($a['order'], $b['order']);
    });
    $semGpa = [];
    foreach ($semesters as $name => $v) {
        $semGpa[$name] = $v['cr'] ? round($v['pts'] / $v['cr'], 2) : 0;
    }
    $gpa = $cr ? round($pts / $cr, 2) : null;
    $avg = $n ? round($sum / $n, 1) : null;
    $att = attendance_summary($sid);
    $asg = assignment_completion($sid);
    if ($gpa === null) {
        $standing = 'No graded work yet';
    } elseif ($gpa >= 3.7) {
        $standing = 'Excellent standing';
    } elseif ($gpa >= 3.0) {
        $standing = 'Good standing';
    } elseif ($gpa >= 2.0) {
        $standing = 'Satisfactory';
    } else {
        $standing = 'Academic warning';
    }
    return [
        'courses' => $courses, 'gpa' => $gpa, 'avg_pct' => $avg, 'credits_earned' => $earned, 'credits_in_progress' => $inProgress,
        'sem_gpa' => $semGpa, 'attendance' => $att, 'assignments' => $asg, 'standing' => $standing,
    ];
}

function assignment_completion(int $sid): array
{
    $r = fetch_one(
        "SELECT COUNT(a.id) AS total, COUNT(sub.id) AS submitted, COALESCE(SUM(sub.marks IS NOT NULL),0) AS graded,
                COALESCE(SUM(a.due_date < NOW() AND sub.id IS NULL),0) AS missed
         FROM enrollments e JOIN assignments a ON a.course_id = e.course_id
         LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = e.student_id
         WHERE e.student_id = ? AND e.status = 'enrolled'",
        [$sid]
    ) ?: ['total' => 0, 'submitted' => 0, 'graded' => 0, 'missed' => 0];
    $r['pending'] = max(0, (int) $r['total'] - (int) $r['submitted'] - (int) $r['missed']);
    $r['pct'] = (int) $r['total'] > 0 ? round($r['submitted'] * 100 / $r['total']) : null;
    return $r;
}

/* ------------------------- RECOMMENDATIONS ------------------------ */
function tokens(string $s): array
{
    $parts = preg_split('/[\s,;\/|&]+/', strtolower($s), -1, PREG_SPLIT_NO_EMPTY);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p, '.-_()');
        if (strlen($p) > 2) {
            $out[$p] = true;
        }
    }
    return array_keys($out);
}

/** Smart recommendation engine: interests + enrolled subjects + department + popularity. */
function recommend_courses(int $sid, int $limit = 6): array
{
    $stu = fetch_one('SELECT * FROM students WHERE id = ?', [$sid]);
    if (!$stu) {
        return [];
    }
    $interests = tokens((string) $stu['interests']);
    $phrases = array_values(array_filter(array_map('trim', explode(',', strtolower((string) $stu['interests'])))));
    $enrolled = fetch_all(
        "SELECT c.id, c.code, c.tags, c.department_id FROM enrollments e JOIN courses c ON c.id = e.course_id
         WHERE e.student_id = ? AND e.status <> 'dropped'",
        [$sid]
    );
    $enrolledIds = array_map('intval', array_column($enrolled, 'id'));
    $enrolledTags = [];
    foreach ($enrolled as $c) {
        foreach (tokens((string) $c['tags']) as $t) {
            if (!isset($enrolledTags[$t])) {
                $enrolledTags[$t] = $c['code'];
            }
        }
    }
    $enrolledDepts = array_map('intval', array_column($enrolled, 'department_id'));

    $cands = fetch_all(
        "SELECT c.*, d.name AS department_name, d.code AS department_code, u.full_name AS teacher_name, s.name AS semester_name,
                (SELECT COUNT(*) FROM enrollments x WHERE x.course_id = c.id AND x.status = 'enrolled') AS enrolled_count
         FROM courses c JOIN departments d ON d.id = c.department_id JOIN semesters s ON s.id = c.semester_id
         LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id
         WHERE c.status = 'active' AND s.end_date >= CURDATE()"
    );
    $out = [];
    foreach ($cands as $c) {
        if (in_array((int) $c['id'], $enrolledIds, true) || (int) $c['enrolled_count'] >= (int) $c['capacity']) {
            continue;
        }
        $score = 0;
        $reasons = [];
        $ctags = tokens((string) $c['tags']);
        $text = strtolower($c['title'] . ' ' . $c['description']);
        foreach ($phrases as $ph) {
            $toks = tokens($ph);
            if (!$toks) {
                continue;
            }
            $hit = count(array_intersect($toks, $ctags));
            if ($hit === count($toks)) {
                $score += 4;
                $reasons[] = 'Matches your interest in ' . $ph;
            } elseif ($hit > 0 || strpos($text, $ph) !== false) {
                $score += 2;
                $reasons[] = 'Related to your interest in ' . $ph;
            }
        }
        $builtOn = [];
        foreach ($ctags as $t) {
            if (isset($enrolledTags[$t]) && !in_array($t, $interests, true) && !isset($builtOn[$enrolledTags[$t]]) && count($builtOn) < 2) {
                $score += 2;
                $builtOn[$enrolledTags[$t]] = true;
                $reasons[] = 'Builds on your course ' . $enrolledTags[$t] . ' (' . $t . ')';
            }
        }
        if ((int) $c['department_id'] === (int) $stu['department_id']) {
            $score += 3;
            $reasons[] = 'Offered by your department';
        } elseif (in_array((int) $c['department_id'], $enrolledDepts, true)) {
            $score += 1;
        }
        $score += min(2, (int) floor($c['enrolled_count'] / 5));
        if ($score <= 0) {
            continue;
        }
        $c['score'] = $score;
        $c['match'] = (int) min(98, 38 + $score * 6);
        $c['reasons'] = array_slice(array_values(array_unique($reasons)), 0, 3) ?: ['Popular among students'];
        $out[] = $c;
    }
    usort($out, function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });
    return array_slice($out, 0, $limit);
}

function recommend_materials(int $sid, int $limit = 5): array
{
    $stu = fetch_one('SELECT interests FROM students WHERE id = ?', [$sid]);
    $interests = tokens((string) ($stu['interests'] ?? ''));
    $weak = [];
    foreach (student_course_grades($sid) as $g) {
        if ($g['enroll_status'] === 'enrolled' && $g['overall'] !== null && $g['overall'] < 75) {
            $weak[(int) $g['id']] = $g['code'];
        }
    }
    $mats = fetch_all(
        "SELECT m.*, c.code AS course_code, c.title AS course_title, c.tags
         FROM course_materials m JOIN courses c ON c.id = m.course_id
         JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status = 'enrolled'
         ORDER BY m.created_at DESC",
        [$sid]
    );
    $out = [];
    foreach ($mats as $m) {
        $score = 0;
        $why = '';
        if (isset($weak[(int) $m['course_id']])) {
            $score += 3;
            $why = 'Strengthen your grade in ' . $m['course_code'];
        }
        $text = strtolower($m['title'] . ' ' . $m['description'] . ' ' . $m['tags']);
        foreach ($interests as $i) {
            if (strpos($text, $i) !== false) {
                $score += 2;
                $why = $why ?: 'Matches your interest in ' . $i;
                break;
            }
        }
        if (strtotime($m['created_at']) > strtotime('-14 days')) {
            $score += 1;
            $why = $why ?: 'Newly added';
        }
        if ($score > 0) {
            $m['score'] = $score;
            $m['why'] = $why;
            $out[] = $m;
        }
    }
    usort($out, function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });
    return array_slice($out, 0, $limit);
}

/* ------------------------------ RESULTS --------------------------- */
function save_result(int $examId, int $studentId, float $marks, string $remarks = '', bool $notify = true): ?array
{
    $ex = fetch_one('SELECT e.*, c.code FROM exams e JOIN courses c ON c.id = e.course_id WHERE e.id = ?', [$examId]);
    if (!$ex) {
        return null;
    }
    $total = (float) $ex['total_marks'];
    $marks = max(0.0, min($marks, $total));
    $g = grade_from_pct($total > 0 ? $marks / $total * 100 : 0);
    $prev = fetch_val('SELECT marks_obtained FROM results WHERE exam_id = ? AND student_id = ?', [$examId, $studentId]);
    $changed = ($prev === null) || abs((float) $prev - $marks) > 0.001;
    $notify = $notify && $changed;
    q(
        'INSERT INTO results (exam_id, student_id, marks_obtained, grade, grade_point, remarks) VALUES (?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), grade = VALUES(grade), grade_point = VALUES(grade_point),
                                 remarks = VALUES(remarks), updated_at = NOW()',
        [$examId, $studentId, $marks, $g['letter'], $g['point'], $remarks !== '' ? $remarks : null]
    );
    if ($notify) {
        $uid = (int) fetch_val('SELECT user_id FROM students WHERE id = ?', [$studentId]);
        if ($uid) {
            notify($uid, 'Result published: ' . $ex['title'], $ex['code'] . ' — you scored ' . rtrim(rtrim(number_format($marks, 2), '0'), '.') . '/' . rtrim(rtrim(number_format($total, 2), '0'), '.') . ' (grade ' . $g['letter'] . ').', 'student/results.php');
        }
    }
    return ['marks' => $marks, 'grade' => $g['letter'], 'point' => $g['point']];
}

/* ----------------------------- ENROLMENT -------------------------- */
/** Returns [bool ok, string message]. */
function enroll_student(int $sid, int $courseId): array
{
    $c = fetch_one(
        "SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS cnt
         FROM courses c WHERE c.id = ? AND c.status = 'active'",
        [$courseId]
    );
    if (!$c) {
        return [false, 'This course is not available for enrolment.'];
    }
    $ex = fetch_one('SELECT status FROM enrollments WHERE student_id = ? AND course_id = ?', [$sid, $courseId]);
    if ($ex && $ex['status'] === 'enrolled') {
        return [false, 'You are already enrolled in this course.'];
    }
    if ($ex && $ex['status'] === 'completed') {
        return [false, 'You have already completed this course.'];
    }
    if ((int) $c['cnt'] >= (int) $c['capacity']) {
        return [false, 'Sorry, this course is full.'];
    }
    q(
        "INSERT INTO enrollments (student_id, course_id, status) VALUES (?,?, 'enrolled')
         ON DUPLICATE KEY UPDATE status = 'enrolled', enrolled_at = NOW()",
        [$sid, $courseId]
    );
    $stu = fetch_one('SELECT s.user_id, u.full_name FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ?', [$sid]);
    if ($c['teacher_id']) {
        $tu = (int) fetch_val('SELECT user_id FROM teachers WHERE id = ?', [$c['teacher_id']]);
        if ($tu && $stu) {
            notify($tu, 'New enrolment: ' . $c['code'], $stu['full_name'] . ' enrolled in ' . $c['title'] . '.', 'teacher/students.php?course_id=' . $courseId);
        }
    }
    if ($stu) {
        notify((int) $stu['user_id'], 'Enrolment confirmed', 'You are now enrolled in ' . $c['code'] . ' — ' . $c['title'] . '.', 'student/course.php?id=' . $courseId);
    }
    log_activity('enrol', 'Enrolled in ' . $c['code'], $stu ? (int) $stu['user_id'] : null);
    return [true, 'You are now enrolled in ' . $c['code'] . ' — ' . $c['title'] . '.'];
}

/* ------------------------- TEACHER HELPERS ------------------------ */
function teacher_course_ids(int $teacherId): array
{
    return array_map('intval', array_column(fetch_all('SELECT id FROM courses WHERE teacher_id = ?', [$teacherId]), 'id'));
}

function teacher_owns_course(int $teacherId, int $courseId): bool
{
    return (bool) fetch_val('SELECT COUNT(*) FROM courses WHERE id = ? AND teacher_id = ?', [$courseId, $teacherId]);
}

function teacher_courses(int $teacherId): array
{
    return fetch_all(
        "SELECT c.*, s.name AS semester_name, d.code AS department_code,
                (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS student_count
         FROM courses c JOIN semesters s ON s.id = c.semester_id JOIN departments d ON d.id = c.department_id
         WHERE c.teacher_id = ? ORDER BY s.is_current DESC, s.start_date DESC, c.code",
        [$teacherId]
    );
}
