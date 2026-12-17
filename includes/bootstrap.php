<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function html_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_string($value): string
{
    return is_string($value) ? $value : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_token_is_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_login(string $loginUrl): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

function decimal_to_cents(string $amount): int
{
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
        throw new UnexpectedValueException('Invalid amount stored in the database.');
    }

    $parts = explode('.', $amount, 2);
    $fraction = str_pad($parts[1] ?? '', 2, '0');

    return ((int) $parts[0] * 100) + (int) $fraction;
}

function input_money_to_cents($amount): ?int
{
    if (!is_string($amount) || !preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
        return null;
    }

    if (strlen(explode('.', $amount, 2)[0]) > 8) {
        return null;
    }

    return decimal_to_cents($amount);
}

function cents_to_decimal(int $cents): string
{
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}
