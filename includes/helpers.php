<?php
/** Small helpers used by the pages. */

/** Escape text for HTML output (prevents XSS). */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** URL relative to the application root, so the app works in any XAMPP folder. */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $file = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $relative = ($file !== '' && str_starts_with($file, $root)) ? substr($file, strlen($root)) : '';
        $base = ($relative !== '' && str_ends_with($script, $relative))
            ? substr($script, 0, strlen($script) - strlen($relative))
            : '';
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Read an integer from input, or null if it is missing or out of range. */
function int_input($value, ?int $min = null, ?int $max = null): ?int
{
    if ($value === null || $value === '' || !preg_match('/^-?\d+$/', (string) $value)) {
        return null;
    }
    $number = (int) $value;
    if (($min !== null && $number < $min) || ($max !== null && $number > $max)) {
        return null;
    }
    return $number;
}

function fmt_date(?string $value): string
{
    return $value ? date('d M Y, h:i A', strtotime($value)) : '—';
}

function taka(int $amount): string
{
    return '৳' . number_format($amount);
}

/** Five-star display, e.g. ★★★★☆ */
function stars(?float $rating): string
{
    $full = (int) round($rating ?? 0);
    return '<span class="text-amber-500">' . str_repeat('★', $full) . str_repeat('☆', 5 - $full) . '</span>';
}

function status_badge(string $status): string
{
    return '<span class="status status-' . h($status) . '">' . h($status) . '</span>';
}
