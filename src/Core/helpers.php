<?php

use PHPageBuilder\Extensions;

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_e')) {
    function phpb_e(?string $value, bool $doubleEncode = true): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', $doubleEncode);
    }
}

if (!function_exists('phpb_encode_or_null')) {
    function phpb_encode_or_null($value, bool $doubleEncode = true): ?string
    {
        return $value === null ? null : phpb_e($value, $doubleEncode);
    }
}

/*
|--------------------------------------------------------------------------
| Assets
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_asset')) {
    function phpb_asset(string $path): string
    {
        $base = realpath(__DIR__ . '/../../dist/');
        $file = realpath($base . '/' . ltrim($path, '/'));

        $version = ($file && strpos($file, $base) === 0)
            ? filemtime($file)
            : time(); // fallback version (changed)

        return phpb_full_url(
            rtrim(phpb_config('general.assets_url'), '/') . '/' . ltrim($path, '/')
        ) . '?v=' . $version;
    }
}

if (!function_exists('phpb_theme_asset')) {
    function phpb_theme_asset(string $path): string
    {
        $themeBase = sprintf(
            '%s/%s',
            phpb_config('theme.folder_url'),
            phpb_config('theme.active_theme')
        );

        return phpb_full_url($themeBase . '/' . ltrim($path, '/'));
    }
}

/*
|--------------------------------------------------------------------------
| Config & Flash
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_config')) {
    function phpb_config(string $key, $default = '')
    {
        global $phpb_config;

        $segments = explode('.', $key);
        $value = $phpb_config;

        foreach ($segments as $segment) {
            if (!isset($value[$segment])) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('phpb_flash')) {
    function phpb_flash(string $key, bool $encode = true)
    {
        global $phpb_flash;

        $segments = explode('.', $key);
        $value = $phpb_flash;

        foreach ($segments as $segment) {
            if (!isset($value[$segment])) {
                return false; // changed (was inconsistent before)
            }
            $value = $value[$segment];
        }

        return is_string($value)
            ? ($encode ? phpb_e($value) : $value)
            : $value;
    }
}

/*
|--------------------------------------------------------------------------
| Translations
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_trans')) {
    function phpb_trans(string $key, array $params = [])
    {
        global $phpb_translations;

        $segments = explode('.', $key);
        $value = $phpb_translations;

        foreach ($segments as $segment) {
            if (!isset($value[$segment])) {
                return '';
            }
            $value = $value[$segment];
        }

        if (is_string($value)) {
            return phpb_replace_placeholders($value, $params);
        }

        return $value ?? '';
    }
}

if (!function_exists('phpb_replace_placeholders')) {
    function phpb_replace_placeholders(string $text, array $params = []): string
    {
        foreach ($params as $key => $val) {
            $text = str_replace(':' . $key, $val, $text);
        }
        return $text;
    }
}

/*
|--------------------------------------------------------------------------
| URLs
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_full_url')) {
    function phpb_full_url(string $url): string
    {
        if (preg_match('#^https?://#', $url)) {
            return $url;
        }

        return rtrim(phpb_config('general.base_url'), '/') . '/' . ltrim($url, '/');
    }
}

if (!function_exists('phpb_url')) {
    function phpb_url(string $module, array $params = [], bool $full = true): string
    {
        $url = $full ? phpb_full_url('') : '';
        $url .= phpb_config($module . '.url');

        if ($params) {
            $query = http_build_query($params); // changed (cleaner)
            $url .= '?' . $query;
        }

        return $url;
    }
}

/*
|--------------------------------------------------------------------------
| Current URL
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_current_full_url')) {
    function phpb_current_full_url(bool $withQuery = true): ?string
    {
        if (empty($_SERVER['SERVER_NAME']) || empty($_SERVER['REQUEST_URI'])) {
            return null;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $port   = ($_SERVER['SERVER_PORT'] ?? 80);

        $host = $_SERVER['SERVER_NAME'];
        if (!in_array($port, [80, 443])) {
            $host .= ':' . $port;
        }

        $url = $scheme . '://' . $host . $_SERVER['REQUEST_URI'];

        if (!$withQuery) {
            $url = strtok($url, '?');
        }

        return rtrim($url, '/');
    }
}

if (!function_exists('phpb_current_relative_url')) {
    function phpb_current_relative_url(): string
    {
        $full = phpb_current_full_url();

        if (!$full) return '/';

        $path = parse_url($full, PHP_URL_PATH) ?? '/';

        $base = parse_url(phpb_config('general.base_url'), PHP_URL_PATH) ?? '';

        return '/' . ltrim(str_replace($base, '', $path), '/');
    }
}

/*
|--------------------------------------------------------------------------
| Misc
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_slug')) {
    function phpb_slug(string $text, bool $allowSlashes = false): string
    {
        $pattern = $allowSlashes
            ? '/[^A-Za-z0-9\/-]+/'
            : '/[^A-Za-z0-9-]+/';

        return strtolower(trim(preg_replace($pattern, '-', $text), '-'));
    }
}

if (!function_exists('phpb_redirect')) {
    function phpb_redirect(string $url, array $flash = [], int $status = 302): void
    {
        if ($flash) {
            $_SESSION['phpb_flash'] = $flash;
        }

        header("Location: $url", true, $status);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Assets Renderer
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_registered_assets')) {
    function phpb_registered_assets(string $location = 'header'): void
    {
        $assets = $location === 'header'
            ? Extensions::getHeaderAssets()
            : Extensions::getFooterAssets();

        foreach ($assets as $asset) {
            $attrs = '';
            foreach ($asset['attributes'] as $k => $v) {
                $attrs .= " {$k}=\"{$v}\"";
            }

            if ($asset['type'] === 'style') {
                echo "<link rel=\"stylesheet\" href=\"{$asset['src']}\"{$attrs}>";
            } else {
                echo "<script src=\"{$asset['src']}\"{$attrs}></script>";
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| URL Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_url_segment')) {
    function phpb_url_segment(int $index, string $default = ''): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));

        return $segments[$index - 1] ?? $default;
    }
}

if (!function_exists('phpb_query')) {
    function phpb_query(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }
}

if (!function_exists('phpb_is_url')) {
    function phpb_is_url(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}

/*
|--------------------------------------------------------------------------
| Request Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_is_post')) {
    function phpb_is_post(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

if (!function_exists('phpb_is_get')) {
    function phpb_is_get(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
    }
}

if (!function_exists('phpb_is_ajax')) {
    function phpb_is_ajax(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    }
}

if (!function_exists('phpb_request')) {
    function phpb_request(string $key, $default = null)
    {
        return $_REQUEST[$key] ?? $default;
    }
}

/*
|--------------------------------------------------------------------------
| String Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_limit')) {
    function phpb_limit(string $text, int $limit = 100, string $end = '...'): string
    {
        if (mb_strlen($text, 'UTF-8') <= $limit) {
            return $text;
        }

        return mb_substr($text, 0, max(0, $limit - mb_strlen($end)), 'UTF-8') . $end;
    }
}

if (!function_exists('phpb_random_string')) {
    function phpb_random_string(int $length = 16): string
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $max = strlen($characters) - 1;
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            $result .= $characters[random_int(0, $max)];
        }

        return $result;
    }
}

if (!function_exists('phpb_starts_with')) {
    function phpb_starts_with(string $text, string $search): bool
    {
        return str_starts_with($text, $search);
    }
}

if (!function_exists('phpb_ends_with')) {
    function phpb_ends_with(string $text, string $search): bool
    {
        return str_ends_with($text, $search);
    }
}

/*
|--------------------------------------------------------------------------
| Array Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_array_get')) {
    function phpb_array_get(array $array, string $key, $default = null)
    {
        $segments = explode('.', $key);
        $value = $array;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('phpb_array_only')) {
    function phpb_array_only(array $array, array $keys): array
    {
        return array_intersect_key($array, array_flip($keys));
    }
}

if (!function_exists('phpb_array_except')) {
    function phpb_array_except(array $array, array $keys): array
    {
        return array_diff_key($array, array_flip($keys));
    }
}

/*
|--------------------------------------------------------------------------
| Security Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_csrf_token')) {
    function phpb_csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session must be started before generating CSRF tokens.');
        }

        if (empty($_SESSION['phpb_csrf_token'])) {
            $_SESSION['phpb_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['phpb_csrf_token'];
    }
}

if (!function_exists('phpb_csrf_field')) {
    function phpb_csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' .
            phpb_e(phpb_csrf_token()) . '">';
    }
}

if (!function_exists('phpb_verify_csrf')) {
    function phpb_verify_csrf(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['phpb_csrf_token'])
            && is_string($_SESSION['phpb_csrf_token'])
            && hash_equals($_SESSION['phpb_csrf_token'], $token);
    }
}

/*
|--------------------------------------------------------------------------
| Date Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_date')) {
    function phpb_date(
        string $format = 'Y-m-d H:i:s',
        ?string $date = null
    ): string {
        $timestamp = $date ? strtotime($date) : time();

        return date($format, $timestamp ?: time());
    }
}

if (!function_exists('phpb_time_ago')) {
    function phpb_time_ago(?string $datetime): string
    {
        if (!$datetime) {
            return '';
        }

        $timestamp = strtotime($datetime);

        if ($timestamp === false) {
            return '';
        }

        $diff = max(0, time() - $timestamp);

        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
        if ($diff < 604800) return floor($diff / 86400) . ' days ago';

        return date('M d, Y', $timestamp);
    }
}

/*
|--------------------------------------------------------------------------
| JSON Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_json')) {
    function phpb_json($data, int $flags = 0): string
    {
        return json_encode(
            $data,
            $flags | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ) ?: '{}';
    }
}

if (!function_exists('phpb_json_response')) {
    function phpb_json_response(
        $data,
        int $status = 200
    ): void {
        http_response_code($status);

        header('Content-Type: application/json; charset=UTF-8');

        echo phpb_json($data);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| File Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_file_size')) {
    function phpb_file_size(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max(0, $bytes);
        $power = $bytes > 0
            ? min((int) floor(log($bytes, 1024)), count($units) - 1)
            : 0;

        return round($bytes / (1024 ** $power), $precision)
            . ' ' . $units[$power];
    }
}

if (!function_exists('phpb_file_exists')) {
    function phpb_file_exists(string $path): bool
    {
        return is_file($path) && file_exists($path);
    }
}

/*
|--------------------------------------------------------------------------
| Pagination Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('phpb_paginate')) {
    function phpb_paginate(
        int $total,
        int $perPage = 10,
        int $currentPage = 1
    ): array {
        $perPage = max(1, $perPage);
        $totalPages = (int) ceil(max(0, $total) / $perPage);

        $currentPage = max(
            1,
            min($currentPage, max(1, $totalPages))
        );

        return [
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'offset' => ($currentPage - 1) * $perPage,
            'has_previous' => $currentPage > 1,
            'has_next' => $currentPage < $totalPages,
        ];
    }
}
