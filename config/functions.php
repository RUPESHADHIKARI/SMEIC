<?php
// Global helper functions: escaping, sessions, CSRF, auth, redirects.

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $isSecure = APP_ENV === 'production'
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isSecure,
    ]);
    session_start();
}

/** Send security headers */
function send_security_headers(): void
{
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    if (APP_ENV === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.tailwindcss.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob: https:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

function validate_runtime_configuration(): void
{
    if (!in_array(APP_ENV, ['development', 'production'], true)) {
        error_log('Invalid SMEIC_ENV value.');
        http_response_code(500);
        echo 'Application configuration error.';
        exit;
    }
    if (APP_ENV !== 'production') return;

    $required = [
        'SMEIC_BASE_URL',
        'SMEIC_DB_HOST',
        'SMEIC_DB_NAME',
        'SMEIC_DB_USER',
        'SMEIC_DB_PASS',
        'SMEIC_SMTP_HOST',
        'SMEIC_SMTP_USER',
        'SMEIC_SMTP_PASS',
        'SMEIC_SMTP_FROM',
    ];
    foreach ($required as $name) {
        $value = getenv($name);
        if ($value === false || trim($value) === '') {
            error_log('Missing required production environment variable: ' . $name);
            http_response_code(500);
            echo 'Application configuration error.';
            exit;
        }
    }

    $baseUrl = parse_url(BASE_URL);
    $smtpPort = getenv('SMEIC_SMTP_PORT') ?: '587';
    $smtpSecure = strtolower((string)(getenv('SMEIC_SMTP_SECURE') ?: 'tls'));
    if (!$baseUrl || strtolower((string)($baseUrl['scheme'] ?? '')) !== 'https'
        || empty($baseUrl['host'])
        || strtolower((string)getenv('SMEIC_DB_USER')) === 'root'
        || !filter_var((string)getenv('SMEIC_SMTP_FROM'), FILTER_VALIDATE_EMAIL)
        || !ctype_digit((string)$smtpPort)
        || (int)$smtpPort < 1
        || (int)$smtpPort > 65535
        || !in_array($smtpSecure, ['tls', 'ssl'], true)) {
        error_log('Invalid production URL, database user, or mail sender configuration.');
        http_response_code(500);
        echo 'Application configuration error.';
        exit;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    $trustedProxyHttps = getenv('SMEIC_TRUSTED_HTTPS_PROXY') === '1'
        && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    if (PHP_SAPI !== 'cli' && !$https && !$trustedProxyHttps) {
        $authority = $baseUrl['host'] . (isset($baseUrl['port']) ? ':' . $baseUrl['port'] : '');
        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        if ($requestUri === '' || $requestUri[0] !== '/') $requestUri = '/';
        header('Location: https://' . $authority . $requestUri, true, 308);
        exit;
    }
}

/** Escape output */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Redirect helper */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Generate URL relative to BASE_URL */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** CSRF token (per session) */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Emit hidden input for CSRF */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Validate CSRF token */
function csrf_check(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/** Flash messages */
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): array
{
    $msgs = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $msgs;
}

/** Get current logged-in user info */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    return [
        'user_id'  => $_SESSION['user_id'],
        'role'     => $_SESSION['role'] ?? null,
        'name'     => $_SESSION['name'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'force_change' => $_SESSION['force_change'] ?? 0,
    ];
}

/** Require login (any role) */
function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        flash_set('error', 'Please log in to continue.');
        redirect(url('index.php?action=login'));
    }
}

/** Require specific role */
function require_role(array $roles): void
{
    require_login();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        flash_set('error', 'Unauthorized access.');
        redirect(url('index.php?action=login'));
    }
}

/** Sanitize a string */
function clean_str($v): string
{
    return trim(filter_var((string)$v, FILTER_SANITIZE_SPECIAL_CHARS));
}

/** Generate next student/parent ID like S10003 or P10005 */
function generate_id(string $prefix, string $table, string $column): string
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT $column FROM $table WHERE $column LIKE ? ORDER BY $column DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $num = 10000;
    if ($last && preg_match('/(\d+)$/', $last, $m)) {
        $num = (int)$m[1];
    }
    return $prefix . str_pad((string)($num + 1), 5, '0', STR_PAD_LEFT);
}

/** Generate random password */
function random_password(int $len = 10): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#';
    $max = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

/** Format currency */
function money($amount): string
{
    return CURRENCY . number_format((float)$amount, 2);
}

/** Pretty date/time */
function dt_fmt(?string $val, string $fmt = 'd M Y, h:i A'): string
{
    if (!$val) return '-';
    $ts = strtotime($val);
    return $ts ? date($fmt, $ts) : '-';
}

/** Log a message */
function app_log(string $msg): void
{
    if (!is_dir(LOG_PATH) && !mkdir(LOG_PATH, 0750, true) && !is_dir(LOG_PATH)) {
        error_log('Unable to create application log directory.');
        return;
    }
    error_log('[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL, 3, LOG_PATH . 'app.log');
}

/** Audit log entry */
function audit(int $adminId, string $action, string $details = ''): void
{
    try {
        $stmt = db()->prepare("INSERT INTO audit_logs (admin_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$adminId, $action, $details]);
    } catch (Throwable $e) {
        app_log('Audit log failed: ' . $e->getMessage());
    }
}

/** Render a view file with given variables */
function view(string $path, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $full = dirname(__DIR__) . '/views/' . ltrim($path, '/') . '.php';
    if (!is_file($full)) {
        http_response_code(404);
        echo '<h2>View not found: ' . e($path) . '</h2>';
        return;
    }
    require $full;
}

/** Render a view inside a layout (with header/footer) */
function render_with_layout(string $viewPath, array $data = [], string $layout = 'main'): void
{
    $data['__view__'] = $viewPath;
    $data['__layout__'] = $layout;
    extract($data, EXTR_SKIP);

    // Header
    $layoutHeader = dirname(__DIR__) . '/views/layouts/header.php';
    if (is_file($layoutHeader)) require $layoutHeader;

    // Sidebar
    $layoutSidebar = dirname(__DIR__) . '/views/layouts/sidebar.php';
    if (is_file($layoutSidebar)) require $layoutSidebar;

    // Main view
    $viewFile = dirname(__DIR__) . '/views/' . ltrim($viewPath, '/') . '.php';
    if (is_file($viewFile)) {
        require $viewFile;
    } else {
        echo '<div class="p-6"><h2>View not found</h2></div>';
    }

    // Footer
    $layoutFooter = dirname(__DIR__) . '/views/layouts/footer.php';
    if (is_file($layoutFooter)) require $layoutFooter;
}

/** JSON response helper */
function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Read JSON body */
function json_input(): array
{
    $body = file_get_contents('php://input');
    if (!$body) return [];
    $data = json_decode($body, true);
    return is_array($data) ? $data : [];
}

/** Wallet helpers (atomic) */
function get_student_balance(int $studentId): float
{
    $stmt = db()->prepare("SELECT balance FROM wallets WHERE student_id = ?");
    $stmt->execute([$studentId]);
    return (float)($stmt->fetchColumn() ?: 0);
}

function get_parent_balance(int $parentId): float
{
    $stmt = db()->prepare("SELECT wallet_balance FROM parents WHERE id = ?");
    $stmt->execute([$parentId]);
    return (float)($stmt->fetchColumn() ?: 0);
}

/** Push a notification to a user (student or parent or canteen) */
function notify(int $userId, string $userType, string $title, string $message): void
{
    try {
        $stmt = db()->prepare("INSERT INTO notifications (user_id, user_type, title, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$userId, $userType, $title, $message]);
    } catch (Throwable $e) {
        app_log('notify() failed: ' . $e->getMessage());
    }
}

/** Pickup reminder trigger (called by polling endpoints) */
function send_pickup_reminder(int $orderId): bool
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT o.*, s.id AS s_id, s.name AS s_name FROM orders o JOIN students s ON s.id = o.student_id WHERE o.id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) return false;
    if ($order['status'] !== 'ready') return false;
    if ((int)$order['pickup_reminder_count'] >= PICKUP_REMINDER_MAX) return false;

    // Increment counter
    $upd = $pdo->prepare("UPDATE orders SET pickup_reminder_count = pickup_reminder_count + 1 WHERE id = ?");
    $upd->execute([$orderId]);

    $count = (int)$order['pickup_reminder_count'] + 1;
    notify(
        (int)$order['s_id'],
        'student',
        'Pickup Reminder #' . $count,
        'Your order ' . $order['order_number'] . ' is ready. Please pick it up from the canteen.'
    );
    return true;
}

/** Dispatch pickup reminders for all eligible ready orders */
function dispatch_pickup_reminders(): int
{
    $pdo = db();
    $sql = "SELECT id FROM orders
            WHERE status = 'ready'
              AND ready_at IS NOT NULL
              AND TIMESTAMPDIFF(SECOND, ready_at, NOW()) >= ?
              AND pickup_reminder_count < ?
            ORDER BY ready_at ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([PICKUP_REMINDER_AFTER, PICKUP_REMINDER_MAX]);
    $count = 0;
    while ($row = $stmt->fetch()) {
        if (send_pickup_reminder((int)$row['id'])) $count++;
    }
    return $count;
}

/** Get active daily special */
function get_active_special(): ?array
{
    $stmt = db()->prepare("SELECT ds.*, mi.name, mi.description, mi.price, mi.image, mi.category
                            FROM daily_specials ds
                            JOIN menu_items mi ON mi.id = ds.menu_item_id
                            WHERE ds.is_active = 1 AND ds.expires_at > NOW()
                            ORDER BY ds.special_date DESC LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Menu image URL helper */
function menu_image(?string $filename): string
{
    if (!$filename) return url('assets/img/placeholder.png');
    $path = MENU_UPLOAD_PATH . $filename;
    if (is_file($path)) return MENU_UPLOAD_URL . rawurlencode($filename);
    return url('assets/img/placeholder.png');
}

/** Generate a cryptographically secure 6-digit pickup token */
function generate_pickup_token(): string
{
    $min = (int)str_repeat('1', TOKEN_LENGTH);
    $max = (int)str_repeat('9', TOKEN_LENGTH);
    return (string)random_int($min, $max);
}

/** Check if a pickup token is expired */
function is_token_expired(?string $tokenGeneratedAt): bool
{
    if (!$tokenGeneratedAt) return false;
    $generated = strtotime($tokenGeneratedAt);
    return ($generated + (TOKEN_EXPIRY_HOURS * 3600)) < time();
}

/** Atomically consume one rate-limit attempt. Storage errors fail the request closed. */
function consume_rate_limit(string $key, int $maxAttempts, int $windowSeconds): bool
{
    if ($maxAttempts < 1 || $windowSeconds < 1) {
        throw new InvalidArgumentException('Rate-limit thresholds must be positive.');
    }

    $pdo = db();
    $window = $windowSeconds;
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO login_attempts (login_key, attempts, first_attempt, last_attempt)
                       VALUES (?, 0, NOW(), NOW())
                       ON DUPLICATE KEY UPDATE login_key=VALUES(login_key)")
            ->execute([$key]);
        $stmt = $pdo->prepare("SELECT attempts,
                                      first_attempt <= DATE_SUB(NOW(), INTERVAL {$window} SECOND) AS expired
                               FROM login_attempts WHERE login_key=? FOR UPDATE");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Unable to read the rate-limit record.');
        }

        $attempts = (int)$row['attempts'];
        if ((int)$row['expired'] === 1) {
            $attempts = 0;
            $pdo->prepare("UPDATE login_attempts SET attempts=0, first_attempt=NOW(), last_attempt=NOW()
                           WHERE login_key=?")->execute([$key]);
        }
        if ($attempts >= $maxAttempts) {
            $pdo->commit();
            return false;
        }

        $pdo->prepare("UPDATE login_attempts SET attempts=attempts+1, last_attempt=NOW()
                       WHERE login_key=?")->execute([$key]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Reset token verification rate limit after successful verification */
function reset_token_rate_limit(): void
{
    $key = 'token_verify|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    db()->prepare("DELETE FROM login_attempts WHERE login_key=?")->execute([$key]);
}

/** Log token verification attempt */
function log_token_verification(int $orderId, string $token, bool $success, ?int $staffId = null, string $ip = ''): void
{
    try {
        $pdo = db();
        $pdo->prepare("INSERT INTO token_verification_log (order_id, token, success, staff_id, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())")
            ->execute([$orderId, $token, $success ? 1 : 0, $staffId, $ip ?: ($_SERVER['REMOTE_ADDR'] ?? '')]);
    } catch (Throwable $e) {
        app_log('token verification log failed: ' . $e->getMessage());
    }
}
