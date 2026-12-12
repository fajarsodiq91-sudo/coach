<?php
// Sesi login sederhana berbasis satu PIN bersama (bukan akun per-pengguna).
require_once __DIR__ . '/config.php';

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 90, // 90 hari, supaya tidak perlu login ulang tiap hari di HP
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function isAuthed(): bool
{
    return !empty($_SESSION['gym_authed']);
}

function requireAuth(): void
{
    if (!isAuthed()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'unauthorized']);
        exit;
    }
}

function requireAuthRedirect(string $loginUrl = 'login.php'): void
{
    if (!isAuthed()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}
