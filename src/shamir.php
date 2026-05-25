<?php
/**
 * src/shamir.php — Shamir's Secret Sharing sobre GF(2^8)
 * Mesmo núcleo do projeto anterior, reutilizado aqui.
 */
declare(strict_types=1);

namespace Shamir;

function gfMul(int $a, int $b): int
{
    $p = 0;
    for ($i = 0; $i < 8; $i++) {
        if ($b & 1) $p ^= $a;
        $carry = $a & 0x80;
        $a = ($a << 1) & 0xFF;
        if ($carry) $a ^= 0x1B;
        $b >>= 1;
    }
    return $p & 0xFF;
}

function gfPow(int $base, int $exp): int
{
    $result = 1; $base &= 0xFF;
    while ($exp > 0) {
        if ($exp & 1) $result = gfMul($result, $base);
        $base = gfMul($base, $base);
        $exp >>= 1;
    }
    return $result;
}

function gfInv(int $a): int
{
    if ($a === 0) throw new \DivisionByZeroError('Inverso de 0 indefinido em GF(2^8).');
    return gfPow($a, 254);
}

function polyEval(array $coefficients, int $x): int
{
    $result = 0;
    for ($i = count($coefficients) - 1; $i >= 0; $i--)
        $result = $coefficients[$i] ^ gfMul($result, $x);
    return $result;
}

function lagrangeInterpolate(array $xValues, array $yValues): int
{
    $k = count($xValues); $secret = 0;
    for ($i = 0; $i < $k; $i++) {
        $num = 1; $den = 1;
        for ($j = 0; $j < $k; $j++) {
            if ($i === $j) continue;
            $num = gfMul($num, $xValues[$j]);
            $den = gfMul($den, $xValues[$i] ^ $xValues[$j]);
        }
        $secret ^= gfMul($yValues[$i], gfMul($num, gfInv($den)));
    }
    return $secret & 0xFF;
}

/**
 * Divide um segredo binário em $n shares com threshold $k.
 * Cada share começa com 1 byte de índice x aleatório.
 *
 * @return array<int, string>  [1..n => bytes_do_share]
 */
function split(string $secret, int $n, int $k): array
{
    if ($k < 2 || $k > $n || $n > 255)
        throw new \InvalidArgumentException("Parâmetros inválidos: n=$n, k=$k");

    $secretBytes = array_values(unpack('C*', $secret));
    $len         = count($secretBytes);

    // Gera coordenadas x únicas e aleatórias
    $xCoords = [];
    while (count($xCoords) < $n) {
        $c = ord(random_bytes(1));
        if ($c !== 0 && !in_array($c, $xCoords, true)) $xCoords[] = $c;
    }

    $shares = array_fill(1, $n, '');
    for ($b = 0; $b < $len; $b++) {
        $coeffs = [$secretBytes[$b]];
        for ($d = 1; $d < $k; $d++) $coeffs[] = ord(random_bytes(1));
        for ($s = 0; $s < $n; $s++)
            $shares[$s + 1] .= chr(polyEval($coeffs, $xCoords[$s]));
    }

    $result = [];
    for ($i = 0; $i < $n; $i++)
        $result[$i + 1] = chr($xCoords[$i]) . $shares[$i + 1];

    return $result;
}

/**
 * Reconstrói o segredo a partir de >= $k shares.
 *
 * @param string[] $shares  Array de shares (cada um com x no byte 0)
 */
function combine(array $shares): string
{
    if (count($shares) < 2)
        throw new \InvalidArgumentException('São necessários pelo menos 2 shares.');

    $xValues = []; $shareBytes = [];
    foreach (array_values($shares) as $share) {
        if (strlen($share) < 2) throw new \InvalidArgumentException('Share inválido.');
        $xValues[]    = ord($share[0]);
        $shareBytes[] = array_values(unpack('C*', substr($share, 1)));
    }

    $len = count($shareBytes[0]); $secret = '';
    for ($b = 0; $b < $len; $b++)
        $secret .= chr(lagrangeInterpolate($xValues, array_column($shareBytes, $b)));

    return $secret;
}
