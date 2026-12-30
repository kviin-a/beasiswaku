<?php

function db(): PDO
{
    static $connection;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = require __DIR__ . '/config.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database']
    );

    $connection = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $parameters = []): string
{
    return $_SERVER['SCRIPT_NAME'] . '?' . http_build_query(['page' => $page] + $parameters);
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sentToken = $_POST['csrf_token'] ?? '';

    if (!is_string($sentToken) || !hash_equals(csrf_token(), $sentToken)) {
        http_response_code(419);
        exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function current_user(): ?array
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    if (empty($_SESSION['user_id'])) {
        $user = null;
        return null;
    }

    $statement = db()->prepare(
        'SELECT p.id_pengguna, p.username, p.email, p.role,
                m.id_mahasiswa, m.nama
         FROM pengguna p
         LEFT JOIN mahasiswa m ON m.id_pengguna = p.id_pengguna
         WHERE p.id_pengguna = ?'
    );
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch() ?: null;

    if ($user === null) {
        unset($_SESSION['user_id']);
    }

    return $user;
}

function require_role(string $role): array
{
    $user = current_user();

    if ($user === null) {
        redirect(url('login'));
    }

    if ($user['role'] !== $role) {
        redirect(url($user['role'] === 'admin' ? 'admin-dashboard' : 'student-dashboard'));
    }

    return $user;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function redirect_success(string $page, string $message, array $parameters = []): void
{
    unset($_SESSION['errors'], $_SESSION['old']);
    flash('success', $message);
    redirect(url($page, $parameters));
}

function redirect_error(string $page, string $message, array $parameters = []): void
{
    $_SESSION['errors'] = [$message];
    $_SESSION['old'] = array_diff_key($_POST, array_flip([
        'password',
        'password_confirmation',
        'csrf_token',
    ]));
    redirect(url($page, $parameters));
}

function old(string $name, $default = ''): string
{
    $value = $_SESSION['old'][$name] ?? $default;
    return e(is_scalar($value) ? $value : $default);
}

function take_errors(): array
{
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['errors']);
    return $errors;
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function post_value(string $name): string
{
    return trim((string) ($_POST[$name] ?? ''));
}

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function page_number(): int
{
    return max(1, (int) ($_GET['p'] ?? 1));
}

function page_offset(int $page, int $perPage = 10): int
{
    return ($page - 1) * $perPage;
}

function pagination_links(int $total, int $page, string $target, array $parameters = []): void
{
    $pages = (int) ceil($total / 10);

    if ($pages < 2) {
        return;
    }

    echo '<nav class="pagination" aria-label="Halaman">';
    for ($number = 1; $number <= $pages; $number++) {
        $class = $number === $page ? 'button' : 'button button-light';
        echo '<a class="' . $class . '" href="' . e(url($target, $parameters + ['p' => $number])) . '">'
            . $number . '</a> ';
    }
    echo '</nav>';
}

function money($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function today_date(): string
{
    return date('Y-m-d');
}

function has_student_profile(array $user): bool
{
    return !empty($user['id_mahasiswa']);
}

function active_period_condition(): string
{
    return "status = 'buka' AND tanggal_buka <= CURDATE() AND tanggal_tutup >= CURDATE()";
}
