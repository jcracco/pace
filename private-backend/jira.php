<?php
// Jira API layer for PACE — all Jira communication goes through here.

// --------------------------------------------------------------------------
// Encryption helpers
// --------------------------------------------------------------------------

function jira_encrypt_token(string $token): string {
    $iv         = random_bytes(16);
    $ciphertext = openssl_encrypt($token, 'AES-256-CBC', JIRA_ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);
    if ($ciphertext === false) {
        return '';
    }
    return base64_encode($iv . $ciphertext);
}

function jira_decrypt_token(string $encrypted): string {
    $decoded = base64_decode($encrypted, true);
    if ($decoded === false || strlen($decoded) < 17) {
        return '';
    }
    $iv         = substr($decoded, 0, 16);
    $ciphertext = substr($decoded, 16);
    $plaintext  = openssl_decrypt($ciphertext, 'AES-256-CBC', JIRA_ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);
    return $plaintext !== false ? $plaintext : '';
}

// --------------------------------------------------------------------------
// Core request
// --------------------------------------------------------------------------

function jira_request(string $path, array $team, bool $useAgileApi = true): array {
    $base = $useAgileApi
        ? "https://{$team['jira_domain']}/rest/agile/1.0/{$path}"
        : "https://{$team['jira_domain']}/rest/api/3/{$path}";

    $token = jira_decrypt_token($team['jira_api_token']);
    if ($token === '') {
        return ['error' => 'Failed to decrypt Jira API token'];
    }

    $credentials = base64_encode("{$team['jira_email']}:{$token}");

    $context = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'header'        => "Authorization: Basic {$credentials}\r\nAccept: application/json\r\n",
            'timeout'       => 15,
            'ignore_errors' => true,
        ],
    ]);

    $body = @file_get_contents($base, false, $context);
    if ($body === false) {
        return ['error' => "Jira request failed: unable to connect to {$team['jira_domain']}"];
    }

    // Check HTTP status
    $status = 0;
    if (!empty($http_response_header)) {
        foreach ($http_response_header as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) {
                $status = (int) $m[1];
                break;
            }
        }
    }
    if ($status === 401) {
        return ['error' => 'Authentication failed — check your email and API token'];
    }
    if ($status === 403) {
        return ['error' => 'Access denied — your account may not have permission to access this board'];
    }
    if ($status === 404) {
        return ['error' => 'Board not found — check your Board ID'];
    }
    if ($status !== 200) {
        return ['error' => "Jira returned an unexpected error (HTTP {$status})"];
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        return ['error' => 'Jira returned invalid JSON'];
    }
    return $decoded;
}

// --------------------------------------------------------------------------
// Story points field auto-detection
// --------------------------------------------------------------------------

function jira_detect_sp_field(array $team): string {
    $fields = jira_request('field', $team, false);
    if (isset($fields['error']) || !is_array($fields)) {
        return 'customfield_10016';
    }
    foreach ($fields as $field) {
        if (isset($field['name'], $field['id']) &&
            in_array($field['name'], ['Story Points', 'Story point estimate'], true)
        ) {
            return $field['id'];
        }
    }
    return 'customfield_10016';
}

// --------------------------------------------------------------------------
// Pagination: Jira caps the page size, so read every page of a list endpoint.
// Returns the merged items, or ['error' => ...] if any page fails (never a partial list).
// --------------------------------------------------------------------------

function jira_get_all(string $path, string $itemsKey, array $team, int $pageSize = 50): array {
    $items = [];
    $sep   = str_contains($path, '?') ? '&' : '?';
    for ($page = 0; $page < 200; $page++) {
        $result = jira_request("{$path}{$sep}startAt=" . count($items) . "&maxResults={$pageSize}", $team);
        if (isset($result['error'])) {
            return $result;
        }
        $batch = $result[$itemsKey] ?? [];
        $items = array_merge($items, $batch);

        if (!$batch || ($result['isLast'] ?? false)) return $items;
        if (isset($result['total']) && count($items) >= (int) $result['total']) return $items;
    }
    return ['error' => 'Jira returned too many results'];
}

// --------------------------------------------------------------------------
// Sprint fetcher
// --------------------------------------------------------------------------

function jira_get_sprints(array $team): array {
    return jira_get_all("board/{$team['jira_board_id']}/sprint?state=active,closed,future", 'values', $team);
}

// --------------------------------------------------------------------------
// Sprint points calculator
// --------------------------------------------------------------------------

function jira_get_sprint_points(array $team, string $sprintId): array {
    $spField = $team['jira_sp_field'] ?? 'customfield_10016';
    $issues  = jira_get_all("sprint/{$sprintId}/issue?fields=summary,status,{$spField}", 'issues', $team, 100);
    if (isset($issues['error'])) {
        return $issues;
    }

    $planned  = 0.0;
    $velocity = 0.0;

    foreach ($issues as $issue) {
        $fields = $issue['fields'] ?? [];
        $pts    = (float) ($fields[$spField] ?? 0);
        $planned += $pts;
        if (($fields['status']['statusCategory']['key'] ?? '') === 'done') {
            $velocity += $pts;
        }
    }

    return ['planned' => $planned, 'velocity' => $velocity];
}

// --------------------------------------------------------------------------
// Connection test
// --------------------------------------------------------------------------

function jira_get_board_name(array $team): string {
    $result = jira_request("board/{$team['jira_board_id']}", $team);
    return $result['name'] ?? '';
}

function jira_test_connection(string $domain, string $email, string $token, string $boardId): array {
    $team = [
        'jira_domain'    => $domain,
        'jira_email'     => $email,
        'jira_api_token' => jira_encrypt_token($token),
        'jira_board_id'  => $boardId,
        'jira_sp_field'  => 'customfield_10016',
    ];

    $sprints = jira_get_sprints($team);
    if (isset($sprints['error'])) {
        return ['ok' => false, 'error' => $sprints['error']];
    }

    $spField = jira_detect_sp_field($team);

    return [
        'ok'           => true,
        'sprint_count' => count($sprints),
        'sp_field'     => $spField,
        'board_name'   => jira_get_board_name($team),
    ];
}
