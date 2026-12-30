<?php
$referencia=$urna->referencia($s);
$ensaios=$urna->ensaios($s);
$manualInvalido=$error && field('origem')==='manual' && is_array($_POST['ordem']??null);
$selecao=$manualInvalido?$_POST['ordem']:$referencia;
?>
<?php if ($previaUrna): ?>
<h2>Confira os quatro grupos</h2>
<p>Prévia privada · <?= $previaUrna['origem']==='manual'?'Reconstrução manual':'Ensaio #'.escape($previaUrna['origem']) ?>
<?= $referencia && $referencia===$previaUrna['ordem']?' · As 20 posições coincidem com a captura.':'' ?></p>
<div class="quadros">
<?php for ($g=0;$g<4;$g++): ?>
<section><h2>Grupo 0<?= $g+1 ?></h2>
<?php for ($p=0;$p<5;$p++): $id=$previaUrna['ordem'][$p*4+$g]; ?>
<p><?= escape($s['nomes'][$id]) ?> <small>#<?= $id ?></small></p>
<?php endfor ?>
</section>
<?php endfor ?>
</div>
<form class="card" action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="acao" value="urna">
<input type="hidden" name="revisao" value="<?= $s['revisao'] ?>">
<input type="hidden" name="codigo_previa" value="<?= escape($previaUrna['codigo']) ?>">
<p>Esta decisão oficializa os grupos e bloqueia alterações. A publicação é separada. Se a apresentação estiver aberta, ela passará a mostrar o resultado oficial.</p>
<label>Digite RECUPERAR para confirmar<input name="confirmacao" required autocomplete="off" spellcheck="false"></label>
<button class="button" name="passo" value="recuperar">Recuperar e oficializar</button>
<a href="<?= escape($urlUrna.'controle') ?>">Voltar sem oficializar</a>
</form>
<?php else: ?>
<details class="card" id="recuperar-urna" <?= $ensaios || $error || $referencia?'open':'' ?>>
<summary>Recuperar sorteio anterior</summary>
<p>Confira a prévia antes de oficializar. As duas opções preservam os potes salvos e não fazem novas retiradas.</p>
<h3>Histórico de ensaios completos</h3>
<?php if (!$ensaios): ?><p>Nenhum ensaio completo compatível com os confirmados e potes atuais.</p><?php endif ?>
<?php foreach ($ensaios as $numero=>$anterior): ?>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="acao" value="urna">
<input type="hidden" name="revisao" value="<?= $s['revisao'] ?>">
<input type="hidden" name="origem" value="<?= $numero ?>">
<strong>Ensaio #<?= $numero ?> · <?= $anterior['data'] ?> (Brasília)</strong>
<span>Última retirada · <?= escape($s['nomes'][$anterior['ordem'][19]]) ?> → Grupo 04</span>
<?php if ($referencia): ?><strong><?= $referencia===$anterior['ordem']?'As 20 posições coincidem com a captura.':'A composição difere da captura.' ?></strong><?php endif ?>
<button class="button" name="passo" value="prever_recuperacao">Conferir grupos do ensaio #<?= $numero ?></button>
</form>
<?php endforeach ?>
<details <?= $manualInvalido?'open':'' ?>><summary>Reconstruir grupos manualmente</summary>
<p><?= $referencia?'Sugestão preenchida com os apelidos da captura. Confira todas as posições.':'Escolha um jogador de cada pote por grupo, seguindo a imagem do sorteio.' ?></p>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="acao" value="urna">
<input type="hidden" name="revisao" value="<?= $s['revisao'] ?>">
<input type="hidden" name="origem" value="manual">
<?php foreach ($s['potes'] as $p=>$pote): ?>
<strong>Pote <?= $p+1 ?></strong>
<div class="escolher-potes">
<?php for ($g=0;$g<4;$g++): $pos=$p*4+$g; ?>
<label>Grupo 0<?= $g+1 ?><select name="ordem[<?= $pos ?>]" required>
<option value="">Escolha</option>
<?php foreach ($pote as $id): ?><option value="<?= $id ?>" <?= ($selecao[$pos]??null)==$id?'selected':'' ?>><?= escape($s['nomes'][$id]) ?> · #<?= $id ?></option><?php endforeach ?>
</select></label>
<?php endfor ?>
</div>
<?php endforeach ?>
<button class="button" name="passo" value="prever_recuperacao">Conferir reconstrução</button>
</form>
</details>
</details>
<?php endif ?>