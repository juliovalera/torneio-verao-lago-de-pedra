<?php
$s=$estadoUrna;
$modo=$s['modo'];
$n=count($s['ordem']);
$controle=$pagina==='controle';
 
$rotulos=['preparo'=>'Preparação','ensaio'=>'Ensaio','oficial'=>'Oficial','publicado'=>'Publicado'];
$categorias=['Cabeças de chave','Vice-cabeças de chave','Pote 3','Pote 4','Pote 5'];
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $controle?'Controle':'Apresentação' ?> · <?= escape($event['nome']) ?></title>
<link rel="stylesheet" href="<?= $home ?>index.php?recurso=estilo">
<script defer src="<?= $home ?>index.php?recurso=urna"></script>
</head>
<body class="urna <?= $controle?'operador':'transmissao' ?>" data-evento="<?= $event['id'] ?>" data-fonte="<?= escape($urlUrna.'estado') ?>">
<main>
<div class="topo-urna">
<img src="<?= $home ?>index.php?recurso=escudo" alt="" width="82">
<div><p><?= $controle?'Central de sorteio · Controle':'Sorteio ao vivo' ?></p><h1><?= escape($event['nome']) ?></h1></div>
<strong id="modo-urna"><?= $rotulos[$modo] ?></strong>
</div>
<?php if ($controle): ?>
<nav class="ferramentas">
<a href="<?= $home ?>admin?evento=<?= $event['id'] ?>#sorteio">← Organização</a>
<a class="button" target="_blank" rel="noopener" href="<?= escape($urlUrna.'tela') ?>">Abrir apresentação ↗</a>
</nav>
<p>Arraste a janela de apresentação para o segundo monitor e compartilhe somente essa janela na chamada. Use o mesmo navegador. Ative som e voz na apresentação antes de colocar em tela cheia.</p>
<?php if ($error): ?><p role="alert"><?= escape($error) ?></p><?php endif ?>
<?php if ($s['alterado']): ?><p role="alert">Os confirmados mudaram. A composição anterior perdeu a validade. Confira os potes novamente.</p><?php endif ?>
<?php if (!$s['completo']): ?>
<p class="card">A central requer 20 vagas e 20 confirmados. Existem <?= count($s['nomes']) ?> confirmados nesta competição. A lista de espera fica fora da urna.</p>
<?php elseif ($s['publicado'] && $modo!=='publicado'): ?>
<p class="card">Esta competição já tem grupos publicados. A central não os substituirá.</p>
<?php else: ?>
<?php if ($modo==='preparo' && $s['potes']) require __DIR__.'/recuperar_urna.php' ?>
<?php if (!$previaUrna): ?>
<form action="<?= $home ?>index.php?acao=admin" method="post" id="comando-urna">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="acao" value="urna">
<input type="hidden" name="revisao" value="<?= $s['revisao'] ?>">
<?php if ($modo==='preparo'): ?>
<?php if ($s['potes']): ?>
<div class="quadros potes">
<?php foreach ($s['potes'] as $i=>$pote): ?>
<section><h2>Pote <?= $i+1 ?></h2><?php foreach ($pote as $id): ?><p><?= escape($s['nomes'][$id]) ?></p><?php endforeach ?></section>
<?php endforeach ?>
</div>
<div class="card">
<h2>Confira os potes salvos</h2>
<p>Todos serão sorteados. Em cada pote, a primeira retirada vai para o Grupo 01, a segunda para o 02, a terceira para o 03 e a quarta para o 04.</p>
<button class="button" name="passo" value="ensaio">Iniciar ensaio</button>
<details><summary>Iniciar sorteio oficial</summary>
<p>Confira os potes acima. O sorteio oficial bloqueia os potes e não permite repetir ou desfazer retiradas. Cancelar um confirmado ou alterar o limite invalida o sorteio. A publicação é uma etapa separada.</p>
<label>Digite INICIAR para confirmar<input name="confirmacao" autocomplete="off"></label>
<button class="button" name="passo" value="oficial">Confirmar sorteio oficial</button>
</details>
</div>
<?php endif ?>
<details class="card" <?= !$s['potes'] || $error?'open':'' ?>><summary><?= $s['potes']?'Editar potes':'Preparar os cinco potes' ?></summary>
<p>Quatro participantes em cada pote. Pote 1 para os cabeças, Pote 2 para os vices. Confira a sugestão por apelido e preencha os nomes sem correspondência. A ordem dentro do pote não define o grupo.</p>
<?php
$mapa=$urna->sugestoes($s['nomes']);
foreach ($s['potes'] as $i=>$pote) foreach ($pote as $id) $mapa[$id]=$i+1;
if ($error && field('passo')==='preparar' && is_array($_POST['potes']??null)) $mapa=$_POST['potes'];
?>
<div class="escolher-potes">
<?php foreach ($s['nomes'] as $id=>$nome): ?>
<label>#<?= $id ?> · <?= escape($nome) ?>
<select name="potes[<?= $id ?>]"><option value="">Escolher pote</option>
<?php for ($p=1;$p<=5;$p++): ?><option value="<?= $p ?>" <?= ($mapa[$id]??null)==$p?'selected':'' ?>>Pote <?= $p ?></option><?php endfor ?>
</select></label>
<?php endforeach ?>
</div>
<p id="totais" role="status"></p>
<p>Salvar exibe os potes na apresentação e reserva o sorteio para a central ao vivo. Alterações só valem após salvar.</p>
<button class="button" name="passo" value="preparar">Salvar e conferir potes</button>
<?php if ($s['potes']): ?><details><summary>Retornar ao método clássico</summary>
<button class="button" name="passo" value="classico">Descartar estes potes e liberar o sorteio clássico</button></details><?php endif ?>
</details>
<?php else: ?>
<section class="card comando">
<h2><?= $n ?>/20 · <?= $s['pausa']?'Pausado':($n===20?'Grupos completos':'Pote '.(intdiv($n,4)+1).' → Grupo 0'.($n%4+1)) ?></h2>
<?php if ($n): ?><p>Última retirada · <strong><?= escape($s['nomes'][$s['ordem'][$n-1]]) ?></strong> → Grupo 0<?= ($n-1)%4+1 ?></p><?php endif ?>
<?php if ($n<20): ?>
<?php if (!$s['pausa']): ?><button class="button" name="passo" value="retirar">Sortear próximo jogador</button><?php endif ?>
<button class="button" name="passo" value="pausa"><?= $s['pausa']?'Retomar':'Pausar' ?></button>
<?php elseif ($modo==='ensaio'): ?>
<h3>Oficializar este sorteio</h3>
<p>Confira os quatro grupos abaixo. Esta ação mantém as 20 retiradas na mesma ordem e bloqueia o resultado. A publicação será feita separadamente.</p>
<label>Digite OFICIALIZAR para manter estes grupos<input name="confirmacao" autocomplete="off" spellcheck="false"></label>
<button class="button" name="passo" value="oficializar">Oficializar este sorteio</button>
<?php elseif ($modo==='oficial'): ?>
<?php if (isset($s['recuperacao'])): ?><p role="status"><strong>Resultado recuperado e oficializado · <?= escape($s['recuperacao']) ?>. Falta publicar.</strong></p><?php endif ?>
<?php if (!empty($s['ensaioOficializado'])): ?><p role="status"><strong>Ensaio oficializado. Os quatro grupos foram preservados e ainda não estão no site.</strong></p><?php endif ?>
<p>Confira os grupos abaixo. A publicação substitui eventual prévia clássica e libera a programação dos jogos.</p>
<label>Digite PUBLICAR para confirmar<input name="confirmacao" autocomplete="off"></label>
<button class="button" name="passo" value="publicar">Publicar grupos no site</button>
<?php elseif ($modo==='publicado'): ?><p>Grupos publicados. Volte à organização para programar os campos.</p><?php endif ?>
<?php if ($modo==='ensaio'): ?>
<details><summary><?= $n===20?'Descartar o resultado do ensaio':'Encerrar ensaio' ?></summary><p>As retiradas de teste serão descartadas. Os potes serão mantidos.</p>
<?php if ($n===20): ?><label>Somente para eliminar as 20 retiradas, digite DESCARTAR<input name="descarte" autocomplete="off"></label><?php endif ?>
<button class="button" name="passo" value="descartar">Voltar aos potes salvos</button></details>
<?php endif ?>
</section>
<div class="quadros">
<?php for ($g=0;$g<4;$g++): ?>
<section><h2>Grupo 0<?= $g+1 ?></h2>
<?php foreach ($categorias as $i=>$rotulo): $id=$s['ordem'][$i*4+$g]??null; ?>
<p><?= $id?escape($s['nomes'][$id]):'— '.$rotulo ?></p>
<?php endforeach ?>
</section>
<?php endfor ?>
</div>
<?php if ($n===20): ?><button type="button" class="button" id="imagem-grupos">Baixar imagem dos grupos</button><?php endif ?>
<?php endif ?>
</form>
<?php endif; endif ?>
<?php else: ?>
<div class="ferramentas" id="opcoes-tela">
<button type="button" id="som" aria-pressed="false">Som desligado</button>
<button type="button" id="voz" aria-pressed="false">Voz desligada</button>
<button type="button" id="ampliar">Tela cheia</button>
</div>
<div id="palco">
<div class="esfera" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
<div><p id="rodada"></p><h2 id="revelacao" aria-live="polite">Aguardando a organização</h2><strong id="destino"></strong></div>
</div>
<div id="placar" class="quadros"></div>
<p id="restantes"></p>
<p id="sinal" role="status"></p>
<?php endif ?>
</main>
</body></html>