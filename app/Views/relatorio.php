<?php
$base=BASE_PATH.'/admin?evento='.$event['id'];
$titulo=Relatorios::TIPOS[$tipo];
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= escape($titulo.' · '.$event['nome']) ?></title>
<link rel="stylesheet" href="<?= BASE_PATH ?>/index.php?recurso=estilo">
<script defer src="<?= BASE_PATH ?>/index.php?recurso=relatorio"></script>
<script src="<?= BASE_PATH ?>/index.php?recurso=letras"></script>
</head>
<body>
<?php require __DIR__.'/letras.php' ?>
<main class="wrap report">
<div class="tools">
<a href="<?= $base ?>#relatorios">← Painel</a>
<button type="button" class="button" id="print">Imprimir</button>
<a class="button" href="<?= $base ?>&amp;relatorio=<?= $tipo ?>&amp;formato=csv">Baixar CSV</a>
</div>
<p class="tag"><?= escape($event['nome']) ?></p>
<h1><?= escape($titulo) ?></h1>
<p>Emitido em <?= date('d/m/Y H:i') ?> · Horário de Brasília</p>
<?php if ($tipo==='jogos' && isset($agenda['almoco'])): ?>
<p>Almoço às <?= date('H:i',$agenda['almoco']) ?> · Retorno às <?= date('H:i',$agenda['retorno']) ?></p>
<?php elseif ($tipo==='enquete'): ?>
<p>Situação da votação · <?= escape($poll['estado']) ?></p>
<?php endif ?>
<?php if (!$rows): ?><p>Ainda não há registros nesta competição.</p>
<?php else: ?>
<div class="standings" tabindex="0" role="region" aria-label="<?= escape($titulo) ?>">
<table>
<thead><tr><?php foreach ($cols as $col): ?><th><?= escape($col) ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr><?php foreach ($row as $value): ?><td><?= escape((string)$value) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</tbody></table>
</div>
<?php endif ?>
</main>
<div class="wrap"><small class="version">Sistema de Gestão de Torneios · Versão <?= APP_VERSION ?></small></div>
</body>
</html>