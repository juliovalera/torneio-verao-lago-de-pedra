<details class="card" id="duplicidades" <?= $pares ? 'open' : '' ?>>
<summary>Verificar duplicidades (<?= count($pares) ?>)</summary>
<?php if (!$pares): ?><p>Nenhuma coincidência pendente entre as inscrições ativas.</p>
<?php else: ?>
<p>Famílias podem compartilhar o WhatsApp. Confira cada par antes de decidir. Apelidos iguais, por si só, não interrompem a fila.</p>
<p>Ao marcar participantes distintos, os pedidos em revisão retornam à ordem original se o prazo estiver aberto e não houver outras pendências. A confirmação da vaga continua manual.</p>
<?php foreach ($pares as $par): ?>
<article class="comparar">
<h3><?= escape($par['motivo']) ?></h3>
<div class="dupla">
<?php foreach ([$par['a'],$par['b']] as $pessoa): ?>
<div>
<a href="#inscrito-<?= $pessoa['id'] ?>">#<?= $pessoa['id'] ?> · <?= escape($pessoa['apelido']) ?></a><br>
<strong><?= escape($pessoa['nome']) ?></strong><br>
<?= escape($pessoa['cidade']) ?> · <?= escape($pessoa['whatsapp']) ?><br>
<?= isset($lists['espera'][$pessoa['id']]) ? 'Lista de espera' : escape($pessoa['estado']==='revisao'?'Em revisão':ucfirst($pessoa['estado'])) ?>
· <?= date('d/m H:i',strtotime($pessoa['criada_em'].' UTC')) ?>
</div>
<?php endforeach ?>
</div>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="registro" value="<?= $par['a']['id'] ?>">
<input type="hidden" name="outro" value="<?= $par['b']['id'] ?>">
<input type="hidden" name="comparacao" value="<?= $par['versao'] ?>">
<button class="button" name="acao" value="distintos">São participantes distintos</button>
<?php if ($par['b']['estado']!=='confirmada'): ?>
<details><summary>Manter a primeira e cancelar a mais recente</summary>
<button class="button danger" name="acao" value="cancelar_duplicada">Confirmar cancelamento de #<?= $par['b']['id'] ?> e manter #<?= $par['a']['id'] ?></button></details>
<?php else: ?><p>A inscrição mais recente já está confirmada. Revise a lista antes de cancelar uma inscrição.</p><?php endif ?>
</form>
</article>
<?php endforeach; endif ?>
</details>