<?php
$pendencia='';
try {
    $pares=MataMata::proxima($published,$matches,$chaves);
} catch (DomainException $e) {
    $pendencia=$e->getMessage();
    $pares=[];
}
?>
<section id="mata-mata">
<p class="tag">Fase eliminatória</p>
<h2>Mata-mata</h2>
<?php if ($agenda['homologada']): ?>
<section class="podio">
<h3>Classificação final · Troféus</h3>
<ol><?php foreach (MataMata::podio($chaves) as $atleta): ?>
<li><?= escape($nomes[$atleta]) ?></li>
<?php endforeach ?></ol>
</section>
<?php endif ?>
<div class="bracket">
<?php foreach (MataMata::FASES as $fase=>$titulo): ?>
<section><h3><?= $titulo ?></h3>
<?php for ($n=$fase;$n<=($fase===5?8:$fase+1);$n++): ?>
<article>
<strong><?= MataMata::titulo($n) ?></strong>
<?php if (isset($chaves[$n])): $m=$chaves[$n]; ?>
<small <?= $m['ga']===null || ($m['ga']===$m['gb'] && $m['pa']===$m['pb'])?'data-proximo="'.(int)$m['horario'].'"':'' ?>><?= date('H:i',$m['horario']) ?> · Campo <?= $m['campo'] ?></small>
<?php foreach (['a','b'] as $lado): ?>
<div class="team"><span><?= escape($nomes[$m[$lado]]) ?></span><b><?= $m['g'.$lado]??'–' ?></b></div>
<?php endforeach ?>
<?php if ($m['pa']!==null): ?><small>Prorrogação · <?= $m['pa'] ?> × <?= $m['pb'] ?></small>
<?php elseif ($m['ga']!==null && $m['ga']===$m['gb']): ?><small>Aguardando prorrogação</small><?php endif ?>
<?php if ($admin && !$agenda['homologada'] && $fase===MataMata::fase(max(array_keys($chaves)))): ?>
<details><summary><?= $m['ga']===null?'Lançar placar':'Editar placar' ?></summary>
<form method="post" action="<?= $home ?>index.php?acao=admin">
<?php require __DIR__.'/controle.php' ?>
<input type="hidden" name="partida" value="<?= $n ?>">
<?php foreach (['g'=>'Tempo normal','p'=>'Prorrogação · 2 × 5 min'] as $prefix=>$label): ?>
<strong><?= $label ?></strong>
<?php foreach (['a','b'] as $lado): ?>
<label><?= escape($nomes[$m[$lado]]) ?><input type="number" min="0" max="999" <?= $prefix==='g'?'required':'' ?> name="<?= $prefix.$lado ?>" value="<?= $m[$prefix.$lado]??'' ?>"></label>
<?php endforeach ?>
<?php endforeach ?>
<small>Em caso de empate, informe somente os gols adicionais na prorrogação.</small>
<button class="button" name="acao" value="eliminatoria">Salvar placar</button>
</form></details>
<?php endif ?>
<?php else: ?>
<small><?= [5=>'1º G01 × 2º G03',6=>'1º G03 × 2º G01',7=>'1º G02 × 2º G04',8=>'1º G04 × 2º G02',9=>'Vencedores 05 × 07',10=>'Vencedores 06 × 08',11=>'Perdedores 09 × 10',12=>'Vencedores 09 × 10'][$n] ?></small>
<?php endif ?>
</article>
<?php endfor ?>
</section>
<?php endforeach ?>
</div>
<?php if ($pendencia): ?><p><?= escape($pendencia) ?></p>
<?php elseif ($admin && !$agenda['homologada']): ?>
<form class="card" method="post" action="<?= $home ?>index.php?acao=admin">
<?php require __DIR__.'/controle.php' ?>
<?php if ($pares): $fase=array_key_first($pares); ?>
<h3>Prévia · <?= MataMata::FASES[$fase] ?></h3>
<?php foreach ($pares as $n=>[$a,$b]): ?>
<div><?= MataMata::titulo($n) ?> · <?= escape($nomes[$a]) ?> × <?= escape($nomes[$b]) ?></div>
<?php endforeach ?>
<input type="hidden" name="fase" value="<?= $fase ?>">
<label class="accept"><input type="checkbox" name="formato" value="unico" required> Confirmo estes confrontos em jogo único e o encerramento da fase anterior. Os placares anteriores serão bloqueados.</label>
<button class="button" name="acao" value="avancar">Publicar e agendar <?= escape(MataMata::FASES[$fase]) ?></button>
<?php else: ?>
<h3>Prévia da premiação</h3>
<ol><?php foreach (MataMata::podio($chaves) as $atleta): ?><li><?= escape($nomes[$atleta]) ?></li><?php endforeach ?></ol>
<button class="button" name="acao" value="homologar">Homologar os quatro primeiros e bloquear resultados</button>
<?php endif ?>
</form>
<?php endif ?>
</section>