<?php
$pedido=Pedidos::atual($event['id']);
$remoto=Interpretador::disponivel();
?>
<details class="card bot" id="assistente" <?= $pedido || !empty($erroBot) ? 'open' : '' ?>>
<summary>Assistente da organização</summary>
<p class="tag"><?= escape($event['nome']) ?></p>
<p>Local disponível · OpenAI <?= $remoto?'configurada':'desativada' ?></p>
<?php if (!empty($erroBot)): ?><p role="alert"><?= escape($erroBot) ?></p><?php endif ?>
<?php if (isset($pedido['dados'])): ?><h3>Prévia · <?= escape($pedido['modo']) ?></h3><?php endif ?>
<?php if (isset($pedido['texto'])): ?><div class="answer" role="status"><?= escape($pedido['texto']) ?></div><?php endif ?>
<?php if (isset($pedido['cadastro']) || isset($pedido['dados'])): ?>
<form method="post" action="<?= $home ?>index.php?acao=admin#assistente">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="nonce" value="<?= $pedido['nonce'] ?>">
<?php if (isset($pedido['cadastro'])): ?>
<p>Complete os dados para revisar a inscrição. Esses campos ficam no servidor do torneio.</p>
<?php foreach (['nome'=>'Nome completo','apelido'=>'Apelido público','cidade'=>'Cidade','whatsapp'=>'WhatsApp com DDD'] as $k=>$rotulo): ?>
<label><?= $rotulo ?><input required name="<?= $k ?>" value="<?= escape($erroBot ? field($k) : (in_array($k,['nome','apelido'],true)?$pedido['cadastro']:'')) ?>"></label>
<?php endforeach ?>
<button class="button" name="acao" value="completar_pedido">Revisar inscrição</button>
<?php else: ?>
<p>Confira a alteração. A prévia expira em cinco minutos.</p>
<button class="button" name="acao" value="confirmar_pedido">Confirmar alteração</button>
<?php endif ?>
<button formnovalidate name="acao" value="cancelar_pedido" class="discard">Descartar pedido</button>
</form>
<?php else: ?>
<form method="post" action="<?= $home ?>index.php?acao=admin#assistente">
<?php require __DIR__.'/campos.php' ?>
<label>Interpretação<select name="modo">
<option value="local">Local · sem API</option>
<?php if ($remoto): ?><option value="OpenAI">OpenAI · usa créditos da API</option><?php endif ?>
</select></label>
<?php if ($remoto): ?><small>No modo OpenAI, o comando é enviado à API. Use apelidos e não inclua contatos, códigos ou segredos.</small><?php endif ?>
<p id="voice-review" hidden>Comando por voz em modo local. Confira o texto e clique em “Consultar ou preparar prévia”. As alterações exigem confirmação.</p>
<label>Comando<input name="pedido" maxlength="300" required placeholder="jogos pendentes grupo 02" autocomplete="off"></label>
<button class="button" name="acao" value="assistir">Consultar ou preparar prévia</button>
</form>
<?php endif ?>
<details><summary>Exemplos de comandos locais</summary>
<ul>
<li>jogos pendentes grupo 02</li><li>próxima rodada</li><li>classificação grupo 01</li>
<li>classificados</li><li>resultados de hoje</li><li>gerar mensagem whatsapp</li>
<li>cadastrar Wellington</li><li>resultado jogo 5 3 x 2 (use o número mostrado na fase de grupos)</li><li>resultado Júlio 3 x 1 Celso</li><li>organizar 3 campos</li>
</ul>
<p>Use os apelidos da competição ou números como #12. A mensagem para WhatsApp é um rascunho para copiar.</p>
</details>
</details>