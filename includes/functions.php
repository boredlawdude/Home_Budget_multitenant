<?php
declare(strict_types=1);

if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url): never
    {
        if (str_starts_with($url, '/') && defined('BASE_PATH') && BASE_PATH !== '') {
            if (!str_starts_with($url, BASE_PATH . '/')) {
                $url = BASE_PATH . $url;
            }
        }
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('back_url')) {
    function back_url(string $fallback = '/'): string
    {
        $normalize = static function (string $u): string {
            if (str_starts_with($u, '/') && defined('BASE_PATH') && BASE_PATH !== '') {
                if (!str_starts_with($u, BASE_PATH . '/')) {
                    return BASE_PATH . $u;
                }
            }
            return $u;
        };
        $fallbackUrl = $normalize($fallback);
        $ref = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
        if ($ref === '') return $fallbackUrl;
        $parts = parse_url($ref);
        if ($parts === false) return $fallbackUrl;
        if (isset($parts['host'])) {
            $host = strtolower((string)$parts['host']);
            $currentHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
            if ($host === '' || $currentHost === '' || $host !== $currentHost) {
                return $fallbackUrl;
            }
        }
        $path  = (string)($parts['path'] ?? '');
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        return $path . $query ?: $fallbackUrl;
    }
}

if (!function_exists('safe_next')) {
    function safe_next(string $next, string $fallback = '/'): string
    {
        $url = trim($next);
        if ($url === '' || !str_starts_with($url, '/')) return $fallback;
        if (str_contains($url, '://')) return $fallback;
        return $url;
    }
}

if (!function_exists('is_post')) {
    function is_post(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(?string $token = null): bool
    {
        $submitted = $token ?? (string)($_POST['csrf_token'] ?? '');
        $session   = (string)($_SESSION['csrf_token'] ?? '');
        return $session !== '' && hash_equals($session, $submitted);
    }
}

if (!function_exists('require_csrf')) {
    function require_csrf(): void
    {
        if (!verify_csrf()) {
            http_response_code(419);
            exit('Invalid CSRF token.');
        }
    }
}

if (!function_exists('blank')) {
    function blank(mixed $value): bool
    {
        if ($value === null) return true;
        if (is_string($value)) return trim($value) === '';
        if (is_array($value)) return $value === [];
        return false;
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $fmt = 'm/d/Y'): string
    {
        if (blank($date)) return '';
        try { return (new DateTimeImmutable($date))->format($fmt); } catch (Throwable) { return ''; }
    }
}

if (!function_exists('get_system_setting')) {
    function get_system_setting(string $key, ?string $default = null): ?string
    {
        static $cache = [];
        if (array_key_exists($key, $cache)) return $cache[$key];
        $stmt = db()->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        $cache[$key] = ($value !== false) ? (string)$value : $default;
        return $cache[$key];
    }
}

if (!function_exists('set_system_setting')) {
    function set_system_setting(string $key, string $value): void
    {
        db()->prepare("INSERT INTO system_settings (setting_key, setting_value)
                       VALUES (?, ?)
                       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$key, $value]);
    }
}

if (!function_exists('currency_show_cents')) {
    function currency_show_cents(): bool
    {
        return get_system_setting('currency_show_cents', '1') === '1';
    }
}

if (!function_exists('currency_fraction_digits')) {
    function currency_fraction_digits(): int
    {
        return currency_show_cents() ? 2 : 0;
    }
}

if (!function_exists('money')) {
    function money(mixed $amount, bool $withSymbol = true, string $nullDisplay = '—'): string
    {
        if ($amount === null || $amount === '') return $nullDisplay;
        $digits = currency_fraction_digits();
        return ($withSymbol ? '$' : '') . number_format((float)$amount, $digits);
    }
}

if (!function_exists('month_name')) {
    function month_name(int $month): string
    {
        return date('F', mktime(0, 0, 0, $month, 1));
    }
}

if (!function_exists('current_month_year')) {
    function current_month_year(): array
    {
        return [(int)date('Y'), (int)date('n')];
    }
}

if (!function_exists('ensure_dir')) {
    function ensure_dir(string $path): void
    {
        if (!is_dir($path)) mkdir($path, 0775, true);
    }
}
