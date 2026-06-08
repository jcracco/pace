<?php
// PACE — Planning And Capacity Engine
// API endpoint — handles all CRUD operations
// All responses are JSON.

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$demo   = is_demo();

function respond(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
function respond_error(string $message, int $code = 400): void {
    respond(['error' => $message], $code);
}

// ---------------------------------------------------------------------------
// AUTH — USER
// ---------------------------------------------------------------------------

if ($action === 'login' && $method === 'POST') {
    $body     = json_decode(file_get_contents('php://input'), true) ?? [];
    $username = trim($body['username'] ?? '');
    $password = $body['password'] ?? '';

    if ($demo) {
        if ($username === 'demo' && $password === 'demo') {
            start_session();
            $_SESSION['user_id']  = 0;
            $_SESSION['username'] = 'demo';
            respond(['ok' => true, 'username' => 'demo', 'demo' => true]);
        }
        respond_error('Invalid credentials', 401);
    }

    if (login($username, $password)) {
        respond(['ok' => true, 'username' => $username]);
    }
    respond_error('Invalid username or password', 401);
}

if ($action === 'logout' && $method === 'POST') {
    logout();
    respond(['ok' => true]);
}

if ($action === 'session') {
    start_session();
    if (is_logged_in() || ($demo && isset($_SESSION['user_id']))) {
        respond(['logged_in' => true, 'username' => $_SESSION['username'] ?? 'demo', 'demo' => $demo]);
    }
    respond(['logged_in' => false]);
}

// ---------------------------------------------------------------------------
// AUTH — TEAM MEMBER
// ---------------------------------------------------------------------------

if ($action === 'member_login' && $method === 'POST') {
    $body      = json_decode(file_get_contents('php://input'), true) ?? [];
    $url_token = trim($body['url_token'] ?? '');
    $password  = trim($body['password'] ?? '');

    $db   = get_db();
    $stmt = $db->prepare('SELECT id, team_name, member_password FROM teams WHERE url_token = ?');
    $stmt->execute([$url_token]);
    $team = $stmt->fetch();

    if (!$team || $team['member_password'] !== $password) {
        respond_error('Invalid password', 401);
    }

    start_session();
    $_SESSION['member_team_id']   = $team['id'];
    $_SESSION['member_url_token'] = $url_token;
    respond(['ok' => true, 'team_name' => $team['team_name']]);
}

if ($action === 'member_session') {
    start_session();
    $url_token = $_GET['url_token'] ?? '';
    if (isset($_SESSION['member_url_token']) && $_SESSION['member_url_token'] === $url_token) {
        $db   = get_db();
        $stmt = $db->prepare('SELECT team_name FROM teams WHERE id = ?');
        $stmt->execute([$_SESSION['member_team_id']]);
        $team = $stmt->fetch();
        respond(['ok' => true, 'team_name' => $team['team_name'] ?? '']);
    }
    respond(['ok' => false]);
}

// ---------------------------------------------------------------------------
// TEAMS
// ---------------------------------------------------------------------------

if ($action === 'get_teams') {
    require_login();
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM teams WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([current_user_id()]);
    $teams = $stmt->fetchAll();

    foreach ($teams as &$t) {
        $sprintData = get_planned_sprint_data((int)$t['id']);
        $t['current_sprint_name'] = $sprintData['sprint_name'];
        $t['planned_avail_pct']   = $sprintData['avail_pct'];
        $t['planned_capacity']    = $sprintData['calculated_capacity'];
    }

    respond($teams);
}

if ($action === 'get_team_public') {
    $token = trim($_GET['token'] ?? '');
    if (!$token) respond_error('Invalid team token', 400);
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM teams WHERE url_token = ?');
    $stmt->execute([$token]);
    $team = $stmt->fetch();
    if (!$team) respond_error('Team not found', 404);

    $sprints = build_sprint_list($team);
    $sprints = array_values(array_filter($sprints, fn($s) => $s['state'] !== 'to_be_planned'));
    $hasCompleted = !empty(array_filter($sprints, fn($s) => $s['state'] === 'completed'));

    unset($team['member_password'], $team['user_id']);
    respond([
        'team'                 => $team,
        'sprints'              => $sprints,
        'members'              => [],
        'planned_sprint'       => null,
        'sprint_business_days' => (int)$team['sprint_duration_weeks'] * 5,
        'current_holidays'     => 0,
        'avail_pct'            => null,
        'calculated_capacity'  => null,
        'custom_roles'         => [],
        'has_completed_sprints'=> $hasCompleted,
    ]);
}

if ($action === 'get_team') {
    require_login_or_member();
    $token = trim($_GET['token'] ?? '');
    if (!$token) respond_error('Invalid team token', 400);

    // Fetch by token only — no ownership filter
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM teams WHERE url_token = ?');
    $stmt->execute([$token]);
    $team = $stmt->fetch();
    if (!$team) respond_error('Team not found', 404);

    // Verify access: must be owner, a valid member session, or demo
    start_session();
    $isOwner  = is_logged_in() && (int)$team['user_id'] === current_user_id();
    $isMember = isset($_SESSION['member_team_id']) && (int)$_SESSION['member_team_id'] === (int)$team['id'];
    if (!$demo && !$isOwner && !$isMember) respond_error('Not authorized', 403);

    $id = (int)$team['id'];
    $sprints      = build_sprint_list($team);
    $members      = get_members($id);
    $sprintBD     = (int)$team['sprint_duration_weeks'] * 5;
    $holidays     = get_planned_holidays($id);
    $completedSprints = get_completed_sprints($id);
    [$avail_pct, $calc_cap] = compute_availability($members, $sprintBD, $holidays, $completedSprints, (int)$team['velocity_window']);
    $customRoles  = get_custom_roles($id);
    $hasCompleted = count($completedSprints) > 0;

    $plannedRow = null;
    foreach ($sprints as $s) {
        if ($s['state'] === 'to_be_planned') { $plannedRow = $s; break; }
    }

    respond([
        'team'                 => $team,
        'sprints'              => $sprints,
        'members'              => $members,
        'planned_sprint'       => $plannedRow,
        'sprint_business_days' => $sprintBD,
        'current_holidays'     => $holidays,
        'avail_pct'            => $avail_pct,
        'calculated_capacity'  => $calc_cap,
        'custom_roles'         => $customRoles,
        'has_completed_sprints'=> $hasCompleted,
        'is_owner'             => $isOwner,
    ]);
}

if ($action === 'create_team' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $data = sanitize_team($body);
    if (isset($data['error'])) respond_error($data['error']);

    $password  = generate_password();
    $url_token = generate_url_token();

    $db = get_db();
    $db->prepare('
        INSERT INTO teams (user_id, team_name, url_token, member_password, link1_url, link1_text, link2_url, link2_text,
            sprint_prefix, use_year, year_format, number_format, sprint_duration_weeks,
            cadence_start_date, starting_sprint_year, starting_sprint_number, velocity_window)
        VALUES (:user_id, :team_name, :url_token, :member_password, :link1_url, :link1_text, :link2_url, :link2_text,
            :sprint_prefix, :use_year, :year_format, :number_format, :sprint_duration_weeks,
            :cadence_start_date, :starting_sprint_year, :starting_sprint_number, :velocity_window)
    ')->execute(array_merge($data, [
        'user_id'         => current_user_id(),
        'url_token'       => $url_token,
        'member_password' => $password,
    ]));

    $id = (int)$db->lastInsertId();
    create_next_sprint_row($id, $data['starting_sprint_year'], $data['starting_sprint_number']);

    respond(['ok' => true, 'id' => $id, 'url_token' => $url_token]);
}

if ($action === 'update_team' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($body['id'] ?? 0);
    get_team_for_user($id);

    $data = sanitize_team($body);
    if (isset($data['error'])) respond_error($data['error']);

    // Check if any sprint has been completed — locks naming and starting sprint
    $db   = get_db();
    $stmt = $db->prepare('SELECT COUNT(*) FROM sprints WHERE team_id = ? AND state = ?');
    $stmt->execute([$id, 'completed']);
    $hasCompleted = (int)$stmt->fetchColumn() > 0;

    // Fields always updatable
    $updateData = [
        'team_name'      => $data['team_name'],
        'link1_url'      => $data['link1_url'],
        'link1_text'     => $data['link1_text'],
        'link2_url'      => $data['link2_url'],
        'link2_text'     => $data['link2_text'],
        'velocity_window'=> $data['velocity_window'],
        'id'             => $id,
    ];

    $sql = 'UPDATE teams SET
        team_name=:team_name, link1_url=:link1_url, link1_text=:link1_text,
        link2_url=:link2_url, link2_text=:link2_text,
        velocity_window=:velocity_window';

    // Fields locked once first sprint is completed
    if (!$hasCompleted) {
        $updateData['sprint_prefix']          = $data['sprint_prefix'];
        $updateData['use_year']               = $data['use_year'];
        $updateData['year_format']            = $data['year_format'];
        $updateData['number_format']          = $data['number_format'];
        $updateData['sprint_duration_weeks']  = $data['sprint_duration_weeks'];
        $updateData['cadence_start_date']     = $data['cadence_start_date'];
        $updateData['starting_sprint_year']   = $data['starting_sprint_year'];
        $updateData['starting_sprint_number'] = $data['starting_sprint_number'];

        $sql .= ', sprint_prefix=:sprint_prefix, use_year=:use_year,
            year_format=:year_format, number_format=:number_format,
            sprint_duration_weeks=:sprint_duration_weeks,
            cadence_start_date=:cadence_start_date,
            starting_sprint_year=:starting_sprint_year,
            starting_sprint_number=:starting_sprint_number';
    }

    $sql .= ' WHERE id = :id';
    $db->prepare($sql)->execute($updateData);

    // Update the to_be_planned sprint row to match new starting sprint
    if (!$hasCompleted) {
        $db->prepare('UPDATE sprints SET sprint_year = ?, sprint_number = ? WHERE team_id = ? AND state = ?')
           ->execute([
               $data['starting_sprint_year'],
               $data['starting_sprint_number'],
               $id,
               'to_be_planned',
           ]);
    }

    respond(['ok' => true, 'locked' => $hasCompleted]);
}

if ($action === 'delete_team' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($body['id'] ?? 0);
    get_team_for_user($id);

    get_db()->prepare('DELETE FROM teams WHERE id = ?')->execute([$id]);
    respond(['ok' => true]);
}

if ($action === 'regenerate_password' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($body['id'] ?? 0);
    get_team_for_user($id);

    $password = generate_password();
    get_db()->prepare('UPDATE teams SET member_password = ? WHERE id = ?')->execute([$password, $id]);
    respond(['ok' => true, 'member_password' => $password]);
}

// ---------------------------------------------------------------------------
// SPRINTS
// ---------------------------------------------------------------------------

if ($action === 'start_sprint' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body           = json_decode(file_get_contents('php://input'), true) ?? [];
    $team_id        = (int)($body['team_id'] ?? 0);
    $sprint_id      = (int)($body['sprint_id'] ?? 0);
    $planned_points = (int)($body['planned_points'] ?? 0);
    $notes          = substr(trim($body['notes'] ?? ''), 0, 1000);

    if (!$planned_points) respond_error('Planned points required');
    $team = get_team_for_user($team_id);

    $db   = get_db();
    $stmt = $db->prepare('SELECT COUNT(*) FROM sprints WHERE team_id = ? AND state = ?');
    $stmt->execute([$team_id, 'in_progress']);
    if ((int)$stmt->fetchColumn() >= 2) respond_error('Close an in-progress sprint first');

    $sprintBD = (int)$team['sprint_duration_weeks'] * 5;
    $holidays = get_planned_holidays($team_id);
    $members  = get_members($team_id);
    [$avail_pct, $calc_cap] = compute_availability($members, $sprintBD, $holidays, get_completed_sprints($team_id), (int)$team['velocity_window']);

    $db->prepare('
        UPDATE sprints SET state = ?, planned_points = ?, locked_avail_pct = ?, locked_capacity = ?, notes = ?
        WHERE id = ? AND team_id = ?
    ')->execute(['in_progress', $planned_points, $avail_pct, $calc_cap, $notes ?: null, $sprint_id, $team_id]);

    $sprint = get_sprint($sprint_id);
    [$nextYear, $nextNum] = next_sprint_coords($team, $sprint['sprint_year'], $sprint['sprint_number']);
    create_next_sprint_row($team_id, $nextYear, $nextNum);

    get_db()->prepare('UPDATE team_members SET holidays = 0, pto = 0, focus_pct = 80, notes = NULL WHERE team_id = ?')
            ->execute([$team_id]);

    respond(['ok' => true]);
}

if ($action === 'close_sprint' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body      = json_decode(file_get_contents('php://input'), true) ?? [];
    $team_id   = (int)($body['team_id'] ?? 0);
    $sprint_id = (int)($body['sprint_id'] ?? 0);
    $velocity  = (int)($body['velocity'] ?? 0);
    $notes     = substr(trim($body['notes'] ?? ''), 0, 1000);

    get_team_for_user($team_id);

    $db   = get_db();
    $stmt = $db->prepare('SELECT id FROM sprints WHERE team_id = ? AND state = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([$team_id, 'in_progress']);
    $oldest = $stmt->fetchColumn();
    if ((int)$oldest !== $sprint_id) respond_error('Only the oldest in-progress sprint can be closed');

    $db->prepare('UPDATE sprints SET state = ?, velocity = ?, notes = ? WHERE id = ? AND team_id = ?')
       ->execute(['completed', $velocity, $notes ?: null, $sprint_id, $team_id]);

    respond(['ok' => true]);
}

if ($action === 'update_sprint_notes' && $method === 'POST') {
    require_login_or_member();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body      = json_decode(file_get_contents('php://input'), true) ?? [];
    $team_id   = (int)($body['team_id'] ?? 0);
    $sprint_id = (int)($body['sprint_id'] ?? 0);
    $notes     = substr(trim($body['notes'] ?? ''), 0, 1000);

    get_team_for_user_or_member($team_id);

    get_db()->prepare('UPDATE sprints SET notes = ? WHERE id = ? AND team_id = ?')
            ->execute([$notes ?: null, $sprint_id, $team_id]);
    respond(['ok' => true]);
}

// ---------------------------------------------------------------------------
// MEMBERS
// ---------------------------------------------------------------------------

if ($action === 'add_member' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body    = json_decode(file_get_contents('php://input'), true) ?? [];
    $team_id = (int)($body['team_id'] ?? 0);
    get_team_for_user($team_id);

    get_db()->prepare('INSERT INTO team_members (team_id, name, role, holidays, pto, focus_pct) VALUES (?, ?, ?, 0, 0, 80)')
            ->execute([$team_id, '', 'Developer']);
    respond(['ok' => true]);
}

if ($action === 'remove_member' && $method === 'POST') {
    require_login();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body      = json_decode(file_get_contents('php://input'), true) ?? [];
    $team_id   = (int)($body['team_id'] ?? 0);
    $member_id = (int)($body['member_id'] ?? 0);
    get_team_for_user($team_id);

    get_db()->prepare('DELETE FROM team_members WHERE id = ? AND team_id = ?')->execute([$member_id, $team_id]);
    respond(['ok' => true]);
}

if ($action === 'update_member_avail' && $method === 'POST') {
    require_login_or_member();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body      = json_decode(file_get_contents('php://input'), true) ?? [];
    $team_id   = (int)($body['team_id'] ?? 0);
    $member_id = (int)($body['member_id'] ?? 0);
    $field     = $body['field'] ?? '';
    $value     = $body['value'] ?? '';

    $allowed = ['name', 'role', 'holidays', 'pto', 'focus_pct', 'notes'];
    if (!in_array($field, $allowed)) respond_error('Invalid field');

    get_db()->prepare("UPDATE team_members SET {$field} = ? WHERE id = ? AND team_id = ?")
            ->execute([$value, $member_id, $team_id]);
    respond(['ok' => true]);
}

if ($action === 'set_sprint_holidays' && $method === 'POST') {
    require_login_or_member();
    if ($demo) respond_error('Demo mode — changes are not saved', 403);

    $body     = json_decode(file_get_contents('php://input'), true) ?? [];
    $team_id  = (int)($body['team_id'] ?? 0);
    $holidays = (float)($body['holidays'] ?? 0);

    get_team_for_user_or_member($team_id);

    get_db()->prepare('UPDATE sprints SET sprint_holidays = ? WHERE team_id = ? AND state = ?')
            ->execute([$holidays, $team_id, 'to_be_planned']);
    get_db()->prepare('UPDATE team_members SET holidays = ? WHERE team_id = ?')
            ->execute([$holidays, $team_id]);
    respond(['ok' => true]);
}

// ---------------------------------------------------------------------------
// HELPERS
// ---------------------------------------------------------------------------

function get_team_for_user_by_token(string $token): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM teams WHERE url_token = ? AND user_id = ?');
    $stmt->execute([$token, current_user_id()]);
    $t = $stmt->fetch();
    if (!$t) respond_error('Team not found', 404);
    return $t;
}

function get_team_for_user_or_member_by_token(string $token): array {
    start_session();
    if (isset($_SESSION['member_url_token']) && $_SESSION['member_url_token'] === $token) {
        $db   = get_db();
        $stmt = $db->prepare('SELECT * FROM teams WHERE url_token = ?');
        $stmt->execute([$token]);
        $t = $stmt->fetch();
        if (!$t) respond_error('Team not found', 404);
        return $t;
    }
    return get_team_for_user_by_token($token);
}

function get_team_for_user(int $id): array {
    if (!$id) respond_error('Invalid team ID', 400);
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM teams WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, current_user_id()]);
    $t = $stmt->fetch();
    if (!$t) respond_error('Team not found', 404);
    return $t;
}

function get_team_for_user_or_member(int $id): array {
    start_session();
    if (isset($_SESSION['member_team_id']) && (int)$_SESSION['member_team_id'] === $id) {
        $db   = get_db();
        $stmt = $db->prepare('SELECT * FROM teams WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: respond_error('Team not found', 404);
    }
    return get_team_for_user($id);
}

function get_members(int $team_id): array {
    $stmt = get_db()->prepare('SELECT * FROM team_members WHERE team_id = ? ORDER BY id ASC');
    $stmt->execute([$team_id]);
    return $stmt->fetchAll();
}

function get_completed_sprints(int $team_id): array {
    $stmt = get_db()->prepare('SELECT * FROM sprints WHERE team_id = ? AND state = ? ORDER BY id ASC');
    $stmt->execute([$team_id, 'completed']);
    return $stmt->fetchAll();
}

function get_planned_holidays(int $team_id): float {
    $stmt = get_db()->prepare('SELECT sprint_holidays FROM sprints WHERE team_id = ? AND state = ?');
    $stmt->execute([$team_id, 'to_be_planned']);
    $row = $stmt->fetch();
    return $row ? (float)$row['sprint_holidays'] : 0.0;
}

function get_sprint(int $id): array {
    $stmt = get_db()->prepare('SELECT * FROM sprints WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: [];
}

function get_custom_roles(int $team_id): array {
    $stmt = get_db()->prepare('SELECT DISTINCT role FROM team_members WHERE team_id = ? AND role NOT IN (?,?)');
    $stmt->execute([$team_id, 'Developer', 'QA']);
    return array_column($stmt->fetchAll(), 'role');
}

function compute_availability(array $members, int $sprint_bd, float $holidays, array $completed, int $window): array {
    if (empty($members)) return [null, null];

    $total_baseline = $sprint_bd * count($members);
    $member_avail   = 0;

    foreach ($members as $m) {
        $hol   = min((float)$m['holidays'], $sprint_bd);
        $pto   = min((float)$m['pto'], max(0, $sprint_bd - $hol));
        $focus = max(0, min(100, (int)($m['focus_pct'] ?? 80))) / 100;
        $member_avail += ($sprint_bd - $hol - $pto) * $focus;
    }

    $avail_pct = $total_baseline > 0 ? ($member_avail / $total_baseline) * 100 : 0;

    $window_sprints = array_slice($completed, -$window);
    if (empty($window_sprints)) return [$avail_pct, null];

    $normalized = [];
    foreach ($window_sprints as $s) {
        $pct = (float)($s['locked_avail_pct'] ?? 0);
        if ($pct > 0 && $s['velocity'] !== null) {
            $normalized[] = (float)$s['velocity'] / ($pct / 100);
        }
    }

    if (empty($normalized)) return [$avail_pct, null];

    $avg_norm = array_sum($normalized) / count($normalized);
    $calc_cap = $avg_norm * ($avail_pct / 100);

    return [$avail_pct, $calc_cap];
}

function build_sprint_list(array $team): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM sprints WHERE team_id = ? ORDER BY id ASC');
    $stmt->execute([(int)$team['id']]);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach ($rows as $row) {
        $result[] = [
            'id'                  => (int)$row['id'],
            'sprint_name'         => sprint_name($team, $row['sprint_year'], $row['sprint_number']),
            'date_range'          => sprint_date_range($team, $row['sprint_year'], $row['sprint_number']),
            'state'               => $row['state'],
            'avail_pct'           => $row['state'] === 'to_be_planned' ? null : (float)($row['locked_avail_pct'] ?? 0),
            'calculated_capacity' => $row['state'] === 'to_be_planned' ? null : (float)($row['locked_capacity'] ?? 0),
            'planned_points'      => $row['planned_points'] !== null ? (int)$row['planned_points'] : null,
            'velocity'            => $row['velocity'] !== null ? (int)$row['velocity'] : null,
            'sprint_year'         => $row['sprint_year'],
            'sprint_number'       => (int)$row['sprint_number'],
            'notes'               => $row['notes'],
        ];
    }

    // Attach live availability to the to_be_planned row
    foreach ($result as &$s) {
        if ($s['state'] === 'to_be_planned') {
            $sprintBD    = (int)$team['sprint_duration_weeks'] * 5;
            $holidays    = get_planned_holidays((int)$team['id']);
            $members     = get_members((int)$team['id']);
            $completedDB = get_completed_sprints((int)$team['id']);
            [$avail, $cap] = compute_availability($members, $sprintBD, $holidays, $completedDB, (int)$team['velocity_window']);
            $s['avail_pct']           = $avail;
            $s['calculated_capacity'] = $cap;
            break;
        }
    }

    usort($result, function($a, $b) {
        $order = ['to_be_planned' => 0, 'in_progress' => 1, 'completed' => 2];
        $oa = $order[$a['state']] ?? 3;
        $ob = $order[$b['state']] ?? 3;
        if ($oa !== $ob) return $oa - $ob;
        if ($a['state'] === 'completed') return $b['id'] - $a['id'];
        if ($a['state'] === 'in_progress') return $b['id'] - $a['id'];
        return $a['id'] - $b['id'];
    });

    return $result;
}

function get_planned_sprint_data(int $team_id): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM teams WHERE id = ?');
    $stmt->execute([$team_id]);
    $team = $stmt->fetch();
    if (!$team) return ['sprint_name' => null, 'avail_pct' => null, 'calculated_capacity' => null];

    $stmt = $db->prepare('SELECT * FROM sprints WHERE team_id = ? AND state = ?');
    $stmt->execute([$team_id, 'to_be_planned']);
    $planned = $stmt->fetch();
    if (!$planned) return ['sprint_name' => null, 'avail_pct' => null, 'calculated_capacity' => null];

    $sprintBD  = (int)$team['sprint_duration_weeks'] * 5;
    $holidays  = get_planned_holidays($team_id);
    $members   = get_members($team_id);
    $completed = get_completed_sprints($team_id);
    [$avail, $cap] = compute_availability($members, $sprintBD, $holidays, $completed, (int)$team['velocity_window']);

    return [
        'sprint_name'        => sprint_name($team, $planned['sprint_year'], $planned['sprint_number']),
        'avail_pct'          => $avail,
        'calculated_capacity'=> $cap,
    ];
}

function create_next_sprint_row(int $team_id, ?int $year, int $number): void {
    get_db()->prepare('INSERT INTO sprints (team_id, sprint_year, sprint_number, state) VALUES (?, ?, ?, ?)')
            ->execute([$team_id, $year, $number, 'to_be_planned']);
}

function next_sprint_coords(array $team, ?int $year, int $number): array {
    if (!$team['use_year'] || $year === null) return [null, $number + 1];
    $dur     = max(1, (int)$team['sprint_duration_weeks']);
    $perYear = (int)floor(52 / $dur);
    $next    = $number + 1;
    if ($next > $perYear) return [$year + 1, 1];
    return [$year, $next];
}

function sprint_name(array $team, ?int $year, int $number): string {
    $prefix = $team['sprint_prefix'] ?: 'Sprint';
    $numFmt = $team['number_format'] ?? 'xx';
    $num    = $numFmt === 'xx' ? str_pad($number, 2, '0', STR_PAD_LEFT) : (string)$number;
    if (!$team['use_year'] || $year === null) return "{$prefix} {$num}";
    $y = $team['year_format'] === 'yy' ? substr((string)$year, -2) : (string)$year;
    return "{$prefix} {$y}.{$num}";
}

function sprint_date_range(array $team, ?int $year, int $number): ?string {
    if (!$team['cadence_start_date'] || !$team['sprint_duration_weeks']) return null;
    $anchor  = new DateTime($team['cadence_start_date']);
    $dur     = (int)$team['sprint_duration_weeks'];
    $perYear = (int)floor(52 / $dur);

    if ($team['use_year'] && $year !== null) {
        $anchorYear = (int)$anchor->format('Y');
        $offset     = ($year - $anchorYear) * $perYear + ($number - 1);
    } else {
        $offset = $number - 1;
    }

    $startTs = clone $anchor;
    $startTs->modify('+' . ($offset * $dur) . ' weeks');
    $endTs = clone $startTs;
    $endTs->modify('+' . ($dur * 7 - 1) . ' days');

    return $startTs->format('M j') . ' – ' . $endTs->format('M j');
}

function generate_url_token(): string {
    do {
        $token = bin2hex(random_bytes(3));
        $stmt  = get_db()->prepare('SELECT COUNT(*) FROM teams WHERE url_token = ?');
        $stmt->execute([$token]);
    } while ((int)$stmt->fetchColumn() > 0);
    return $token;
}

function generate_password(): string {
    $adj   = PACE_PASSWORD_ADJECTIVES;
    $nouns = PACE_PASSWORD_NOUNS;
    return $adj[array_rand($adj)] . '-' . $nouns[array_rand($nouns)] . '-' . rand(PACE_PASSWORD_NUM_MIN, PACE_PASSWORD_NUM_MAX);
}

function sanitize_url(?string $url): ?string {
    if (!$url) return null;
    $url = trim($url);
    if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $url)) return null;
    return substr($url, 0, 500);
}

function sanitize_date(?string $d): ?string {
    if (!$d) return null;
    $d = trim($d);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return null;
    [$y, $m, $day] = explode('-', $d);
    return checkdate((int)$m, (int)$day, (int)$y) ? $d : null;
}

function sanitize_team(array $body): array {
    if (empty($body['team_name'])) return ['error' => 'Team name is required'];
    if (empty($body['sprint_duration_weeks'])) return ['error' => 'Sprint duration is required'];

    $useYear = !empty($body['use_year']) ? 1 : 0;
    $vw      = (int)($body['velocity_window'] ?? 5);
    return [
        'team_name'              => substr(trim($body['team_name']), 0, 100),
        'link1_url'              => sanitize_url($body['link1_url'] ?? null),
        'link1_text'             => isset($body['link1_text'])  ? substr(trim($body['link1_text']), 0, 60)  : null,
        'link2_url'              => sanitize_url($body['link2_url'] ?? null),
        'link2_text'             => isset($body['link2_text'])  ? substr(trim($body['link2_text']), 0, 60)  : null,
        'sprint_prefix'          => isset($body['sprint_prefix']) ? substr(trim($body['sprint_prefix']), 0, 100) : 'Sprint',
        'use_year'               => $useYear,
        'year_format'            => ($useYear && in_array($body['year_format'] ?? '', ['yy','yyyy'])) ? $body['year_format'] : null,
        'number_format'          => in_array($body['number_format'] ?? '', ['x','xx']) ? $body['number_format'] : 'xx',
        'sprint_duration_weeks'  => min(8, max(1, (int)$body['sprint_duration_weeks'])),
        'cadence_start_date'     => sanitize_date($body['cadence_start_date'] ?? null),
        'starting_sprint_year'   => $useYear ? (int)($body['starting_sprint_year'] ?? date('Y')) : null,
        'starting_sprint_number' => max(1, (int)($body['starting_sprint_number'] ?? 1)),
        'velocity_window'        => $vw === 0 ? 0 : min(50, max(1, $vw)),
    ];
}

respond_error('Unknown action', 404);