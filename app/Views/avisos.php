<section class="inbox" id="avisos" aria-labelledby="avisos-titulo">
<p class="tag"><?= escape($event['nome']) ?></p>
<h2 id="avisos-titulo">Central de notificações</h2>
<?php require __DIR__.'/duplicidades.php' ?>
<div class="counts">
<?php foreach (['confirmada'=>'Confirmados','pendente'=>'Aguardando confirmação','revisao'=>'Em revisão','espera'=>'Lista de espera','cancelada'=>'Cancelados'] as $grupoAviso=>$rotuloAviso): ?>
<a class="count-<?= $grupoAviso ?>" href="#lista-<?= $grupoAviso ?>"><strong><?= count($lists[$grupoAviso]) ?></strong><?= $rotuloAviso ?></a>
<?php endforeach ?>
</div>
<p><?= escape($resumoAvisos['capacidade']) ?> Prazo de confirmação em <?= $deadline ?> (Brasília).</p>
<?php if ($resumoAvisos['prazo']): ?><p class="deadline-warning"><?= escape($resumoAvisos['prazo']) ?></p><?php endif ?>
<?php if (!$resumoAvisos['total']): ?><p>Nenhum pedido em aberto.</p><?php else: ?>
<details class="card" open>
<summary>Pedidos em aberto (<?= $resumoAvisos['total'] ?>)</summary>
<ul class="queue">
<?php foreach (['pendente','revisao','espera'] as $grupoAviso): foreach ($lists[$grupoAviso] as $pedidoAviso): ?>
<li><a href="#inscrito-<?= $pedidoAviso['id'] ?>"><strong>#<?= $pedidoAviso['id'] ?> · <?= escape($pedidoAviso['apelido']) ?></strong>
<span><?= Avisos::TIPOS[$grupoAviso] ?> · <?= date('d/m H:i',strtotime($pedidoAviso['criada_em'].' UTC')) ?> ↗</span></a></li>
<?php endforeach; endforeach ?>
</ul>
</details>
<?php endif ?>
<?php if ($avisoErro): ?><p role="alert"><?= escape($avisoErro) ?></p><?php endif ?>
<?php if ($avisoMensagem): ?><p role="status"><?= escape($avisoMensagem) ?></p><?php endif ?>
<?php if ($preferencias): ?>
<?php if ($preferencias['erro']): ?><p role="alert">Há avisos pendentes de envio. As inscrições estão salvas.</p><?php endif ?>
<details id="avisos-email" class="card" <?= $avisoErro || $avisoMensagem || $preferencias['erro']?'open':'' ?>>
<summary>Avisos por e-mail · <?= $preferencias['ativo']?'Ativos':'Desativados' ?></summary>
<p>Método salvo · <strong><?= $preferencias['transporte']==='local'?'Correio da hospedagem (PHP)':'SMTP '.escape($preferencias['porta']) ?></strong></p>
<p>Estas preferências valem apenas para a competição aberta. Ao ativar, você recebe um resumo dos pedidos anteriores nas categorias escolhidas.</p>
<?php
$formAvisos=$preferencias;
if ($avisoErro && isset($dadosAvisos)) {
    foreach (['email','remetente','transporte','host','porta','usuario','ativo'] as $campoAviso)
        if ($dadosAvisos[$campoAviso]!=='' || !in_array($campoAviso,['host','porta'],true) || $dadosAvisos['transporte']==='smtp')
            $formAvisos[$campoAviso]=$dadosAvisos[$campoAviso];
    $formAvisos['tipos']=array_keys(array_filter(array_intersect_key($dadosAvisos,Avisos::TIPOS)));
}
?>
<form action="<?= $home ?>index.php?acao=admin#avisos-email" method="post">
<?php require __DIR__.'/campos.php' ?>
<label>E-mail da organização<input type="email" name="aviso_email" maxlength="254" value="<?= escape($formAvisos['email']) ?>"></label>
<label>Remetente da hospedagem<input type="email" name="aviso_remetente" maxlength="254" value="<?= escape($formAvisos['remetente']) ?>" placeholder="Conta de e-mail do seu domínio"></label>
<label>Método de envio<select name="aviso_transporte">
<option value="local">Correio da hospedagem (PHP)</option>
<option value="smtp" <?= $formAvisos['transporte']==='smtp'?'selected':'' ?>>SMTP autenticado</option>
</select></label>
<fieldset id="opcoes-smtp">
<legend>Configuração SMTP</legend>
<p>Confira os dados no cPanel em Contas de e-mail → Conectar dispositivos. Ao ativar ou alterar o SMTP, salvar envia um teste ao destinatário antes de efetivar a mudança.</p>
<label>Servidor SMTP<input type="text" name="aviso_host" maxlength="253" autocomplete="off" value="<?= escape($formAvisos['host']) ?>"></label>
<label>Porta e segurança<select name="aviso_porta">
<option value="465">465 · SSL/TLS</option>
<option value="587" <?= $formAvisos['porta']==='587'?'selected':'' ?>>587 · STARTTLS obrigatório</option>
</select></label>
<label>Usuário SMTP<input type="text" name="aviso_usuario" maxlength="254" autocomplete="off" placeholder="Em branco usa o remetente" value="<?= escape($formAvisos['usuario']) ?>"></label>
<label>Senha da caixa de e-mail<input type="password" name="aviso_senha" autocomplete="new-password" maxlength="512"></label>
<small><?= $preferencias['temSenha']?'Deixe em branco para manter a senha apenas se servidor, porta, remetente e usuário forem os mesmos. ':'' ?>A senha fica em arquivo privado do servidor. O método PHP dispensa essa senha.</small></fieldset>
<fieldset><legend>Quais avisos receber</legend>
<?php foreach (Avisos::TIPOS as $chaveAviso=>$descricaoAviso): ?>
<label class="accept"><input type="checkbox" value="1" name="aviso_<?= $chaveAviso ?>" <?= in_array($chaveAviso,$formAvisos['tipos'],true)?'checked':'' ?>> <?= $descricaoAviso ?></label>
<?php endforeach ?>
</fieldset>
<label class="accept"><input type="checkbox" value="1" name="aviso_ativo" <?= $formAvisos['ativo']?'checked':'' ?>> Ativar e-mails automáticos</label>
<button type="submit" class="button" name="acao" value="salvar_avisos">Salvar preferências</button>
</form>
<p>Salve antes de testar. O teste usa os endereços salvos mesmo com os avisos desativados.</p>
<form action="<?= $home ?>index.php?acao=admin#avisos-email" method="post">
<?php require __DIR__.'/campos.php' ?>
<button class="button" name="acao" value="teste_avisos">Enviar e-mail de teste</button>
<?php if ($preferencias['erro']): ?><button class="button" name="acao" value="reenviar_avisos">Tentar envio novamente</button><?php endif ?>
</form>
<?php if ($preferencias['ultimo']): ?><p>Último aviso aceito para envio em <?= date('d/m/Y H:i',$preferencias['ultimo']) ?> (Brasília).</p><?php endif ?>
<?php if ($preferencias['historico']): ?>
<details <?= $preferencias['erro'] || $avisoErro?'open':'' ?>><summary>Histórico de envios (<?= count($preferencias['historico']) ?>)</summary>
<p>Até 20 tentativas desta competição, em horário de Brasília. A aceitação pelo servidor não garante a entrega.</p>
<ol>
<?php foreach ($preferencias['historico'] as $envio): ?>
<li><?= date('d/m/Y H:i',$envio['data']) ?> · <?= escape($envio['tipo']) ?> · <?= escape($envio['metodo']) ?> — <?= escape($envio['resultado']) ?></li>
<?php endforeach ?>
</ol></details>
<?php endif ?>
<small>Para verificar prazos mesmo sem acessos, configure uma tarefa cron no cPanel conforme o guia de publicação.</small>
</details>
<?php endif ?>
</section>