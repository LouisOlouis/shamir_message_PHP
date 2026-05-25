<?php
/**
 * retrieve.php — Recuperar e descriptografar uma mensagem
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/vault.php';

$error   = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $id    = trim($_POST['message_id'] ?? '');
    $p1    = $_POST['pass1'] ?? '';
    $p2    = $_POST['pass2'] ?? '';
    $p3    = $_POST['pass3'] ?? '';
    $p4    = $_POST['pass4'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'Token CSRF inválido. Recarregue a página.';
    } elseif ($id === '') {
        $error = 'Informe o ID da mensagem.';
    } elseif ($p1 === '' || $p2 === '' || $p3 === '' || $p4 === '') {
        $error = 'Preencha as senhas dos 4 servidores.';
    } else {
        try {
            $passwords = [1 => $p1, 2 => $p2, 3 => $p3, 4 => $p4];

            // retrieveMessage(PDO $dbMain, array $dbConnections, string $messageId, array $passwords)
            $message = retrieveMessage($dbMain, $dbConnections, $id, $passwords);

            unset($_SESSION['csrf_token']);

        } catch (\RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recuperar Mensagem — Shamir Vault</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Azeret+Mono:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root {
  --bg:      #08090c;
  --grid:    rgba(255,255,255,.028);
  --surface: #0e1016;
  --border:  rgba(255,255,255,.07);
  --accent:  #35f1c8;
  --text:    #e8eaf0;
  --muted:   rgba(232,234,240,.38);
  --danger:  #f13560;
  --send:    #c8f135;
  --r:       8px;
  --mono:    'Azeret Mono', monospace;
  --display: 'Syne', sans-serif;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: var(--display);
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  padding: 3rem 1.5rem;
  background-image:
    linear-gradient(var(--grid) 1px, transparent 1px),
    linear-gradient(90deg, var(--grid) 1px, transparent 1px);
  background-size: 40px 40px;
}

.wrap {
  max-width: 560px;
  margin: 0 auto;
  animation: fadeUp .5s ease both;
}

.back {
  display: inline-flex;
  align-items: center;
  gap: .4rem;
  font-family: var(--mono);
  font-size: .75rem;
  color: var(--muted);
  text-decoration: none;
  margin-bottom: 2rem;
  transition: color .15s;
}
.back:hover { color: var(--accent); }

.logo-wrap {
  display: flex;
  align-items: center;
  gap: .6rem;
  margin-bottom: 2rem;
}
.logo-mark {
  width: 38px; height: 38px;
  border: 1.5px solid var(--accent);
  border-radius: 8px;
  display: grid;
  place-items: center;
  font-size: 1.2rem;
}
.logo-name {
  font-size: .85rem;
  font-weight: 700;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: var(--accent);
}

h1 {
  font-size: 1.9rem;
  font-weight: 800;
  letter-spacing: -.03em;
  margin-bottom: .4rem;
}
.subtitle {
  font-family: var(--mono);
  font-size: .75rem;
  color: var(--muted);
  margin-bottom: 2rem;
  line-height: 1.6;
}

.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 2rem;
}

label {
  display: block;
  font-family: var(--mono);
  font-size: .68rem;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: var(--muted);
  margin-bottom: .4rem;
}

input[type="text"],
input[type="password"] {
  width: 100%;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: var(--r);
  color: var(--text);
  font-family: var(--mono);
  font-size: .85rem;
  padding: .7rem .9rem;
  outline: none;
  transition: border-color .15s, box-shadow .15s;
}
input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(53,241,200,.1);
}

.field { margin-bottom: 1.2rem; }

.id-field input {
  font-size: 1rem;
  letter-spacing: .1em;
  text-align: center;
}

.pass-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: .8rem;
  margin-bottom: 1.4rem;
}

.server-badge {
  display: inline-block;
  font-family: var(--mono);
  font-size: .6rem;
  padding: .15rem .4rem;
  border-radius: 4px;
  margin-bottom: .4rem;
}
.s1 { background: rgba(200,241,53,.1);  color: #c8f135; border: 1px solid rgba(200,241,53,.25); }
.s2 { background: rgba(53,241,200,.1);  color: var(--accent); border: 1px solid rgba(53,241,200,.25); }
.s3 { background: rgba(200,100,241,.1); color: #c864f1; border: 1px solid rgba(200,100,241,.25); }
.s4 { background: rgba(241,150,53,.1);  color: #f19635; border: 1px solid rgba(241,150,53,.25); }

.btn {
  width: 100%;
  padding: .8rem 1rem;
  border: none;
  border-radius: var(--r);
  font-family: var(--display);
  font-size: .95rem;
  font-weight: 700;
  cursor: pointer;
  transition: filter .15s, transform .1s;
}
.btn-primary { background: var(--accent); color: #08090c; }
.btn-primary:hover { filter: brightness(1.1); transform: translateY(-1px); }

.alert {
  border-radius: var(--r);
  padding: .8rem 1rem;
  font-family: var(--mono);
  font-size: .78rem;
  margin-bottom: 1.2rem;
  line-height: 1.5;
}
.alert-error { background: rgba(241,53,96,.1); border: 1px solid rgba(241,53,96,.3); color: #f1a3b3; }

/* ── Resultado ── */
.result-box {
  background: var(--surface);
  border: 1px solid rgba(53,241,200,.3);
  border-radius: 12px;
  padding: 2rem;
  animation: fadeUp .4s ease both;
}
.result-header {
  display: flex;
  align-items: center;
  gap: .6rem;
  margin-bottom: 1.2rem;
}
.result-icon { font-size: 1.4rem; }
.result-title {
  font-size: 1.1rem;
  font-weight: 800;
  letter-spacing: -.02em;
  color: var(--accent);
}
.result-id {
  font-family: var(--mono);
  font-size: .68rem;
  color: var(--muted);
}

.message-display {
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: var(--r);
  padding: 1.2rem;
  font-family: var(--mono);
  font-size: .85rem;
  line-height: 1.7;
  color: var(--text);
  white-space: pre-wrap;
  word-break: break-word;
  margin-bottom: 1.2rem;
  min-height: 80px;
}

.result-actions {
  display: flex;
  gap: .6rem;
}
.btn-copy-msg {
  flex: 1;
  padding: .65rem;
  background: transparent;
  border: 1px solid var(--border);
  border-radius: var(--r);
  color: var(--muted);
  font-family: var(--mono);
  font-size: .75rem;
  cursor: pointer;
  transition: border-color .15s, color .15s;
}
.btn-copy-msg:hover { border-color: var(--accent); color: var(--accent); }
.btn-new {
  flex: 1;
  padding: .65rem;
  background: transparent;
  border: 1px solid var(--border);
  border-radius: var(--r);
  color: var(--muted);
  font-family: var(--display);
  font-size: .78rem;
  font-weight: 700;
  text-decoration: none;
  text-align: center;
  transition: border-color .15s, color .15s;
}
.btn-new:hover { border-color: var(--send); color: var(--send); }

@keyframes fadeUp {
  from { opacity: 0; transform: translateY(16px); }
  to   { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>
<div class="wrap">

  <a href="index.php" class="back">← Voltar</a>

  <div class="logo-wrap">
    <div class="logo-mark">🔓</div>
    <span class="logo-name">Shamir Vault</span>
  </div>

  <?php if ($message !== ''): ?>
    <!-- ── MENSAGEM RECUPERADA ── -->
    <div class="result-box">
      <div class="result-header">
        <span class="result-icon">✅</span>
        <div>
          <div class="result-title">Mensagem descriptografada</div>
          <div class="result-id">ID: <?= htmlspecialchars($_POST['message_id'] ?? '') ?></div>
        </div>
      </div>

      <div class="message-display" id="msgContent"><?= htmlspecialchars($message) ?></div>

      <div class="result-actions">
        <button class="btn-copy-msg" onclick="copyMessage()">📋 Copiar mensagem</button>
        <a href="retrieve.php" class="btn-new">Nova consulta →</a>
      </div>
    </div>

  <?php else: ?>
    <!-- ── FORMULÁRIO ── -->
    <h1>Recuperar mensagem</h1>
    <p class="subtitle">
      Informe o ID da mensagem e as senhas<br>
      dos 4 servidores para descriptografar.
    </p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif ?>

    <div class="card">
      <form method="POST" action="retrieve.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

        <div class="field id-field">
          <label>ID da mensagem</label>
          <input
            type="text"
            name="message_id"
            placeholder="ex: aB3xK9mP2qRt"
            maxlength="12"
            value="<?= htmlspecialchars($_POST['message_id'] ?? '') ?>"
            required
          >
        </div>

        <label style="margin-bottom:.8rem;">Senhas dos servidores</label>
        <div class="pass-grid">
          <div>
            <div><span class="server-badge s1">SERVIDOR 1</span></div>
            <input type="password" name="pass1" placeholder="Senha do servidor 1" required>
          </div>
          <div>
            <div><span class="server-badge s2">SERVIDOR 2</span></div>
            <input type="password" name="pass2" placeholder="Senha do servidor 2" required>
          </div>
          <div>
            <div><span class="server-badge s3">SERVIDOR 3</span></div>
            <input type="password" name="pass3" placeholder="Senha do servidor 3" required>
          </div>
          <div>
            <div><span class="server-badge s4">SERVIDOR 4</span></div>
            <input type="password" name="pass4" placeholder="Senha do servidor 4" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">🔓 Descriptografar mensagem</button>
      </form>
    </div>
  <?php endif ?>

</div>

<script>
function copyMessage() {
  const text = document.getElementById('msgContent').textContent;
  navigator.clipboard.writeText(text).then(() => {
    const btn = document.querySelector('.btn-copy-msg');
    btn.textContent = '✓ Copiado!';
    setTimeout(() => { btn.textContent = '📋 Copiar mensagem'; }, 2000);
  });
}
</script>
</body>
</html>