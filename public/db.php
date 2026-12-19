<?php
declare(strict_types=1);

const COZINHAS = ['lanches', 'pizza', 'japonesa', 'marmitas', 'outros'];
const PLANOS = ['basico' => 'Básico', 'completo' => 'Completo'];
const UFS = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = getenv('DATA_DIR') ?: __DIR__ . '/../data';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $pdo = new PDO('sqlite:' . $dir . '/cadastros.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS cadastros (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        restaurante TEXT NOT NULL,
        responsavel TEXT NOT NULL,
        whatsapp TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        cidade_uf TEXT NOT NULL,
        cozinha TEXT,
        plano TEXT NOT NULL,
        criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS tentativas (
        ip TEXT NOT NULL,
        quando INTEGER NOT NULL
    )');
    return $pdo;
}

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Valida os dados do cadastro. Devolve [dados limpos, erros por campo]. */
function validar(array $in): array
{
    $e = [];
    $restaurante = trim((string)($in['restaurante'] ?? ''));
    $responsavel = trim((string)($in['responsavel'] ?? ''));
    $zap = preg_replace('/\D/', '', (string)($in['whatsapp'] ?? ''));
    $email = mb_strtolower(trim((string)($in['email'] ?? '')));
    $cidade = trim((string)($in['cidade_uf'] ?? ''));
    $cozinha = trim((string)($in['cozinha'] ?? ''));
    $plano = trim((string)($in['plano'] ?? ''));

    if (mb_strlen($restaurante) < 2 || mb_strlen($restaurante) > 100) $e['restaurante'] = 'Informe o nome do restaurante (2 a 100 caracteres).';
    if (mb_strlen($responsavel) < 2 || mb_strlen($responsavel) > 100) $e['responsavel'] = 'Informe o nome do responsável (2 a 100 caracteres).';

    $ddd = (int)substr($zap, 0, 2);
    $zapOk = in_array(strlen($zap), [10, 11], true) && $ddd >= 11 && $ddd <= 99
        && (strlen($zap) === 10 || $zap[2] === '9');
    if (!$zapOk) $e['whatsapp'] = 'WhatsApp inválido. Use DDD + número, ex.: (75) 99999-0000.';

    if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $e['email'] = 'Informe um e-mail válido.';

    if (!preg_match('~^(.{2,80})\s*/\s*([A-Za-z]{2})$~u', $cidade, $m) || !in_array(strtoupper($m[2]), UFS, true)) {
        $e['cidade_uf'] = 'Use o formato Cidade/UF, ex.: Salvador/BA.';
    } else {
        $cidade = trim($m[1]) . '/' . strtoupper($m[2]);
    }

    if ($cozinha !== '' && !in_array($cozinha, COZINHAS, true)) $e['cozinha'] = 'Escolha um tipo da lista.';
    if (!isset(PLANOS[$plano])) $e['plano'] = 'Escolha o plano de interesse.';

    return [[
        'restaurante' => $restaurante, 'responsavel' => $responsavel, 'whatsapp' => $zap,
        'email' => $email, 'cidade_uf' => $cidade, 'cozinha' => $cozinha ?: null, 'plano' => $plano,
    ], $e];
}
