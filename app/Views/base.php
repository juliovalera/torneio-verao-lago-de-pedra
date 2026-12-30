<?php
$home = BASE_PATH . '/';
$links = ['torneio'=>'O torneio', 'inscricoes'=>'Inscrições', 'regulamento'=>'Regulamento'];
if (!empty($published) && $route === '/') $links['grupos']='Grupos';
if (!empty($agenda) && $route === '/') $links['jogos']='Jogos';
if ($route==='/' && $poll['estado']!=='inativa') $links['enquete']='Enquete';
$heading = $route === '/login' ? ($recuperando?'Recuperar acesso':'Acesso administrativo') : 'Painel da organização';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#061a36">
<title><?= $route === '/' ? '' : $heading . ' · ' ?><?= escape($event['nome'] ?? TITLE) ?></title>
<link rel="icon" href="<?= $home ?>index.php?recurso=escudo">
<link rel="stylesheet" href="<?= $home ?>index.php?recurso=estilo">
<script src="<?= BASE_PATH ?>/index.php?recurso=letras"></script>
</head>
<body>
<a class="skip" href="#conteudo">Pular para o conteúdo</a>
<?php require __DIR__.'/letras.php' ?>
<header>
<div class="wrap bar">
<a class="brand" href="<?= $home ?>"><img src="<?= $home ?>index.php?recurso=escudo" alt="" width="48" height="48">
<span>Lago de Pedra<small>Futebol de botão</small></span></a>
<nav aria-label="Principal">
<?php foreach ($links as $id=>$label): ?>
<a href="<?= $home ?>#<?= $id ?>"><?= $label ?></a>
<?php endforeach ?>
</nav>
<?php if ($route==='/admin'): ?>
<a class="bell" href="#avisos" aria-label="Notificações · <?= $resumoAvisos['total'] ?> pedidos em aberto">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 17h16l-2-3V9a6 6 0 0 0-12 0v5zM10 20q2 3 4 0M12 1v2"/></svg>
<b><?= $resumoAvisos['total'] ?></b></a>
<?php endif ?>
<a class="access" href="<?= $home ?>admin">
<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
Organização</a>
</div>
</header>
<main id="conteudo">
<?php require __DIR__ . match ($route) { '/' => '/home.php', '/admin' => '/painel.php', default => '/admin.php' }; ?>
</main>
<footer>
<div class="wrap">
<span><?= escape($event['nome'] ?? TITLE) ?>
<small class="version">Sistema de Gestão de Torneios · Versão <?= APP_VERSION ?></small></span>
<a class="fonte-publica" href="<?= REPOSITORIO_PUBLICO ?>" target="_blank" rel="noopener noreferrer" aria-label="Código-fonte no GitHub (abre em nova aba)">
<svg aria-hidden="true" viewBox="0 0 24 24"><path d="m7 6-6 6 6 6M17 6l6 6-6 6M14 3l-4 18"/></svg>
<span>Código-fonte no GitHub <span aria-hidden="true">↗</span></span></a>
<a href="#conteudo">Voltar ao topo ↑</a>
</div>
</footer>
</body>
</html>