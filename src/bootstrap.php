<?php

declare(strict_types=1);

use GM\Auth;

define('GM_ROOT', dirname(__DIR__));

$config = require GM_ROOT.'/config/app.php';
$GLOBALS['gm_config'] = $config;

date_default_timezone_set((string) $config['timezone']);

spl_autoload_register(static function (string $class): void {
    $prefix = 'GM\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = GM_ROOT.'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
    if (is_file($file)) {
        require $file;
    }
});

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_name((string) $config['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function gm_config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['gm_config'] ?? [];

    return $key === null ? $config : ($config[$key] ?? $default);
}

function gm_url(array $query = []): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';

    return $query === [] ? $script : $script.'?'.http_build_query($query);
}

function gm_asset(string $path): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = rtrim(dirname($script), '/.');

    return ($base === '' ? '' : $base).'/'.ltrim($path, '/');
}

function gm_redirect(array $query = []): never
{
    header('Location: '.gm_url($query), true, 303);
    exit;
}

function gm_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function gm_take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($flashes) ? $flashes : [];
}

function gm_old(array $values = []): void
{
    $_SESSION['old'] = $values;
}

function gm_take_old(): array
{
    $old = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);

    return is_array($old) ? $old : [];
}

function gm_require_auth(): void
{
    if (!Auth::check()) {
        gm_redirect(['page' => 'login']);
    }
}

function gm_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function gm_render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require GM_ROOT.'/templates/'.$template.'.php';
}
