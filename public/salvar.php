<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

function resp(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') resp(405, ['ok' => false, 'erro' => 'Método não permitido.']);

// CSRF
$tok = (string)($_POST['csrf'] ?? '');
if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $tok)) {
    resp(403, ['ok' => false, 'erro' => 'Sessão expirada. Recarregue a página e tente de novo.']);
}

// Honeypot: campo escondido que gente não preenche. Responde "sucesso" para o robô não aprender.
if (trim((string)($_POST['site'] ?? '')) !== '') resp(200, ['ok' => true]);

$pdo = db();

// Limite de tentativas: 5 por IP a cada 10 minutos.
$ip = $_SERVER['REMOTE_ADDR'] ?? 'desconhecido';
// Atrás de proxy (Render, Railway) o REMOTE_ADDR é o do proxy. Só confie no cabeçalho se TRUST_PROXY=1.
if (getenv('TRUST_PROXY') === '1' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
}
$agora = time();
$pdo->prepare('DELETE FROM tentativas WHERE quando < ?')->execute([$agora - 600]);
$q = $pdo->prepare('SELECT COUNT(*) FROM tentativas WHERE ip = ?');
$q->execute([$ip]);
if ((int)$q->fetchColumn() >= 5) resp(429, ['ok' => false, 'erro' => 'Muitas tentativas. Aguarde alguns minutos.']);
$pdo->prepare('INSERT INTO tentativas (ip, quando) VALUES (?, ?)')->execute([$ip, $agora]);

[$d, $erros] = validar($_POST);
if ($erros) resp(422, ['ok' => false, 'erros' => $erros]);

try {
    $pdo->prepare('INSERT INTO cadastros (restaurante, responsavel, whatsapp, email, cidade_uf, cozinha, plano)
                   VALUES (:restaurante, :responsavel, :whatsapp, :email, :cidade_uf, :cozinha, :plano)')
        ->execute($d);
} catch (PDOException $ex) {
    // 19 = violação de constraint (e-mail duplicado)
    if (($ex->errorInfo[1] ?? 0) === 19) {
        resp(409, ['ok' => false, 'erros' => ['email' => 'Este e-mail já está cadastrado.']]);
    }
    error_log($ex->getMessage());
    resp(500, ['ok' => false, 'erro' => 'Não foi possível salvar agora. Tente novamente.']);
}

resp(201, ['ok' => true]);
