<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalação · Lago de Pedra</title>
<link rel="stylesheet" href="<?= BASE_PATH ?>/index.php?recurso=estilo">
<script src="<?= BASE_PATH ?>/index.php?recurso=letras"></script>
</head>
<body>
<?php require __DIR__.'/letras.php' ?>
<main class="hero">
<div class="wrap split auth">
<div class="crest"><img src="<?= BASE_PATH ?>/index.php?recurso=escudo" alt="Torneio de Verão do Lago de Pedra"></div>
<section class="card">
<p class="tag">Lago de Pedra</p>
<h1>Primeira instalação</h1>
<?php if ($error): ?><p role="alert"><?= escape($error) ?></p><?php endif ?>
<?php if ($pronto): ?>
<p>No Gerenciador de Arquivos do cPanel, entre na pasta <strong>lagodepedra-private</strong>, na pasta inicial da conta, fora da pasta do domínio. Abra <strong>codigo-instalacao.txt</strong> e copie o código. Não compartilhe esse arquivo.</p>
<form method="post" action="<?= BASE_PATH ?>/index.php?acao=instalar">
<input type="hidden" name="csrf" value="<?= escape($_SESSION['instalacao']) ?>">
<label>Código de instalação<input name="codigo" required autocomplete="off" spellcheck="false" maxlength="64"></label>
<label>Usuário administrador<input required name="login" autocomplete="username" minlength="3" maxlength="48" pattern="[A-Za-z0-9._\-]{3,48}"></label>
<small>Use letras sem acentos, números, ponto, hífen ou sublinhado.</small>
<label>Senha de 12 a 72 bytes<input required type="password" name="senha" autocomplete="new-password" minlength="12" maxlength="72"></label>
<label>Repita a senha<input required type="password" name="confirmacao" autocomplete="new-password" minlength="12" maxlength="72"></label>
<button class="button">Criar banco e administrador</button>
</form>
<p>Após a instalação, entre com o usuário e a senha escolhidos.</p>
<?php endif ?>
</section></div></main><footer><div class="wrap"><small class="version">Sistema de Gestão de Torneios · Versão <?= APP_VERSION ?></small></div></footer></body></html>