<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cardápio Já — Cardápio digital e pedidos online para restaurantes</title>
<meta name="description" content="Receba pedidos online sem taxa por pedido. Cadastre seu restaurante no Cardápio Já.">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topo">
  <strong class="logo">Cardápio <span>Já</span></strong>
  <a class="btn btn-sm" href="#cadastro">Quero cadastrar</a>
</header>

<main>
<section class="hero">
  <h1>Seu cardápio digital e seus pedidos online, num só lugar</h1>
  <p>O Cardápio Já ajuda restaurantes, lanchonetes e pizzarias a vender mais pelo celular, sem complicação.</p>
  <a class="btn" href="#cadastro">Cadastrar meu restaurante</a>
</section>

<section class="beneficios">
  <article><h2>Sem taxa por pedido</h2><p>Você paga só a mensalidade. Todo o valor da venda fica com você.</p></article>
  <article><h2>Cardápio atualizado na hora</h2><p>Mudou o preço ou acabou um item? Atualize e o cliente já vê.</p></article>
  <article><h2>Relatório de vendas</h2><p>Veja o que mais vende, os horários de pico e o faturamento do período.</p></article>
</section>

<section class="planos" id="planos">
  <h2>Planos</h2>
  <div class="grade">
    <article class="plano">
      <h3>Básico</h3>
      <p class="preco">R$ 49<small>/mês</small></p>
      <ul><li>Cardápio digital</li><li>Pedidos online</li><li>Suporte por e-mail</li></ul>
      <a class="btn btn-outline" href="#cadastro" data-plano="basico">Quero o Básico</a>
    </article>
    <article class="plano destaque">
      <h3>Completo</h3>
      <p class="preco">R$ 99<small>/mês</small></p>
      <ul><li>Tudo do Básico</li><li>Relatório de vendas</li><li>Suporte pelo WhatsApp</li></ul>
      <a class="btn" href="#cadastro" data-plano="completo">Quero o Completo</a>
    </article>
  </div>
</section>

<section class="cadastro" id="cadastro">
  <h2>Cadastre seu restaurante</h2>
  <p>Preencha os dados e nosso time entra em contato.</p>

  <div id="sucesso" class="sucesso" role="status" hidden>
    <strong>Cadastro recebido!</strong> Entraremos em contato pelo WhatsApp em breve.
  </div>
  <p id="erro-geral" class="erro-geral" role="alert" hidden></p>

  <form id="form" method="post" action="salvar.php" novalidate>
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <div class="hp" aria-hidden="true"><label>Site <input type="text" name="site" tabindex="-1" autocomplete="off"></label></div>

    <label>Nome do restaurante *
      <input name="restaurante" required maxlength="100" autocomplete="organization">
      <span class="erro" data-erro="restaurante"></span>
    </label>
    <label>Nome do responsável *
      <input name="responsavel" required maxlength="100" autocomplete="name">
      <span class="erro" data-erro="responsavel"></span>
    </label>
    <label>WhatsApp *
      <input name="whatsapp" required inputmode="tel" placeholder="(75) 99999-0000" maxlength="15" autocomplete="tel-national">
      <span class="erro" data-erro="whatsapp"></span>
    </label>
    <label>E-mail *
      <input name="email" type="email" required maxlength="150" autocomplete="email">
      <span class="erro" data-erro="email"></span>
    </label>
    <label>Cidade/UF *
      <input name="cidade_uf" required placeholder="Salvador/BA" maxlength="85" autocomplete="address-level2">
      <span class="erro" data-erro="cidade_uf"></span>
    </label>
    <label>Tipo de cozinha
      <select name="cozinha">
        <option value="">Selecione</option>
        <?php foreach (COZINHAS as $c): ?><option value="<?= h($c) ?>"><?= h(ucfirst($c)) ?></option><?php endforeach; ?>
      </select>
      <span class="erro" data-erro="cozinha"></span>
    </label>
    <label>Plano de interesse *
      <select name="plano" required>
        <?php foreach (PLANOS as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?>
      </select>
      <span class="erro" data-erro="plano"></span>
    </label>
    <button class="btn" type="submit">Enviar cadastro</button>
    <p class="nota">Usamos seus dados só para falar sobre o Cardápio Já.</p>
  </form>
</section>
</main>

<footer><small>Cardápio Já é uma plataforma fictícia, criada para este teste.</small></footer>
<script src="assets/app.js"></script>
</body>
</html>
