<?php
/**
 * src/vault.php
 *
 * Fluxo de ENVIO:
 *   1. Deriva uma chave AES-256 combinando as 4 senhas dos servidores via PBKDF2
 *   2. Criptografa a mensagem com AES-256-GCM (autenticado)
 *   3. Divide o ciphertext em 4 shares via Shamir GF(2^8), threshold=3
 *   4. Salva cada share no banco correspondente
 *   5. Retorna o ID público da mensagem
 *
 * Fluxo de RECUPERAÇÃO:
 *   1. Recebe ID + 4 senhas dos servidores
 *   2. Coleta shares disponíveis (mínimo 3)
 *   3. Reconstrói o ciphertext via Shamir
 *   4. Deriva a chave AES-256 pelas mesmas senhas
 *   5. Descriptografa e retorna a mensagem original
 */
declare(strict_types=1);

require_once __DIR__ . '/../src/shamir.php';

define('VAULT_TOTAL',     4);
define('VAULT_THRESHOLD', 3);

// -------------------------------------------------------
// Geração de ID público
// -------------------------------------------------------

/**
 * Gera um ID alfanumérico aleatório de 12 caracteres.
 */
function generateMessageId(): string
{
    $chars  = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $result = '';
    for ($i = 0; $i < 12; $i++) {
        $result .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $result;
}

// -------------------------------------------------------
// Derivação de chave AES a partir das 4 senhas
// -------------------------------------------------------

/**
 * Deriva uma chave AES-256 (32 bytes) a partir das senhas dos 4 servidores.
 *
 * Processo:
 *   - Concatena as senhas em ordem fixa: "senha1|senha2|senha3|senha4"
 *   - Usa PBKDF2-SHA256 com um salt fixo baseado no messageId
 *   - Resultado: 32 bytes prontos para AES-256
 *
 * O messageId serve como salt, garantindo que mensagens diferentes
 * com as mesmas senhas produzam chaves diferentes.
 */
function deriveKey(array $passwords, string $messageId): string
{
    // Ordena por índice (1,2,3,4) e combina
    ksort($passwords);
    $combined = implode('|', $passwords);

    // Salt = messageId repetido até 16 bytes
    $salt = str_pad($messageId, 16, $messageId);

    return hash_pbkdf2('sha256', $combined, $salt, 100_000, 32, true);
}

// -------------------------------------------------------
// Criptografia AES-256-GCM
// -------------------------------------------------------

/**
 * Criptografa a mensagem com AES-256-GCM.
 *
 * Retorna: IV (12 bytes) + TAG (16 bytes) + CIPHERTEXT
 * Tudo concatenado em uma string binária.
 */
function encryptMessage(string $plaintext, string $key): string
{
    $iv  = random_bytes(12); // 96 bits — padrão GCM
    $tag = '';

    $ciphertext = openssl_encrypt(
        $plaintext,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        '',
        16
    );

    if ($ciphertext === false) {
        throw new \RuntimeException('Falha na criptografia AES-256-GCM.');
    }

    // Formato: IV(12) + TAG(16) + CIPHERTEXT
    return $iv . $tag . $ciphertext;
}

/**
 * Descriptografa o blob produzido por encryptMessage().
 */
function decryptMessage(string $blob, string $key): string
{
    if (strlen($blob) < 28) { // 12 + 16 mínimo
        throw new \RuntimeException('Dados corrompidos ou incompletos.');
    }

    $iv         = substr($blob, 0, 12);
    $tag        = substr($blob, 12, 16);
    $ciphertext = substr($blob, 28);

    $plaintext = openssl_decrypt(
        $ciphertext,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );

    if ($plaintext === false) {
        throw new \RuntimeException('Falha na descriptografia. Senhas incorretas ou mensagem corrompida.');
    }

    return $plaintext;
}

// -------------------------------------------------------
// Persistência de shares
// -------------------------------------------------------

function saveShare(array $dbConnections, int $dbIndex, string $messageId, int $shareIndex, string $shareBytes): bool
{
    $pdo = $dbConnections[$dbIndex] ?? null;
    if ($pdo === null) return false;

    $stmt = $pdo->prepare(
        'INSERT INTO shares (message_id, share_index, share_value)
         VALUES (:mid, :idx, :val)
         ON DUPLICATE KEY UPDATE share_value = VALUES(share_value)'
    );
    $stmt->execute([':mid' => $messageId, ':idx' => $shareIndex, ':val' => base64_encode($shareBytes)]);
    return true;
}

function loadShare(array $dbConnections, int $dbIndex, string $messageId, int $shareIndex): ?string
{
    $pdo = $dbConnections[$dbIndex] ?? null;
    if ($pdo === null) return null;

    try {
        $stmt = $pdo->prepare(
            'SELECT share_value FROM shares WHERE message_id = :mid AND share_index = :idx LIMIT 1'
        );
        $stmt->execute([':mid' => $messageId, ':idx' => $shareIndex]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $decoded = base64_decode($row['share_value'], true);
        return ($decoded === false) ? null : $decoded;
    } catch (\PDOException $e) {
        error_log("[ShamirVault] Erro ao ler share $shareIndex: " . $e->getMessage());
        return null;
    }
}

// -------------------------------------------------------
// API pública
// -------------------------------------------------------

/**
 * Armazena uma mensagem criptografada nos 4 bancos.
 *
 * @param  PDO    $dbMain        Banco principal (registra o ID)
 * @param  PDO[]  $dbConnections Mapa [1..4 => PDO|null]
 * @param  string $message       Texto da mensagem
 * @param  array  $passwords     ['db1'=>'...', 'db2'=>'...', 'db3'=>'...', 'db4'=>'...']
 * @return string                ID público da mensagem (12 chars)
 */
function storeMessage(PDO $dbMain, array $dbConnections, string $message, array $passwords): string
{
    // Valida bancos disponíveis
    $available = 0;
    for ($i = 1; $i <= VAULT_TOTAL; $i++) {
        if ($dbConnections[$i] !== null) $available++;
    }
    if ($available < VAULT_THRESHOLD) {
        throw new \RuntimeException(
            "Apenas $available banco(s) online. São necessários pelo menos " . VAULT_THRESHOLD . " para armazenar com segurança."
        );
    }

    // Gera ID único
    do {
        $messageId = generateMessageId();
        $check     = $dbMain->prepare('SELECT id FROM messages WHERE id = :id');
        $check->execute([':id' => $messageId]);
    } while ($check->fetch());

    // Deriva chave AES a partir das senhas
    $key = deriveKey($passwords, $messageId);

    // Criptografa a mensagem
    $blob = encryptMessage($message, $key);

    // Divide o blob em 4 shares
    $shares = \Shamir\split($blob, VAULT_TOTAL, VAULT_THRESHOLD);

    // Registra o ID no banco principal
    $ins = $dbMain->prepare('INSERT INTO messages (id) VALUES (:id)');
    $ins->execute([':id' => $messageId]);

    // Salva shares
    $saved  = 0;
    $failed = [];
    foreach ($shares as $idx => $bytes) {
        if (saveShare($dbConnections, $idx, $messageId, $idx, $bytes)) {
            $saved++;
        } else {
            $failed[] = $idx;
        }
    }

    if ($saved < VAULT_THRESHOLD) {
        // Desfaz o registro do ID
        $dbMain->prepare('DELETE FROM messages WHERE id = :id')->execute([':id' => $messageId]);
        throw new \RuntimeException(
            "Abortado: apenas $saved share(s) salvo(s). Bancos offline: DB" . implode(', DB', $failed)
        );
    }

    return $messageId;
}

/**
 * Recupera e descriptografa uma mensagem.
 *
 * @param  PDO    $dbMain
 * @param  PDO[]  $dbConnections
 * @param  string $messageId
 * @param  array  $passwords     ['db1'=>'...', 'db2'=>'...', 'db3'=>'...', 'db4'=>'...']
 * @return string                Mensagem original em texto puro
 */
function retrieveMessage(PDO $dbMain, array $dbConnections, string $messageId, array $passwords): string
{
    // Valida formato do ID
    if (!preg_match('/^[a-zA-Z2-9]{12}$/', $messageId)) {
        throw new \RuntimeException('ID de mensagem inválido.');
    }

    // Verifica se ID existe no banco principal
    $stmt = $dbMain->prepare('SELECT id FROM messages WHERE id = :id');
    $stmt->execute([':id' => $messageId]);
    if (!$stmt->fetch()) {
        throw new \RuntimeException('Mensagem não encontrada. Verifique o ID.');
    }

    // Coleta shares disponíveis (para ao atingir threshold)
    $collected   = [];
    $failedBanks = [];

    for ($i = 1; $i <= VAULT_TOTAL; $i++) {
        if (count($collected) >= VAULT_THRESHOLD) break;

        if ($dbConnections[$i] === null) {
            $failedBanks[] = $i;
            continue;
        }

        $share = loadShare($dbConnections, $i, $messageId, $i);
        if ($share !== null) {
            $collected[] = $share;
        } else {
            $failedBanks[] = $i;
        }
    }

    if (count($collected) < VAULT_THRESHOLD) {
        throw new \RuntimeException(
            'Shares insuficientes (' . count($collected) . '/' . VAULT_THRESHOLD . '). ' .
            'Bancos offline: DB' . implode(', DB', $failedBanks)
        );
    }

    // Reconstrói o blob criptografado
    $blob = \Shamir\combine($collected);

    // Deriva a mesma chave AES pelas mesmas senhas
    $key = deriveKey($passwords, $messageId);

    // Descriptografa — lança exceção se senhas erradas
    return decryptMessage($blob, $key);
}

// -------------------------------------------------------
// CSRF
// -------------------------------------------------------

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool
{
    if (empty($_SESSION['csrf_token']) || $token === '') return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}