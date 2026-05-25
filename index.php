<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/vault.php';
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shamir Vault</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Azeret+Mono:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root {
  --bg:       #08090c;
  --grid:     rgba(255,255,255,.028);
  --surface:  #0e1016;
  --border:   rgba(255,255,255,.07);
  --accent:   #c8f135;
  --accent2:  #35f1c8;
  --text:     #e8eaf0;
  --muted:    rgba(232,234,240,.38);
  --danger:   #f13560;
  --r:        8px;
  --mono:     'Azeret Mono', monospace;
  --display:  'Syne', sans-serif;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { font-size: 16px; scroll-behavior: smooth; }

body {
  font-family: var(--display);
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-start;
  padding: 4rem 1.5rem;
  overflow-y: auto;
  /* Grid de fundo */
  background-image:
    linear-gradient(var(--grid) 1px, transparent 1px),
    linear-gradient(90deg, var(--grid) 1px, transparent 1px);
  background-size: 40px 40px;
}

/* ── Hero ───────────────────────────────────── */
.hero { text-align: center; max-width: 560px; animation: fadeUp .6s ease both; }

.logo-wrap {
  display: inline-flex;
  align-items: center;
  gap: .6rem;
  margin-bottom: 2.5rem;
}
.logo-mark {
  width: 44px; height: 44px;
  border: 1.5px solid var(--accent);
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: 1.4rem;
  box-shadow: 0 0 20px rgba(200,241,53,.2);
}
.logo-name {
  font-size: 1rem;
  font-weight: 700;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: var(--accent);
}

h1 {
  font-size: clamp(2.2rem, 6vw, 3.6rem);
  font-weight: 800;
  line-height: 1.05;
  letter-spacing: -.03em;
  margin-bottom: 1rem;
}
h1 span { color: var(--accent); }

.tagline {
  font-family: var(--mono);
  font-size: .8rem;
  color: var(--muted);
  letter-spacing: .04em;
  margin-bottom: 3rem;
  line-height: 1.7;
}

/* ── Cards de escolha ───────────────────────── */
.choices {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  width: 100%;
  max-width: 500px;
  margin: 0 auto;
}

.choice {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: .6rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 1.6rem 1.4rem;
  text-decoration: none;
  color: var(--text);
  transition: border-color .2s, transform .2s, box-shadow .2s;
  position: relative;
  overflow: hidden;
}
.choice::before {
  content: '';
  position: absolute;
  inset: 0;
  opacity: 0;
  transition: opacity .2s;
}
.choice.send::before   { background: radial-gradient(circle at 0% 100%, rgba(200,241,53,.08), transparent 60%); }
.choice.recv::before   { background: radial-gradient(circle at 100% 0%, rgba(53,241,200,.08), transparent 60%); }
.choice:hover { border-color: rgba(255,255,255,.18); transform: translateY(-3px); box-shadow: 0 16px 40px rgba(0,0,0,.4); }
.choice:hover::before { opacity: 1; }

.choice-icon {
  font-size: 1.6rem;
  line-height: 1;
}
.choice-label {
  font-size: 1.1rem;
  font-weight: 700;
  letter-spacing: -.02em;
}
.choice-sub {
  font-family: var(--mono);
  font-size: .7rem;
  color: var(--muted);
}
.choice-arrow {
  position: absolute;
  top: 1.4rem;
  right: 1.4rem;
  font-size: .9rem;
  color: var(--muted);
  transition: color .2s, transform .2s;
}
.choice:hover .choice-arrow { color: var(--accent); transform: translate(2px,-2px); }
.choice.send .choice-label { color: var(--accent); }
.choice.recv .choice-label { color: var(--accent2); }

/* ── Badges ─────────────────────────────────── */
.badges {
  display: flex;
  gap: .5rem;
  flex-wrap: wrap;
  justify-content: center;
  margin-top: 2.5rem;
}
.badge {
  font-family: var(--mono);
  font-size: .62rem;
  letter-spacing: .05em;
  padding: .25rem .6rem;
  border-radius: 4px;
  border: 1px solid var(--border);
  color: var(--muted);
}

@keyframes fadeUp {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>

<div class="hero">
  <div class="logo-wrap">
    <div class="logo-mark">🔒</div>
    <span class="logo-name">Shamir Vault</span>
  </div>

  <h1>Mensagens que <span>ninguém</span> pode ler sozinho</h1>

  <p class="tagline">
    AES-256-GCM · Shamir's Secret Sharing · 4 servidores · threshold=3<br>
    Uma chave derivada de 4 senhas. Dividida. Distribuída. Irrecuperável sem o conjunto.
  </p>

  <div class="choices">
    <a href="send.php" class="choice send">
      <span class="choice-icon">📨</span>
      <span class="choice-label">Enviar</span>
      <span class="choice-sub">Criptografar e armazenar uma mensagem</span>
      <span class="choice-arrow">↗</span>
    </a>
    <a href="retrieve.php" class="choice recv">
      <span class="choice-icon">🔓</span>
      <span class="choice-label">Recuperar</span>
      <span class="choice-sub">Descriptografar com ID e senhas</span>
      <span class="choice-arrow">↗</span>
    </a>
  </div>

  <div class="badges">
    <span class="badge">AES-256-GCM</span>
    <span class="badge">PBKDF2-SHA256</span>
    <span class="badge">Shamir GF(2⁸)</span>
    <span class="badge">n=4 / k=3</span>
    <span class="badge">CSRF</span>
    <span class="badge">Prepared Statements</span>
  </div>
</div>

</body>
</html>