<?php
$versao=$published[1][1]['id'];
$nomes=[];
foreach ($published as $players) foreach ($players as $p) $nomes[$p['inscricao_id']]=$p['apelido'];
$done=count(array_filter($matches,fn($j)=>$j['ga']!==null));
$pending=array_filter($matches,fn($j)=>$j['ga']===null);
$start=$agenda ? date('Y-m-d\TH:i',$agenda['inicio']) : $contagem['data_inicio'];
?>
<section id="jogos" class="draw">
<p class="tag">Fase de grupos</p>
<h2>Jogos e classificação</h2>
<?php if ($admin): ?>
<?php if (isset($_SESSION['jogos'])): ?><p role="status"><?= escape($_SESSION['jogos']) ?></p><?php unset($_SESSION['jogos']); endif ?>
<details class="card" <?= !$agenda?'open':'' ?>><summary>Programar os campos</summary>
<p>A programação é pública ao salvar. Reprogramar substitui os horários pendentes, inclusive ajustes manuais, e preserva os jogos com placar.</p>
<form method="post" action="<?= $home ?>index.php?acao=admin">
<?php require __DIR__.'/controle.php' ?>
<label>Primeiro horário para jogos pendentes (Brasília)<input type="datetime-local" name="inicio" required value="<?= $start ?>"></label>
 <fieldset class="lunch"><legend>Almoço e retorno · Brasília</legend>
<label>Início do almoço<input type="time" name="almoco" value="<?= isset($agenda['almoco']) ? date('H:i',$agenda['almoco']) : '' ?>"></label>
<label>Retorno aos campos<input type="time" name="retorno" value="<?= isset($agenda['retorno']) ? date('H:i',$agenda['retorno']) : '' ?>"></label>
<small>Deixe os dois horários em branco para programar sem pausa. Nenhum bloco pode atravessar o almoço.</small>
</fieldset>
<label>Quantidade de campos<input type="number" name="campos" required min="1" max="99" value="<?= $agenda['campos']??'' ?>"></label>
<label>Campos temporariamente inativos<input name="inativos" placeholder="Exemplo: 2,4" value="<?= escape($agenda['inativos']??'') ?>"></label>
<label>Minutos por bloco, incluindo intervalo e troca<input type="number" name="bloco" required min="21" max="180" value="<?= $agenda['bloco']??25 ?>"></label>
<label>Descanso adicional mínimo por jogador (minutos)<input type="number" required name="descanso" min="0" max="240" value="<?= $agenda['descanso']??0 ?>"></label>
<label class="accept"><input type="checkbox" required name="formato" value="unico"> Confirmo turno único, todos contra todos em cada grupo.</label>
<button class="button" name="acao" value="programar"><?= $agenda?'Reprogramar pendentes':'Gerar e publicar jogos' ?></button>
</form></details>
<?php endif ?>
<?php if ($agenda): ?>
<div class="break-info">
<?php if (isset($agenda['almoco'])): ?>
<strong>Almoço às <?= date('H:i',$agenda['almoco']) ?></strong> · Retorno às <?= date('H:i',$agenda['retorno']) ?> · <?= ($agenda['retorno']-$agenda['almoco'])/60 ?> min de pausa em todos os campos
<?php else: ?>Sem pausa de almoço programada.<?php endif ?>
</div>
<p><strong><?= $done ?> de <?= count($matches) ?> jogos concluídos</strong> · <?= count(Jogos::ativos($agenda)) ?> campos ativos · Blocos de <?= $agenda['bloco'] ?> min</p>
<?php if ($pending): ?><p>Fim previsto da fase de grupos em <?= date('d/m/Y \à\s H:i',max(array_column($pending,'horario'))+60*$agenda['bloco']) ?>, sem atrasos.</p><?php endif ?>
<?php if ($chaves): ?>
<a href="#mata-mata">Ver mata-mata e decisões ↓</a>
<?php endif ?>
<?php if ($admin): ?>
<details class="card"><summary>Cronômetros dos campos</summary>
<p>Dois tempos de 10 minutos. Inicie cada tempo manualmente. Os relógios ficam neste navegador e o alarme depende da aba ativa.</p>
<div class="groups">
<?php foreach (Jogos::ativos($agenda) as $campo): ?>
<div class="timer" data-timer="<?= $event['id'].'-'.$versao.'-'.$campo ?>">
<strong>Campo <?= $campo ?></strong>
<?php $upcoming=array_merge($pending,array_filter($chaves,fn($m)=>$m['ga']===null));
usort($upcoming,fn($x,$y)=>$x['horario']<=>$y['horario']);
$next=array_slice(array_filter($upcoming,fn($m)=>$m['campo']===$campo),0,2); ?>
<?php foreach ($next as $slot=>$m): ?>
<div><small><?= $slot?'A seguir':'Pendente' ?> · <?= date('H:i',$m['horario']) ?></small><br><?= escape($nomes[$m['a']]) ?> × <?= escape($nomes[$m['b']]) ?></div>
<?php endforeach ?>
<output>10:00</output>
<button type="button" class="reset extra">5 min · prorrogação</button>
<button type="button" class="button toggle">Iniciar</button>
<button type="button" class="reset">Reiniciar 10 min</button>
</div>
<?php endforeach ?>
</div></details>
<script defer src="<?= $home ?>index.php?recurso=relogio"></script>
<?php endif ?>
<?php if (!$pending) require __DIR__.'/mata-mata.php' ?>
<details class="card" <?= $pending?'open':'' ?>><summary>Programação e resultados</summary>
<p>Horários de Brasília · Turno único</p>
<?php foreach ($matches as $j): ?>
<article class="fixture" <?= $j['ga']===null?'data-proximo="'.(int)$j['horario'].'"':'' ?>>
<div><small><?php if ($admin): ?>Jogo <?= (int)$j['id'] ?> · <?php endif ?><?= date('d/m H:i',$j['horario']) ?> · Campo <?= $j['campo'] ?> · Grupo 0<?= $j['grupo'] ?> · Rodada <?= $j['rodada'] ?></small>
<div><strong><?= escape($nomes[$j['a']]) ?> <?= $j['ga']??'' ?> × <?= $j['gb']??'' ?> <?= escape($nomes[$j['b']]) ?></strong></div></div>
<?php if ($admin && !$chaves): ?>
<details><summary><?= $j['ga']===null?'Lançar ou reagendar':'Corrigir placar' ?></summary>
<form method="post" action="<?= $home ?>index.php?acao=admin">
<?php require __DIR__.'/controle.php' ?>
<input type="hidden" name="partida" value="<?= $j['id'] ?>">
<?php foreach (['a','b'] as $lado): ?>
<label><?= escape($nomes[$j[$lado]]) ?> · #<?= $j[$lado] ?><input type="number" required min="0" max="999" name="g<?= $lado ?>" value="<?= $j['g'.$lado]??'' ?>"></label>
<?php endforeach ?>
<button class="button" name="acao" value="placar">Salvar placar</button>
</form>
<?php if ($j['ga']===null): ?>
<form method="post" action="<?= $home ?>index.php?acao=admin">
<?php require __DIR__.'/controle.php' ?>
<input type="hidden" name="partida" value="<?= $j['id'] ?>">
<label>Horário<input type="datetime-local" required name="inicio" value="<?= date('Y-m-d\TH:i',$j['horario']) ?>"></label>
<label>Campo<select name="campo"><?php foreach (Jogos::ativos($agenda) as $campo): ?>
<option <?= $j['campo']===$campo?'selected':'' ?>><?= $campo ?></option>
<?php endforeach ?></select></label>
<button class="button" name="acao" value="mover">Reagendar</button>
</form>
<?php endif ?>
</details>
<?php endif ?>
</article>
<?php endforeach ?>
</details>
<h3 id="classificacao">Classificação por grupo</h3>
<p>Posições iguais indicam empate nos quatro critérios. A classificação é provisória.</p>
<?php foreach (Jogos::tabela($published,$matches) as $g=>$rows): ?>
<div class="standings" tabindex="0" role="region" aria-label="Grupo 0<?= $g ?>">
<table><caption>Grupo 0<?= $g ?></caption>
<thead><tr><th>Pos.</th><th>Jogador</th><?php foreach (['P','J','V','E','D','GP','GC','SG'] as $stat): ?><th><?= $stat ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach ($rows as $r): ?>
<tr><td><?= $r['pos'] ?>º</td><th scope="row"><?= escape($r['nome']) ?></th>
<?php foreach (['P','J','V','E','D','GP','GC','SG'] as $stat): ?><td><?= $r[$stat] ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<?php endforeach ?>
<?php endif ?>
</section>