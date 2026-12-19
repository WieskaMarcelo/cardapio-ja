<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Robots-Tag: noindex, nofollow');

$senha = getenv('ADMIN_PASSWORD') ?: '';
if ($senha === '') {
    http_response_code(503);
    exit('Admin desativado: defina a variável de ambiente ADMIN_PASSWORD.');
}

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $erro = 'Sessão expirada. Tente de novo.';
    } elseif (isset($_POST['sair'])) {
        $_SESSION = [];
        session_destroy();
        header('Location: admin.php');
        exit;
    } else {
        // Freio simples contra tentativa de adivinhar a senha
        $_SESSION['falhas'] = $_SESSION['falhas'] ?? 0;
        if ($_SESSION['falhas'] >= 5) {
            $erro = 'Muitas tentativas. Feche o navegador e tente mais tarde.';
        } elseif (hash_equals($senha, (string)($_POST['senha'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['falhas'] = 0;
            header('Location: admin.php');
            exit;
        } else {
            $_SESSION['falhas']++;
            $erro = 'Senha incorreta.';
        }
    }
}

if (empty($_SESSION['admin'])): ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin — Cardápio Já</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="admin"><main class="login">
  <h1>Área restrita</h1>
  <?php if ($erro): ?><p class="erro-geral" role="alert"><?= h($erro) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <label>Senha <input type="password" name="senha" required autofocus></label>
    <button class="btn" type="submit">Entrar</button>
  </form>
</main></body></html>
<?php exit; endif;

$busca = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT * FROM cadastros';
$args = [];
if ($busca !== '') {
    // escapa % e _ para a busca ser literal
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $busca) . '%';
    $sql .= " WHERE restaurante LIKE :q ESCAPE '\\' OR responsavel LIKE :q ESCAPE '\\' OR cidade_uf LIKE :q ESCAPE '\\'";
    $args[':q'] = $like;
}
$sql .= ' ORDER BY criado_em DESC, id DESC';
$st = db()->prepare($sql);
$st->execute($args);
$linhas = $st->fetchAll();

if (isset($_GET['csv'])) {
    $cel = function ($v): string {
        $s = (string)$v;
        if ($s !== '' && strpos("=+-@\t\r", $s[0]) !== false) $s = "'" . $s; // evita injeção de fórmula no Excel
        return '"' . str_replace('"', '""', $s) . '"';
    };
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cadastros.csv"');
    echo "\xEF\xBB\xBF" . implode(';', ['Data', 'Restaurante', 'Responsável', 'WhatsApp', 'E-mail', 'Cidade/UF', 'Cozinha', 'Plano']) . "\r\n";
    foreach ($linhas as $l) {
        echo implode(';', array_map($cel, [$l['criado_em'], $l['restaurante'], $l['responsavel'], $l['whatsapp'], $l['email'], $l['cidade_uf'], $l['cozinha'], PLANOS[$l['plano']] ?? $l['plano']])) . "\r\n";
    }
    exit;
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cadastros — Cardápio Já</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="admin"><main class="painel">
  <div class="barra">
    <h1>Cadastros (<?= count($linhas) ?>)</h1>
    <form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button class="btn btn-sm btn-outline" name="sair" value="1">Sair</button></form>
  </div>
  <form method="get" class="busca">
    <input type="search" name="q" value="<?= h($busca) ?>" placeholder="Buscar por nome ou cidade">
    <button class="btn btn-sm" type="submit">Buscar</button>
    <a class="btn btn-sm btn-outline" href="?csv=1&q=<?= h(urlencode($busca)) ?>">Baixar CSV</a>
  </form>
  <div class="tabela"><table>
    <thead><tr><th>Data</th><th>Restaurante</th><th>Responsável</th><th>WhatsApp</th><th>E-mail</th><th>Cidade/UF</th><th>Cozinha</th><th>Plano</th></tr></thead>
    <tbody>
    <?php foreach ($linhas as $l): ?>
      <tr>
        <td><?= h($l['criado_em']) ?></td><td><?= h($l['restaurante']) ?></td><td><?= h($l['responsavel']) ?></td>
        <td><?= h($l['whatsapp']) ?></td><td><?= h($l['email']) ?></td><td><?= h($l['cidade_uf']) ?></td>
        <td><?= h($l['cozinha'] ?? '—') ?></td><td><?= h(PLANOS[$l['plano']] ?? $l['plano']) ?></td>
      </tr>
    <?php endforeach; if (!$linhas): ?><tr><td colspan="8">Nenhum cadastro encontrado.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</main></body></html>
