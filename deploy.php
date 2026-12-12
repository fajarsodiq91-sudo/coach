<?php
// Endpoint webhook GitHub untuk auto-deploy: tiap ada push ke "main",
// GitHub mengirim POST ke sini, lalu script ini menjalankan git pull.
// Diproteksi dengan HMAC signature (DEPLOY_SECRET) -- hanya GitHub yang tahu
// secret itu yang bisa memicu deploy, bukan sembarang request publik.

require_once __DIR__ . '/config.php';

header('Content-Type: text/plain; charset=utf-8');

function respond(int $code, string $msg): void
{
    http_response_code($code);
    echo $msg . "\n";
    exit;
}

if (!defined('DEPLOY_SECRET') || DEPLOY_SECRET === '') {
    respond(500, 'DEPLOY_SECRET belum diatur di config.php.');
}

$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$expected = 'sha256=' . hash_hmac('sha256', $payload, DEPLOY_SECRET);

if ($sigHeader === '' || !hash_equals($expected, $sigHeader)) {
    respond(401, 'Signature tidak valid.');
}

$data = json_decode($payload, true);
$ref = $data['ref'] ?? '';
if ($ref !== 'refs/heads/main') {
    respond(200, "Push bukan ke main (ref: $ref), dilewati.");
}

$repoDir = __DIR__;
$log = [];
$log[] = '[' . date('c') . "] Deploy dipicu, ref=$ref";

$gitCandidates = ['git', '/usr/bin/git', '/usr/local/bin/git'];
$git = null;
foreach ($gitCandidates as $cand) {
    $test = @shell_exec(escapeshellcmd($cand) . ' --version 2>&1');
    if ($test !== null && stripos($test, 'git version') !== false) {
        $git = $cand;
        break;
    }
}

if ($git === null) {
    $log[] = 'ERROR: binary git tidak ditemukan atau shell_exec dimatikan di server ini.';
    file_put_contents($repoDir . '/deploy.log', implode("\n", $log) . "\n\n", FILE_APPEND);
    respond(500, implode("\n", $log));
}

$cmds = [
    $git . ' config --global --add safe.directory ' . escapeshellarg($repoDir),
    'cd ' . escapeshellarg($repoDir) . ' && ' . $git . ' fetch origin main 2>&1',
    'cd ' . escapeshellarg($repoDir) . ' && ' . $git . ' reset --hard origin/main 2>&1',
];
foreach ($cmds as $cmd) {
    $log[] = '$ ' . $cmd;
    $log[] = (string)shell_exec($cmd);
}

file_put_contents($repoDir . '/deploy.log', implode("\n", $log) . "\n\n", FILE_APPEND);
respond(200, implode("\n", $log));
