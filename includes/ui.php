<?php
/**
 * Student Portal - UI helpers (icons, components, page layouts)
 */

function icon(string $name, int $size = 20): string
{
    static $p = [
        'home'      => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'book'      => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'file'      => '<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/>',
        'filetext'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'award'     => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'chart'     => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'megaphone' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'upload'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'check'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'grid'      => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'layers'    => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'trending'  => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'star'      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'activity'  => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'      => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4z"/>',
        'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'cap'       => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'mail'      => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'x'         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'pin'       => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'phone'     => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'printer'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'alert'     => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'target'    => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'chevron'   => '<polyline points="6 9 12 15 18 9"/>',
        'external'  => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'globe'     => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
    ];
    $d = $p[$name] ?? $p['file'];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function logo_mark(int $size = 38): string
{
    return '<span class="logo-mark" style="width:' . $size . 'px;height:' . $size . 'px">' . icon('cap', (int) round($size * 0.58)) . '</span>';
}

function badge(string $text, string $type = 'muted'): string
{
    return '<span class="badge badge-' . e($type) . '">' . e($text) . '</span>';
}

function avatar(array $u, string $cls = ''): string
{
    if (!empty($u['avatar'])) {
        return '<img class="avatar ' . $cls . '" src="' . e(download_url('avatar', (int) ($u['user_id'] ?? $u['id']))) . '" alt="' . e($u['full_name']) . '">';
    }
    return '<span class="avatar avatar-initials ' . $cls . '">' . e(initials((string) $u['full_name'])) . '</span>';
}

function progress_bar($pct, ?string $type = null): string
{
    $p = $pct === null ? 0 : max(0, min(100, (float) $pct));
    $type = $type ?: pct_class($pct === null ? null : (float) $pct);
    return '<div class="progress"><span class="bar bar-' . e($type) . '" style="width:' . round($p, 1) . '%"></span></div>';
}

function stat_card(string $label, $value, string $icon, string $color = 'primary', string $sub = ''): string
{
    return '<div class="stat-card"><div class="stat-icon bg-' . e($color) . '">' . icon($icon, 22) . '</div><div class="stat-body"><div class="stat-label">'
        . e($label) . '</div><div class="stat-value">' . e($value) . '</div>' . ($sub !== '' ? '<div class="stat-sub">' . $sub . '</div>' : '') . '</div></div>';
}

function empty_state(string $title, string $text = '', string $icon = 'file'): string
{
    return '<div class="empty"><div class="empty-icon">' . icon($icon, 30) . '</div><h4>' . e($title) . '</h4>' . ($text !== '' ? '<p>' . e($text) . '</p>' : '') . '</div>';
}

function page_header(string $title, string $subtitle = '', string $actions = ''): void
{
    echo '<div class="page-head"><div><h1>' . e($title) . '</h1>' . ($subtitle !== '' ? '<p>' . e($subtitle) . '</p>' : '') . '</div>'
        . ($actions !== '' ? '<div class="page-actions">' . $actions . '</div>' : '') . '</div>';
}

function chart_div(string $type, array $labels, array $values, array $opts = []): string
{
    $attrs = ' data-chart="' . e($type) . '" data-labels="' . e(json_encode(array_values($labels))) . '"';
    if (isset($opts['series'])) {
        $attrs .= ' data-series="' . e(json_encode($opts['series'])) . '"';
    } else {
        $attrs .= ' data-values="' . e(json_encode(array_map('floatval', array_values($values)))) . '"';
    }
    foreach (['colors' => null, 'max' => null, 'suffix' => null, 'center' => null, 'centerLabel' => null, 'color' => null] as $k => $_) {
        if (isset($opts[$k])) {
            $v = is_array($opts[$k]) ? json_encode($opts[$k]) : (string) $opts[$k];
            $attrs .= ' data-' . strtolower($k) . '="' . e($v) . '"';
        }
    }
    return '<div class="chart" style="min-height:' . (int) ($opts['height'] ?? 240) . 'px"' . $attrs . '></div>';
}

function modal_start(string $id, string $title, string $size = ''): void
{
    echo '<div class="modal" id="' . e($id) . '" aria-hidden="true"><div class="modal-card ' . e($size) . '"><div class="modal-head"><h3 data-modal-title>'
        . e($title) . '</h3><button type="button" class="icon-btn" data-close-modal aria-label="Close">' . icon('x', 18) . '</button></div><div class="modal-body">';
}

function modal_end(): void
{
    echo '</div></div></div>';
}

function file_badge(?string $ext): string
{
    $ext = strtolower((string) $ext);
    $map = ['pdf' => 'danger', 'doc' => 'primary', 'docx' => 'primary', 'ppt' => 'warning', 'pptx' => 'warning', 'xls' => 'success', 'xlsx' => 'success', 'zip' => 'muted', 'rar' => 'muted'];
    return '<span class="file-badge file-' . e($map[$ext] ?? 'muted') . '">' . e(strtoupper($ext ?: 'FILE')) . '</span>';
}

function priority_badge(string $p): string
{
    $m = ['normal' => ['Notice', 'primary'], 'important' => ['Important', 'warning'], 'urgent' => ['Urgent', 'danger']];
    $x = $m[$p] ?? $m['normal'];
    return badge($x[0], $x[1]);
}

/* --------------------------- ROLE MENUS --------------------------- */
function menu_for(string $role): array
{
    $menus = [
        'student' => [
            'Overview'  => [['dashboard', 'Dashboard', 'home'], ['performance', 'Performance Tracker', 'trending'], ['recommendations', 'Recommended Courses', 'star']],
            'Learning'  => [['courses', 'My Courses', 'book'], ['materials', 'Study Materials', 'download'], ['assignments', 'Assignments', 'clipboard']],
            'Academics' => [['attendance', 'Attendance', 'check'], ['exams', 'Exam Schedule', 'calendar'], ['results', 'Results & Grades', 'award']],
            'Updates'   => [['announcements', 'Announcements', 'megaphone'], ['notifications', 'Notifications', 'bell'], ['profile', 'My Profile', 'user']],
        ],
        'teacher' => [
            'Overview'   => [['dashboard', 'Dashboard', 'home']],
            'Teaching'   => [['courses', 'My Courses', 'book'], ['students', 'My Students', 'users'], ['materials', 'Course Materials', 'upload'], ['assignments', 'Assignments', 'clipboard'], ['submissions', 'Review & Grade', 'check']],
            'Assessment' => [['attendance', 'Attendance', 'calendar'], ['exams', 'Examinations', 'filetext'], ['results', 'Upload Results', 'award']],
            'Updates'    => [['announcements', 'Announcements', 'megaphone'], ['notifications', 'Notifications', 'bell'], ['profile', 'My Profile', 'user']],
        ],
        'admin' => [
            'Overview'   => [['dashboard', 'Dashboard', 'home'], ['reports', 'Reports & Statistics', 'chart']],
            'People'     => [['students', 'Students', 'cap'], ['teachers', 'Teachers & Faculty', 'users'], ['users', 'User Accounts', 'shield']],
            'Academics'  => [['departments', 'Departments', 'briefcase'], ['courses', 'Courses & Subjects', 'book'], ['semesters', 'Semesters', 'layers'], ['enrollments', 'Enrolments', 'grid']],
            'Activities' => [['assignments', 'Assignments', 'clipboard'], ['attendance', 'Attendance', 'check'], ['exams', 'Examinations', 'calendar'], ['results', 'Exam Results', 'award']],
            'System'     => [['announcements', 'Announcements', 'megaphone'], ['activity', 'System Activity', 'activity'], ['notifications', 'Notifications', 'bell'], ['profile', 'My Profile', 'user']],
        ],
    ];
    return $menus[$role] ?? [];
}

function role_label(string $role): string
{
    return ['student' => 'Student', 'teacher' => 'Faculty', 'admin' => 'Administrator'][$role] ?? ucfirst($role);
}

/* ---------------------------- HTML HEAD --------------------------- */
function html_head(string $title, string $bodyClass = ''): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' | ' . e(APP_NAME) . '</title>'
        . '<meta name="description" content="' . e(APP_NAME) . ' - ' . e(INSTITUTION_NAME) . ' learning management system.">'
        . '<link rel="icon" type="image/svg+xml" href="' . e(asset('img/logo.svg')) . '">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">'
        . '<link rel="stylesheet" href="' . e(asset('css/style.css')) . '?v=1"></head><body class="' . e($bodyClass) . '">';
}

function render_flashes(): void
{
    $f = flashes();
    if (!$f) {
        return;
    }
    echo '<div class="flash-wrap">';
    foreach ($f as $m) {
        $t = in_array($m['type'], ['success', 'danger', 'warning', 'info'], true) ? $m['type'] : 'info';
        echo '<div class="alert alert-' . $t . '" role="alert"><span>' . e($m['msg']) . '</span><button type="button" class="alert-x" data-dismiss aria-label="Dismiss">&times;</button></div>';
    }
    echo '</div>';
}

/* ------------------------- DASHBOARD LAYOUT ----------------------- */
function layout_start(string $title, string $active = ''): void
{
    $u = current_user();
    if (!$u) {
        redirect('login.php');
    }
    $role = $u['role'];
    $unread = unread_notifications((int) $u['id']);
    html_head($title, 'app theme-' . $role);
    echo '<div class="app-shell"><aside class="sidebar" id="sidebar"><div class="sidebar-brand"><a href="' . e(url(dashboard_url($role))) . '">'
        . logo_mark(40) . '<span><strong>Student Portal</strong><small>' . e(role_label($role)) . ' Workspace</small></span></a></div>';
    echo '<div class="sidebar-user">' . avatar($u, 'avatar-md') . '<div><strong>' . e($u['full_name']) . '</strong><small>' . e($u['email']) . '</small></div></div><nav class="sidebar-nav">';
    foreach (menu_for($role) as $heading => $items) {
        echo '<div class="nav-heading">' . e($heading) . '</div>';
        foreach ($items as $it) {
            $isActive = $active === $it[0] ? ' active' : '';
            $badge = ($it[0] === 'notifications' && $unread > 0) ? '<span class="nav-badge">' . $unread . '</span>' : '';
            echo '<a class="nav-link' . $isActive . '" href="' . e(url($role . '/' . $it[0] . '.php')) . '">' . icon($it[2], 19) . '<span>' . e($it[1]) . '</span>' . $badge . '</a>';
        }
    }
    echo '</nav><div class="sidebar-foot"><a class="nav-link" href="' . e(url('index.php')) . '">' . icon('globe', 19) . '<span>Public website</span></a>'
        . '<a class="nav-link" href="' . e(url('logout.php')) . '">' . icon('logout', 19) . '<span>Sign out</span></a></div></aside>';
    echo '<div class="sidebar-backdrop" data-sidebar-close></div><div class="main"><header class="topbar"><button class="icon-btn menu-btn" type="button" data-sidebar-toggle aria-label="Toggle menu">'
        . icon('menu', 22) . '</button><div class="topbar-title"><span class="crumb">' . e(role_label($role)) . ' / ' . e($title) . '</span></div><div class="topbar-right">'
        . '<a class="icon-btn bell" href="' . e(url($role . '/notifications.php')) . '" title="Notifications" aria-label="Notifications">' . icon('bell', 20)
        . ($unread > 0 ? '<span class="bell-dot">' . ($unread > 9 ? '9+' : $unread) . '</span>' : '') . '</a>'
        . '<div class="dropdown"><button class="user-chip" type="button" data-dropdown>' . avatar($u, 'avatar-sm') . '<span class="user-chip-name">' . e(explode(' ', $u['full_name'])[0]) . '</span>' . icon('chevron', 16) . '</button>'
        . '<div class="dropdown-menu"><div class="dropdown-head"><strong>' . e($u['full_name']) . '</strong><small>' . e(role_label($role)) . '</small></div>'
        . '<a href="' . e(url($role . '/profile.php')) . '">' . icon('user', 16) . ' My profile</a>'
        . '<a href="' . e(url($role . '/notifications.php')) . '">' . icon('bell', 16) . ' Notifications</a>'
        . '<a href="' . e(url('logout.php')) . '" class="text-danger">' . icon('logout', 16) . ' Sign out</a></div></div></div></header><main class="content">';
    render_flashes();
}

function layout_end(): void
{
    echo '</main><footer class="app-footer"><span>&copy; ' . date('Y') . ' ' . e(INSTITUTION_NAME) . ' · ' . e(APP_NAME) . ' LMS</span><span>Need help? <a href="mailto:' . e(SUPPORT_EMAIL) . '">' . e(SUPPORT_EMAIL) . '</a></span></footer></div></div>'
        . '<script src="' . e(asset('js/charts.js')) . '?v=1"></script><script src="' . e(asset('js/app.js')) . '?v=1"></script></body></html>';
}

/* --------------------------- PUBLIC LAYOUT ------------------------ */
function public_header(string $title, string $active = ''): void
{
    $u = current_user();
    html_head($title, 'public');
    $nav = [
        'home' => ['Home', 'index.php'], 'programs' => ['Programs', 'index.php#programs'], 'courses' => ['Courses', 'courses.php'],
        'services' => ['Services', 'index.php#services'], 'updates' => ['Updates', 'index.php#updates'], 'contact' => ['Contact', 'index.php#contact'],
    ];
    echo '<header class="pub-nav"><div class="container pub-nav-inner"><a class="pub-brand" href="' . e(url('index.php')) . '">' . logo_mark(42)
        . '<span><strong>Student Portal</strong><small>' . e(INSTITUTION_NAME) . '</small></span></a><nav class="pub-links" id="pubLinks">';
    foreach ($nav as $k => $n) {
        echo '<a href="' . e(url($n[1])) . '" class="' . ($active === $k ? 'active' : '') . '">' . e($n[0]) . '</a>';
    }
    echo '</nav><div class="pub-cta">';
    if ($u) {
        echo '<a class="btn btn-primary" href="' . e(url(dashboard_url($u['role']))) . '">' . icon('grid', 16) . ' My Dashboard</a>';
    } else {
        echo '<a class="btn btn-ghost" href="' . e(url('login.php')) . '">Sign in</a><a class="btn btn-primary" href="' . e(url('register.php')) . '">Register</a>';
    }
    echo '</div><button class="icon-btn pub-toggle" type="button" data-pub-toggle aria-label="Menu">' . icon('menu', 24) . '</button></div></header>';
    render_flashes();
}

function public_footer(): void
{
    echo '<footer class="pub-footer" id="contact"><div class="container footer-grid"><div class="footer-about"><div class="pub-brand light">' . logo_mark(42)
        . '<span><strong>Student Portal</strong><small>' . e(INSTITUTION_NAME) . '</small></span></div>'
        . '<p>A complete online learning environment where students, faculty and administrators manage courses, assignments, attendance and results in one place.</p></div>'
        . '<div><h5>Quick links</h5><a href="' . e(url('index.php')) . '">Home</a><a href="' . e(url('courses.php')) . '">Course catalogue</a><a href="' . e(url('login.php')) . '">Sign in</a><a href="' . e(url('register.php')) . '">Create account</a><a href="' . e(url('forgot_password.php')) . '">Forgot password</a></div>'
        . '<div><h5>Portals</h5><a href="' . e(url('login.php?role=student')) . '">Student portal</a><a href="' . e(url('login.php?role=teacher')) . '">Faculty portal</a><a href="' . e(url('login.php?role=admin')) . '">Administration</a></div>'
        . '<div><h5>Contact</h5><p>' . icon('pin', 15) . ' 100 University Avenue, Northbridge</p><p>' . icon('phone', 15) . ' +1 (555) 010-2030</p><p>' . icon('mail', 15) . ' ' . e(SUPPORT_EMAIL) . '</p></div></div>'
        . '<div class="footer-bottom"><div class="container"><span>&copy; ' . date('Y') . ' ' . e(INSTITUTION_NAME) . '. All rights reserved.</span><span>Student Portal Learning Management System</span></div></div></footer>'
        . '<script src="' . e(asset('js/app.js')) . '?v=1"></script></body></html>';
}

/** Minimal centred layout for login / register / reset pages. */
function auth_start(string $title, string $heading, string $sub = ''): void
{
    html_head($title, 'auth-page');
    echo '<div class="auth-wrap"><div class="auth-side"><div class="auth-side-inner"><a class="pub-brand light" href="' . e(url('index.php')) . '">' . logo_mark(46)
        . '<span><strong>Student Portal</strong><small>' . e(INSTITUTION_NAME) . '</small></span></a>'
        . '<h2>Learn. Teach. Manage.<br>All in one place.</h2><p>Access your courses, assignments, attendance and results from any device.</p>'
        . '<ul class="auth-points"><li>' . icon('check', 18) . ' Secure role-based access</li><li>' . icon('check', 18) . ' Real-time grades &amp; attendance</li><li>' . icon('check', 18) . ' Assignments with online submission</li></ul></div></div>'
        . '<div class="auth-main"><div class="auth-card"><a class="back-link" href="' . e(url('index.php')) . '">&larr; Back to home</a><h1>' . e($heading) . '</h1>'
        . ($sub !== '' ? '<p class="auth-sub">' . e($sub) . '</p>' : '');
    render_flashes();
}

function auth_end(): void
{
    echo '</div></div></div><script src="' . e(asset('js/app.js')) . '?v=1"></script></body></html>';
}
