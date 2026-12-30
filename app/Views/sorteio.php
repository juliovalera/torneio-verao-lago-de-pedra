<?php
$ranking=$draw->ranking();
$preview=$draw->grupos('previa');
$history=$draw->historico();
$aoVivo=(new Urna($database->pdo,$event['id']))->estado();
?>
<section class="draw" id="sorteio">
<?php if ($event['limite']===20): ?>
<div class="card">
<p class="tag">Cinco potes · quatro grupos</p>
<h2>Central de Sorteio ao Vivo</h2>
<p><?= count($ranking) ?> de 20 confirmados · <?= count($aoVivo['ordem']) ?> retiradas · <?= escape($aoVivo['modo']) ?></p>
<p>Confira os potes, ensaie e apresente o sorteio em outro monitor. Todos passam pela urna, inclusive os cabeças e vices.</p>
<a class="button" href="<?= $home ?>admin?evento=<?= $event['id'] ?>&amp;urna=controle">Abrir central</a>
</div>
<?php endif ?>
<?php if (!$aoVivo['potes']): ?>
<?php if ($event['limite']===20): ?><details class="card"><summary>Sorteio clássico · quatro cabeças fixos e CSV</summary><?php endif ?>
<p class="tag">Primeiro Turno</p>
<h2>Ranking e sorteio</h2>
<p><?= count($ranking) ?> de <?= $event['limite'] ?> participantes confirmados. Os quatro primeiros do ranking encabeçam os grupos 01 a 04, na ordem.</p>
<details class="card" <?= !$preview && !$published ? 'open' : '' ?>>
<summary>Classificação anterior</summary>
<p>Use um CSV UTF-8 com o cabeçalho <code>posicao;inscricao</code>. Exemplo: <code>3;12</code> indica que a inscrição 12 ficou em 3º. Omita ausentes e jogadores sem ranking.</p>
<?php if ($ranking): ?>
<table><thead><tr><th>Inscrição</th><th>Apelido</th><th>Posição</th></tr></thead><tbody>
<?php foreach ($ranking as $id=>$player): ?>
<tr><td><?= $id ?></td><td><?= escape($player['apelido']) ?></td><td><?= $player['posicao'] ?? '—' ?></td></tr>
<?php endforeach ?>
</tbody></table>
<form action="<?= $home ?>index.php?acao=admin" method="post" enctype="multipart/form-data">
<?php require __DIR__.'/campos.php' ?>
<label>Substituir ranking e descartar prévia<input type="file" name="ranking" accept=".csv" required></label>
<button class="button" name="acao" value="ranking">Importar CSV</button>
</form>
<?php endif ?>
</details>
<?php if (count($ranking)===$event['limite']): ?>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<button class="button" name="acao" value="sortear"><?= $preview ? 'Sortear novamente e substituir prévia' : 'Sortear por potes' ?></button>
</form>
<?php endif ?>
<?php if ($preview): ?>
<h3>Prévia privada · versão <?= $preview[1][1]['id'] ?></h3>
<?php $groups=$preview; require __DIR__.'/grupos.php' ?>
<details class="card"><summary>Ajustar grupos manualmente</summary>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="versao" value="<?= $preview[1][1]['id'] ?>">
<?php for ($pot=2;$pot<=count($preview[1]);$pot++): ?>
<fieldset><legend>Pote <?= $pot ?></legend>
<?php foreach ($preview as $number=>$players): $player=$players[$pot]; ?>
<label><?= escape($player['apelido']) ?> · #<?= $player['inscricao_id'] ?>
<select name="grupo[<?= $player['inscricao_id'] ?>]">
<?php for ($g=1;$g<=4;$g++): ?><option value="<?= $g ?>" <?= $number===$g ? 'selected' : '' ?>>Grupo 0<?= $g ?></option><?php endfor ?>
</select></label>
<?php endforeach ?>
</fieldset>
<?php endfor ?>
<button class="button" name="acao" value="ajustar">Salvar nova prévia</button>
</form></details>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="versao" value="<?= $preview[1][1]['id'] ?>">
<button class="button" name="acao" value="publicar">Confirmar e publicar a prévia salva</button>
</form>
<?php endif ?>
<?php if ($event['limite']===20): ?></details><?php endif ?>
<?php endif ?>
<?php if ($published): ?>
<h3>Grupos publicados</h3>
<p>Alterar o limite de vagas ou cancelar um confirmado arquiva os grupos e os retira do site.</p>
<?php $groups=$published; require __DIR__.'/grupos.php' ?>
<?php endif ?>
<?php if ($history): ?>
<details class="card"><summary>Histórico dos sorteios (<?= count($history) ?>)</summary>
<?php foreach ($history as $version): ?>
<p>#<?= $version['id'] ?> · <?= escape($version['metodo']) ?> · <?= date('d/m/Y H:i',strtotime($version['criado_em'].' UTC')) ?> · <?= ['arquivo'=>'Arquivado','previa'=>'Prévia','publicado'=>'Publicado'][$version['estado']] ?></p>
<?php endforeach ?>
</details>
<?php endif ?>
</section>