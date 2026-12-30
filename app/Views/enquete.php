<?php
$estado=$poll['estado'];
$rotulo=['inativa'=>'Não iniciada','aberta'=>'Votação aberta','encerrada'=>'Votação encerrada','publicada'=>'Resultado publicado'][$estado];
$total=$poll['restaurante']+$poll['churrasco'];
?>
<section id="enquete" class="card poll">
<p class="tag"><?= $rotulo ?></p>
<h2>Confraternização</h2>
<?php if ($pollNotice): ?><p role="status"><?= escape($pollNotice) ?></p><?php endif ?>
<?php if ($pollError): ?><p role="alert"><?= escape($pollError) ?></p><?php endif ?>
<?php if ($admin): ?>
<form action="<?= $home ?>index.php?acao=admin#enquete" method="post">
<?php require __DIR__.'/campos.php' ?>
<?php if ($estado==='inativa' || $estado==='encerrada'): ?>
<button class="button" name="acao" value="abrir_enquete"><?= $estado==='inativa'?'Abrir votação':'Reabrir mantendo os votos' ?></button>
<?php endif ?>
<?php if ($estado==='aberta'): ?>
<button class="button" name="acao" value="encerrar_enquete">Encerrar votação</button>
<?php elseif ($estado==='encerrada'): ?>
<button class="button" name="acao" value="publicar_enquete">Publicar resultado no site</button>
<?php elseif ($estado==='publicada'): ?>
<button class="button" name="acao" value="ocultar_enquete">Ocultar resultado do site</button>
<?php endif ?>
</form>
<?php if ($estado==='aberta'): $convites=$enquete->convites(); ?>
<details><summary>Códigos individuais dos confirmados</summary>
<p>Entregue o código em particular. Ele aparece uma vez. Gerar outro invalida o anterior. Cada inscrição confirmada pode votar uma única vez.</p>
<?php if (!$lists['confirmada']): ?><p>Aguardando participantes confirmados.</p><?php endif ?>
<?php foreach ($lists['confirmada'] as $id=>$player): ?>
<div class="entry">
<strong>#<?= $id ?> · <?= escape($player['apelido']) ?></strong>
<?php if (!empty($convites[$id])): ?><span>Já votou</span>
<?php else: ?>
<form method="post" action="<?= $home ?>index.php?acao=admin#enquete">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="registro" value="<?= $id ?>">
<button class="button" name="acao" value="convite"><?= isset($convites[$id])?'Substituir código':'Gerar código' ?></button>
</form>
<?php endif ?>
</div>
<?php endforeach ?>
</details>
<?php endif ?>
<?php elseif ($estado==='aberta'): ?>
<form action="<?= $home ?>index.php?acao=site#enquete" method="post">
<?php require __DIR__.'/campos.php' ?>
<fieldset>
<legend>Como você prefere almoçar no dia do torneio?</legend>
<?php foreach (Enquete::OPCOES as $key=>$label): ?>
<label class="accept"><input type="radio" name="opcao" value="<?= $key ?>" required> <?= escape($label) ?></label>
<?php endforeach ?>
</fieldset>
<label>Código individual<input name="codigo" required autocomplete="off" spellcheck="false" maxlength="32"></label>
<small>Peça o código à organização. Cada inscrição confirmada tem direito a um voto, sem alteração após o envio.</small>
<button class="button" name="acao" value="votar">Confirmar meu voto</button>
</form>
<?php endif ?>
<?php if ($admin || $estado==='publicada'): ?>
<h3><?= $total ?> <?= $total===1?'voto registrado':'votos registrados' ?></h3>
<?php foreach (Enquete::resumo($poll) as [$label,$count,$pct]): ?>
<div class="tally"><span><?= escape($label) ?></span><strong><?= $count ?> · <?= $pct ?></strong></div>
<progress aria-label="<?= escape($label) ?>" value="<?= $count ?>" max="<?= max(1,$total) ?>"></progress>
<?php endforeach ?>
<?php endif ?>
</section>