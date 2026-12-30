<script defer src="<?= $home ?>index.php?recurso=contador" data-hora="<?= $home ?>index.php?recurso=hora" data-agora="<?= (int)(microtime(true)*1000) ?>"></script>
<section class="hero" id="torneio" aria-labelledby="nome">
<div class="wrap split">
<div class="intro">
<p class="tag">Futebol de botão</p>
<h1 id="nome"><?php if ($event['nome'] === TITLE): ?>Torneio de Verão <em>do Lago de Pedra</em><?php else: ?><?= escape($event['nome']) ?><?php endif ?></h1>
<?php if ($inicio): ?><p><?= date('d/m/Y · H:i',$inicio) ?> · Horário de Brasília</p><?php endif ?>
<p class="subtitle">Modalidade 12 toques <span>•</span> Botões oficiais</p>
<?php if ($finalizado): ?>
<p class="tag">Torneio encerrado</p>
<h2>Campeão · <?= escape($lists['confirmada'][MataMata::podio($chaves)[0]]['apelido']) ?></h2>
<a class="button" href="#mata-mata">Ver classificação final ↓</a>
<?php else: ?>
<?php if ($inicio && $contagem['mostrar_inicio']): $tipo='inicio'; require __DIR__.'/contador.php'; endif ?>
<div class="acoes-torneio">
<a class="button" href="#inscricoes">Ver inscrições <span aria-hidden="true">↓</span></a>
<?php if ($inicio && $inicio>$agora): ?>
<a class="calendario" href="<?= $home ?>?calendario=<?= $event['id'] ?>" data-inicio="<?= $inicio ?>">
<svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6M17 2v6M3 11h18M12 13v6M9 16h6"/></svg>
Adicionar ao calendário</a>
<?php endif ?>
</div>
<?php endif ?>
</div>
<div class="crest"><img src="<?= $home ?>index.php?recurso=escudo" alt="Escudo oficial do Torneio de Verão do Lago de Pedra" fetchpriority="high"></div>
</div>
</section>
<div class="wrap">
<dl class="stats">
<?php foreach (['Grupos'=>'04','Classificados por grupo'=>'02','Vagas nas quartas'=>'08','Troféus'=>'04'] as $label=>$value): ?>
<div><dt><?= $label ?></dt><dd><?= $value ?></dd></div>
<?php endforeach ?>
</dl>
<?php if ($published): ?>
<section class="draw" id="grupos">
<p class="tag">Sorteio oficial</p><h2>Grupos</h2>
<?php $groups=$published; require __DIR__.'/grupos.php' ?>
<?php if ($event['id']===1 && $viceAoVivo): ?>
<a class="fonte-publica" href="<?= REPOSITORIO_PUBLICO ?>/blob/v1.0.17/docs/sorteio.md" target="_blank" rel="noopener noreferrer" aria-label="Como foi feito o sorteio? Guia no GitHub (abre em nova aba)">
<span>Como foi feito o sorteio? <span aria-hidden="true">↗</span></span></a>
<?php endif ?>
</section>
<?php endif ?>
<?php if ($agenda) require __DIR__.'/jogos.php' ?>
<?php if ($poll['estado']!=='inativa' || $pollError) require __DIR__.'/enquete.php' ?>
<div class="guide">
<section class="card" id="inscricoes" data-prazo="<?= $fimInscricoes ?>">
<p class="tag">Participação gratuita</p>
<h2>Inscrições</h2>
<p>Prazo de confirmação · Brasília</p>
<time datetime="<?= escape($event['prazo']) ?>"><?= $deadline ?></time>
<p><?= count($lists['confirmada']) ?> de <?= $event['limite'] ?> vagas confirmadas · <a href="#participantes">Ver participantes</a></p>
<?php require __DIR__.'/mensagem.php' ?>
<?php if ($open): ?>
<div id="pedido-aberto">
<?php if ($contagem['mostrar_prazo']): $tipo='prazo'; require __DIR__.'/contador.php'; endif ?>
<?php if (count($lists['confirmada'])>=$event['limite']): ?>
<p><strong>Vagas esgotadas. Novas inscrições entram na lista de espera.</strong></p>
<?php elseif ($lists['espera'] || count($lists['confirmada'])+count($lists['pendente'])>=$event['limite']): ?>
<p><strong>Há pedidos para todas as vagas. Novas inscrições entram na lista de espera.</strong></p>
<?php endif ?>
<p>Somente o apelido aparece nas listas públicas. A organização confirma as inscrições. Pedidos acima do limite ficam na fila por ordem de chegada.</p>
<?php require __DIR__.'/formulario.php' ?>
</div>
<?php endif ?>
<p id="pedido-fechado" role="status" <?= $open?'hidden':'' ?>><?= escape($contagem['encerradas']) ?></p>
</section>
<section id="regulamento">
<p class="tag">Regras da competição</p>
<h2>Regulamento</h2>
<details open>
<summary>Fase de grupos</summary>
<p>Os participantes serão divididos em quatro grupos de quatro ou cinco jogadores. Os dois primeiros de cada grupo avançam às quartas de final.</p>
</details>
<details>
<summary>Critérios de classificação</summary>
<p>Vitória vale 3 pontos, empate vale 1 e derrota vale 0. A classificação segue esta ordem de critérios.</p>
<ol><li>Pontos ganhos</li><li>Vitórias</li><li>Saldo de gols</li><li>Gols marcados</li></ol>
</details>
<details>
<summary>Mata-mata e premiação</summary>
<p>Nas quartas, o Grupo 01 enfrenta o 03 e o Grupo 02 enfrenta o 04. Os vencedores avançam às semifinais.</p>
<p>Os vencedores das semifinais disputam a final e os perdedores jogam pelo terceiro lugar. A final e a disputa pelo terceiro lugar serão em jogo único. Os quatro primeiros recebem troféus.</p>
</details>
<div id="participantes">
<?php foreach (['confirmada'=>'Participantes confirmados','espera'=>'Lista de espera'] as $key=>$title): ?>
<h3><?= $title ?> (<?= count($lists[$key]) ?>)</h3>
<?php if (!$lists[$key]): ?><p>Nenhum jogador nesta lista.</p>
<?php else: ?><ol><?php foreach ($lists[$key] as $row): ?><li><?= escape($row['apelido']) ?></li><?php endforeach ?></ol><?php endif ?>
<?php endforeach ?>
</div>
</section>
</div>
</div>