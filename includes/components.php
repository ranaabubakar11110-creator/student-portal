<?php
/**
 * Student Portal - shared page components
 */

function course_color(int $id): string
{
    return 'cc-' . ($id % 8);
}

function public_course_card(array $c): string
{
    $seats = max(0, (int) $c['capacity'] - (int) ($c['enrolled'] ?? 0));
    return '<div class="course-card ' . course_color((int) $c['id']) . '"><div class="course-banner"><span class="course-code">' . e($c['code']) . '</span>'
        . '<span class="badge">' . e($c['dept_code'] ?? '') . '</span></div><div class="course-body"><h4>' . e($c['title']) . '</h4>'
        . '<p class="text-muted small">' . e(excerpt((string) $c['description'], 105)) . '</p>'
        . '<div class="course-meta"><span>' . icon('user', 14) . ' ' . e($c['teacher_name'] ?? 'To be announced') . '</span><span>' . icon('award', 14) . ' ' . (int) $c['credits'] . ' credits</span>'
        . '<span>' . icon('users', 14) . ' ' . $seats . ' seats left</span></div></div>'
        . '<div class="course-foot"><span class="small text-muted">' . e($c['schedule'] ?? '') . '</span><a class="btn btn-sm" href="' . e(url('login.php?role=student')) . '">Enrol now</a></div></div>';
}

/** Pagination-free helper to build <option> lists. */
function options(array $rows, string $valueKey, string $labelKey, $selected = null, string $placeholder = ''): string
{
    $h = $placeholder !== '' ? '<option value="">' . e($placeholder) . '</option>' : '';
    foreach ($rows as $r) {
        $sel = ($selected !== null && (string) $selected === (string) $r[$valueKey]) ? ' selected' : '';
        $h .= '<option value="' . e($r[$valueKey]) . '"' . $sel . '>' . e($r[$labelKey]) . '</option>';
    }
    return $h;
}

function json_attr(array $data): string
{
    return e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT));
}

/** Announcements visible to a student (global + their own courses). */
function student_announcements(int $sid, int $limit = 0): array
{
    $sql = "SELECT a.*, c.code AS course_code, u.full_name AS author_name FROM announcements a
            LEFT JOIN courses c ON c.id = a.course_id LEFT JOIN users u ON u.id = a.author_id
            WHERE a.audience IN ('all','students')
              AND (a.course_id IS NULL OR a.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ? AND status <> 'dropped'))
            ORDER BY a.created_at DESC";
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }
    return fetch_all($sql, [$sid]);
}

function announcement_li(array $a, string $extra = ''): string
{
    $cls = $a['priority'] === 'urgent' ? 'danger' : ($a['priority'] === 'important' ? 'warning' : '');
    return '<li><div class="date-chip ' . $cls . '"><strong>' . e(fmt_date($a['created_at'], 'j')) . '</strong><span>' . e(fmt_date($a['created_at'], 'M')) . '</span></div>'
        . '<div class="grow"><span class="title">' . e($a['title']) . ' ' . priority_badge($a['priority']) . (!empty($a['course_code']) ? ' ' . badge($a['course_code'], 'info') : '') . '</span>'
        . '<span class="meta">' . e(time_ago($a['created_at'])) . (!empty($a['author_name']) ? ' · ' . e($a['author_name']) : '') . '</span>'
        . '<p class="mb-0 mt-1" style="color:#475569">' . e(excerpt((string) $a['body'], 220)) . '</p>' . $extra . '</div></li>';
}

/** Returns [label, badge type, key] describing a student's assignment state. */
function assignment_status(array $a): array
{
    if (!empty($a['sub_id'])) {
        if ($a['marks'] !== null) {
            return ['Graded', 'success', 'graded'];
        }
        return [!empty($a['is_late']) ? 'Submitted late' : 'Submitted', 'primary', 'submitted'];
    }
    return strtotime($a['due_date']) < time() ? ['Overdue', 'danger', 'overdue'] : ['Pending', 'warning', 'pending'];
}

function due_badge(string $due, bool $submitted = false): string
{
    if ($submitted) {
        return badge('Submitted', 'success');
    }
    $d = strtotime($due) - time();
    if ($d < 0) {
        return badge('Overdue', 'danger');
    }
    if ($d < 86400 * 2) {
        return badge('Due soon', 'warning');
    }
    return badge('Open', 'primary');
}
