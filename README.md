# ShamirVault — Mensagens Criptografadas Distribuídas

## Como funciona

### Envio
1. Usuário digita a mensagem e **4 senhas** (uma por servidor)
2. Cada senha passa por **Argon2id** → gera uma chave de 256 bits
3. As 4 chaves são combinadas em XOR → **chave mestra**
4. A mensagem é criptografada com **AES-256-GCM**
5. O ciphertext é dividido em **4 shares** via Shamir's Secret Sharing (threshold 3)
6. Cada share vai para um banco diferente
7. O usuário recebe o **ID da mensagem** (12 caracteres)

### Recuperação
1. Usuário informa o **ID** e as **4 senhas**
2. Sistema coleta shares dos bancos disponíveis (mínimo 3)
3. **Reconstrói** o ciphertext via interpolação de Lagrange
4. **Deriva** a mesma chave mestra pelas mesmas senhas
5. **Descriptografa** com AES-256-GCM → mensagem original

---

## Pré-requisitos

- XAMPP (PHP 8.1+ com extensões `pdo_mysql`, `openssl`, `sodium`)
- MySQL 5.7+

---

## Setup no XAMPP

### 1. Copiar para htdocs
```
C:\xampp\htdocs\shamir-msg\
```

### 2. Criar o .env
```bash
cp .env.example .env
```
Edite `.env` com suas credenciais. Com XAMPP padrão (sem senha):
```env
DB1_PASS=
DB2_PASS=
DB3_PASS=
DB4_PASS=
```

### 3. Criar os bancos
No phpMyAdmin, execute o arquivo `sql/schema.sql` completo.

Ou pelo terminal:
```bash
mysql -u root < sql/schema.sql
```

### 4. Acessar
```
http://localhost/shamir-msg/          ← landing page
http://localhost/shamir-msg/send.php     ← enviar mensagem
http://localhost/shamir-msg/retrieve.php ← recuperar mensagem
```

---

## Estrutura

```
shamir-msg/
├── .env
├── .env.example
├── config.php          ← sessão + .env + 4 conexões PDO
├── index.php           ← landing page com status dos servidores
├── send.php            ← envio de mensagem
├── retrieve.php        ← recuperação de mensagem
├── src/
│   ├── shamir.php      ← Shamir's Secret Sharing em GF(2⁸)
│   └── vault.php       ← criptografia, shares, ID, CSRF
└── sql/
    └── schema.sql      ← 4 bancos e tabelas
```

---

## Segurança

| Camada | Detalhe |
|--------|---------|
| **AES-256-GCM** | Criptografia autenticada — detecta adulteração |
| **Argon2id** | Derivação de chave resistente a brute-force |
| **XOR das 4 chaves** | Todas as senhas são obrigatórias para a chave mestra |
| **Shamir (3/4)** | 1 banco offline não compromete o sistema |
| **GCM tag** | Se qualquer share for corrompido, descriptografia falha |
| **IV aleatório** | Cada mensagem tem IV único — nunca reutilizado |
| **CSRF token** | Protege formulários POST |
| **sodium_memzero** | Chave mestra apagada da memória após uso |

---

## O que acontece se um servidor ficar offline?

- **Envio**: precisa de mínimo 3 bancos online
- **Recuperação**: precisa de mínimo 3 bancos online (qualquer combinação)
- 1 servidor offline → sistema funciona normalmente
- 2 ou mais offline → operação bloqueada com mensagem de erro clara
