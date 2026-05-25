<?php
/**
 * send.php — Enviar e criptografar uma mensagem
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/vault.php';

$error     = '';
$messageId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token   = $_POST['csrf_token'] ?? '';
    $message = trim($_POST['message'] ?? '');
    $p1      = $_POST['pass1'] ?? '';
    $p2      = $_POST['pass2'] ?? '';
    $p3      = $_POST['pass3'] ?? '';
    $p4      = $_POST['pass4'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'Token CSRF inválido. Recarregue a página.';
    } elseif ($message === '') {
        $error = 'A mensagem não pode estar vazia.';
    } elseif (strlen($message) > 10000) {
        $error = 'Mensagem muito longa (máximo 10.000 caracteres).';
    } elseif ($p1 === '' || $p2 === '' || $p3 === '' || $p4 === '') {
        $error = 'Preencha as senhas dos 4 servidores.';
    } else {
        try {
            $passwords = [1 => $p1, 2 => $p2, 3 => $p3, 4 => $p4];

            // storeMessage(PDO $dbMain, array $dbConnections, string $message, array $passwords)
            $messageId = storeMessage($dbMain, $dbConnections, $message, $passwords);

            // Limpa token CSRF para não reutilizar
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
<title>Enviar Mensagem — Shamir Vault</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Azeret+Mono:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root {
  --bg:      #08090c;
  --grid:    rgba(255,255,255,.028);
  --surface: #0e1016;
  --border:  rgba(255,255,255,.07);
  --accent:  #c8f135;
  --text:    #e8eaf0;
  --muted:   rgba(232,234,240,.38);
  --danger:  #f13560;
  --success: #35f1c8;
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

/* ── Form ── */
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

textarea, input[type="password"], input[type="text"] {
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
  resize: vertical;
}
textarea { min-height: 120px; }
textarea:focus, input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(200,241,53,.1);
}

.field { margin-bottom: 1.2rem; }

.pass-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: .8rem;
  margin-bottom: 1.4rem;
}
.pass-item label { margin-bottom: .35rem; }

.server-badge {
  display: inline-block;
  font-family: var(--mono);
  font-size: .6rem;
  padding: .15rem .4rem;
  border-radius: 4px;
  margin-bottom: .4rem;
}
.s1 { background: rgba(200,241,53,.1);  color: var(--accent); border: 1px solid rgba(200,241,53,.25); }
.s2 { background: rgba(53,241,200,.1);  color: var(--success); border: 1px solid rgba(53,241,200,.25); }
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
.btn-primary {
  background: var(--accent);
  color: #08090c;
}
.btn-primary:hover { filter: brightness(1.1); transform: translateY(-1px); }

.alert {
  border-radius: var(--r);
  padding: .8rem 1rem;
  font-family: var(--mono);
  font-size: .78rem;
  margin-bottom: 1.2rem;
  line-height: 1.5;
}
.alert-error   { background: rgba(241,53,96,.1);  border: 1px solid rgba(241,53,96,.3);  color: #f1a3b3; }
.alert-success { background: rgba(53,241,200,.08); border: 1px solid rgba(53,241,200,.25); color: var(--success); }

/* ── Resultado ── */
.result-box {
  background: var(--surface);
  border: 1px solid rgba(200,241,53,.3);
  border-radius: 12px;
  padding: 2rem;
  text-align: center;
  animation: fadeUp .4s ease both;
}
.result-icon { font-size: 2.5rem; margin-bottom: 1rem; }
.result-title {
  font-size: 1.3rem;
  font-weight: 800;
  letter-spacing: -.02em;
  margin-bottom: .5rem;
  color: var(--accent);
}
.result-sub {
  font-family: var(--mono);
  font-size: .72rem;
  color: var(--muted);
  margin-bottom: 1.5rem;
}
.id-display {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: .6rem;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: var(--r);
  padding: .9rem 1.2rem;
  margin-bottom: 1.5rem;
}
.id-value {
  font-family: var(--mono);
  font-size: 1.4rem;
  font-weight: 500;
  letter-spacing: .12em;
  color: var(--accent);
}
.btn-copy {
  background: transparent;
  border: 1px solid var(--border);
  border-radius: 6px;
  color: var(--muted);
  font-family: var(--mono);
  font-size: .7rem;
  padding: .3rem .6rem;
  cursor: pointer;
  transition: border-color .15s, color .15s;
}
.btn-copy:hover { border-color: var(--accent); color: var(--accent); }

.warning-box {
  background: rgba(241,150,53,.06);
  border: 1px solid rgba(241,150,53,.2);
  border-radius: var(--r);
  padding: .9rem 1rem;
  font-family: var(--mono);
  font-size: .72rem;
  color: #f19635;
  line-height: 1.6;
  margin-bottom: 1.2rem;
  text-align: left;
}

.btn-retrieve {
  display: block;
  width: 100%;
  padding: .75rem;
  background: transparent;
  border: 1px solid var(--border);
  border-radius: var(--r);
  color: var(--muted);
  font-family: var(--display);
  font-size: .85rem;
  font-weight: 700;
  text-decoration: none;
  text-align: center;
  transition: border-color .15s, color .15s;
}
.btn-retrieve:hover { border-color: var(--success); color: var(--success); }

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
    <div class="logo-mark">📨</div>
    <span class="logo-name">Shamir Vault</span>
  </div>

  <?php if ($messageId !== ''): ?>
    <!-- ── SUCESSO ── -->
    <div class="result-box">
      <div class="result-icon">✅</div>
      <div class="result-title">Mensagem armazenada</div>
      <p class="result-sub">
        Guarde o ID abaixo e as 4 senhas.<br>
        Sem eles, a mensagem é irrecuperável.
      </p>

      <div class="id-display">
        <span class="id-value" id="msgId"><?= htmlspecialchars($messageId) ?></span>
        <button class="btn-copy" onclick="copyId()">Copiar</button>
      </div>

      <div class="warning-box">
        ⚠ Este ID não é salvo em nenhum lugar.<br>
        As senhas dos servidores também não.<br>
        Anote agora — não há como recuperar depois.
      </div>

      <a href="retrieve.php" class="btn-retrieve">Ir para recuperação →</a>
    </div>

  <?php else: ?>
    <!-- ── FORMULÁRIO ── -->
    <h1>Enviar mensagem</h1>
    <p class="subtitle">
      A mensagem será criptografada com AES-256-GCM,<br>
      dividida em 4 shares via Shamir e distribuída nos servidores.
    </p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif ?>

    <div class="card">
      <form method="POST" action="send.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

        <div class="field">
          <label>Mensagem</label>
          <textarea name="message" placeholder="Digite sua mensagem secreta aqui..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
        </div>

        <label style="margin-bottom:.8rem;">Senhas dos servidores</label>
        <div class="pass-grid">
          <div class="pass-item">
            <div><span class="server-badge s1">SERVIDOR 1</span></div>
            <input type="password" name="pass1" placeholder="Senha do servidor 1" required>
          </div>
          <div class="pass-item">
            <div><span class="server-badge s2">SERVIDOR 2</span></div>
            <input type="password" name="pass2" placeholder="Senha do servidor 2" required>
          </div>
          <div class="pass-item">
            <div><span class="server-badge s3">SERVIDOR 3</span></div>
            <input type="password" name="pass3" placeholder="Senha do servidor 3" required>
          </div>
          <div class="pass-item">
            <div><span class="server-badge s4">SERVIDOR 4</span></div>
            <input type="password" name="pass4" placeholder="Senha do servidor 4" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">🔒 Criptografar e armazenar</button>
      </form>
    </div>
  <?php endif ?>

</div>

<script>
function copyId() {
  const id = document.getElementById('msgId').textContent;
  navigator.clipboard.writeText(id).then(() => {
    const btn = document.querySelector('.btn-copy');
    btn.textContent = 'Copiado!';
    btn.style.color = 'var(--accent)';
    setTimeout(() => { btn.textContent = 'Copiar'; btn.style.color = ''; }, 2000);
  });
}
</script>
</body>
</html>