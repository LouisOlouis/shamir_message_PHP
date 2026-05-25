<?php
/**
 * config.php — ShamirVault
 * Sessão + .env + 4 conexões PDO (DB1 obrigatório, DB2-4 tolerantes a falha)
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── .env loader ──────────────────────────────────────────
function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        die('<pre style="font:monospace;padding:20px;background:#0d0d0d;color:#ff4444">
ERRO: .env não encontrado.
Copie: cp .env.example .env
Esperado em: ' . $path . '</pre>');
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k); $v = trim($v);
        if (strlen($v) >= 2 && (($v[0] === '"' && $v[-1] === '"') || ($v[0] === "'" && $v[-1] === "'")))
            $v = substr($v, 1, -1);
        if (!array_key_exists($k, $_ENV)) { $_ENV[$k] = $v; putenv("$k=$v"); }
    }
}

function env(string $key, string $default = ''): string
{
    $v = $_ENV[$key] ?? getenv($key);
    if ($v === false || $v === null || $v === '') {
        if ($default !== '') return $default;
        die('<pre style="font:monospace;padding:20px;background:#0d0d0d;color:#ff4444">ERRO: variável ausente no .env: ' . $key . '</pre>');
    }
    return (string) $v;
}

loadEnv(__DIR__ . '/.env');

// ── PDO factory ───────────────────────────────────────────
function makePdo(string $host, int $port, string $db, string $user, string $pass, bool $required = false): ?PDO
{
    try {
        return new PDO(
            "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",
            $user, $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES   => false,
             PDO::ATTR_TIMEOUT            => 3]
        );
    } catch (PDOException $e) {
        if ($required) die('<pre style="font:monospace;padding:20px;background:#0d0d0d;color:#ff4444">
ERRO CRÍTICO: banco principal "' . $db . '" inacessível.
' . htmlspecialchars($e->getMessage()) . '

Verifique:
  1. MySQL rodando (XAMPP → Start MySQL)
  2. Credenciais DB1 no .env
  3. Schema criado (sql/schema.sql)</pre>');
        error_log("[ShamirVault] Banco \"$db\" offline: " . $e->getMessage());
        return null;
    }
}

// ── Conexões ──────────────────────────────────────────────
$dbConnections    = [];
$dbConnections[1] = makePdo(env('DB1_HOST'), (int)env('DB1_PORT','3306'), env('DB1_NAME'), env('DB1_USER'), env('DB1_PASS'), true);
$dbMain           = $dbConnections[1];

for ($i = 2; $i <= 4; $i++) {
    $dbConnections[$i] = makePdo(env("DB{$i}_HOST"), (int)env("DB{$i}_PORT",'3306'), env("DB{$i}_NAME"), env("DB{$i}_USER"), env("DB{$i}_PASS"), false);
}
