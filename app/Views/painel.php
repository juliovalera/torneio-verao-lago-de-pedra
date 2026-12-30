<div class="wrap panel">
<div class="session">
<h1><?= $heading ?></h1>
<form action="<?= $home ?>index.php?acao=logout" method="post">
<input type="hidden" name="csrf" value="<?= $token ?>">
<strong><?= escape($login) ?></strong><button class="button">Sair</button>
</form>
</div>
<?php require __DIR__.'/mensagem.php' ?>
<?php if ($event['limite']===20): ?><p><a class="button" href="<?= $home ?>admin?evento=<?= $event['id'] ?>&amp;urna=controle">Central de Sorteio ao Vivo</a></p><?php endif ?>
<?php require __DIR__.'/avisos.php' ?>
<details class="card" id="conta" <?= $contaErro?'open':'' ?>>
<summary>Minha conta</summary>
<p>Usuário atual · <strong><?= escape($login) ?></strong></p>
<p>Após a troca, entre novamente em todos os dispositivos.</p>
<?php if ($contaErro): ?><p role="alert"><?= escape($contaErro) ?></p><?php endif ?>
<form method="post" action="<?= $home ?>index.php?acao=admin#conta">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="acao" value="alterar_senha">
<label>Senha atual<input type="password" name="atual" autocomplete="current-password" required maxlength="72"></label>
<?php require __DIR__.'/senha.php' ?>
<button class="button">Alterar senha</button>
</form>
</details>
<details class="card" id="backup" <?= $backupNovo || $backupErro || $previaRestauro || $restaurado ? 'open' : '' ?>>
<summary>Backup do sistema</summary>
<p>O backup inclui todas as competições, inscrições, contatos, resultados, contas e histórico. A cópia fica na pasta privada do servidor.</p>
<?php if ($restaurado): ?><p role="status">Restauração concluída. A cópia de segurança está disponível em Recuperar estado anterior.</p><?php endif ?>
<?php if ($backupErro): ?><p role="alert"><?= escape($backupErro) ?></p>
<?php elseif ($backupNovo): ?><p role="status">Backup criado e verificado. Você já pode baixar a cópia selecionada.</p><?php endif ?>
<form method="post" action="<?= $home ?>index.php?acao=admin#backup">
<?php require __DIR__.'/campos.php' ?>
<button class="button" name="acao" value="criar_backup">Criar backup agora</button>
</form>
<?php if ($copias): ?>
<h3>Baixar cópia</h3>
<p>Aqui estão as 10 cópias mais recentes e, quando disponível, a cópia anterior à última restauração. O arquivo SQLite contém dados privados e não é criptografado. Guarde-o em local protegido.</p>
<form method="post" action="<?= $home ?>index.php?acao=admin#backup">
<?php require __DIR__.'/campos.php' ?>
<label>Data e hora de Brasília<select name="copia" required>
<?php foreach ($copias as $arquivo=>$info): ?>
<option value="<?= escape($arquivo) ?>" <?= $arquivo===($backupNovo ?: field('copia'))?'selected':'' ?>><?= date('d/m/Y H:i:s',$info['data']) ?> · <?= number_format($info['bytes']/1024,1,',','.') ?> KB · <?= escape(substr($arquivo,16,6)) ?></option>
<?php endforeach ?>
</select></label>
<label>Senha do administrador<input type="password" name="senha_backup" required maxlength="72" autocomplete="current-password"></label>
<button class="button" name="acao" value="baixar_backup">Baixar backup</button>
</form>
<details class="restore" <?= $previaRestauro ? 'open' : '' ?>>
<summary>Restaurar backup</summary>
<?php if (!$previaRestauro): ?>
<p>Escolha uma cópia do servidor para comparar. A comparação não altera os dados das competições.</p>
<form method="post" action="<?= $home ?>index.php?acao=admin#backup">
<?php require __DIR__.'/campos.php' ?>
<label>Backup para revisão<select name="copia" required>
<option value="">Escolha a data e o horário</option>
<?php foreach ($copias as $arquivo=>$info): ?>
<option value="<?= escape($arquivo) ?>"><?= date('d/m/Y H:i:s',$info['data']) ?> · <?= escape(substr($arquivo,16,6)) ?></option>
<?php endforeach ?>
</select></label>
<button class="button" name="acao" value="prever_backup">Comparar com o banco atual</button>
</form>
<?php if ($anterior && isset($copias[$anterior])): ?>
<form method="post" action="<?= $home ?>index.php?acao=admin#backup">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="copia" value="<?= escape($anterior) ?>">
<small>Antes da última restauração · <?= date('d/m/Y H:i:s',$copias[$anterior]['data']) ?></small>
<button class="button" name="acao" value="prever_backup">Recuperar estado anterior</button>
</form>
<?php endif ?>
<?php else: ?>
<section id="revisar-backup">
<h3>Confirme a restauração</h3>
<p><strong><?= date('d/m/Y H:i:s',$previaRestauro['data']) ?> · Brasília · <?= escape(substr($previaRestauro['nome'],16,6)) ?></strong></p>
<p role="alert">Esta operação substitui os dados de <strong>todas as competições</strong>. Alterações posteriores podem ser perdidas mesmo quando os totais são iguais.</p>
<table><thead><tr><th>Dados</th><th>Agora</th><th>Cópia</th></tr></thead><tbody>
<?php foreach (['Competições','Inscrições ativas','Jogos','Com placar'] as $i=>$rotulo): ?>
<tr><th scope="row"><?= $rotulo ?></th><td><?= $previaRestauro['atual'][$i] ?></td><td><?= $previaRestauro['copia'][$i] ?></td></tr>
<?php endforeach ?>
</tbody></table>
<p>Antes da troca, o sistema cria uma cópia de segurança. Contas, senhas atuais e auditoria global serão mantidas. As outras sessões serão encerradas.</p>
<p>Esta prévia vence às <?= date('H:i:s',$previaRestauro['expira']) ?>.</p>
<form method="post" id="confirmar-restauro" action="<?= $home ?>index.php?acao=admin#backup">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="chave_restauro" value="<?= escape($previaRestauro['nonce']) ?>">
<label>Senha do administrador<input type="password" name="senha_backup" autocomplete="current-password" maxlength="72" required></label>
<label>Digite exatamente <strong><?= Restauracao::FRASE ?></strong>
<input name="frase" autocomplete="off" spellcheck="false" required pattern="<?= Restauracao::FRASE ?>"></label>
<button class="button" id="restaurar" name="acao" value="restaurar_backup" disabled>Restaurar todas as competições</button>
<noscript>Ative o JavaScript para habilitar a confirmação.</noscript>
</form>
<form method="post" action="<?= $home ?>index.php?acao=admin#backup">
<?php require __DIR__.'/campos.php' ?>
<button class="button" name="acao" value="cancelar_restauro">Cancelar</button>
</form>
</section>
<?php endif ?>
</details>
<?php elseif (!$backupErro): ?><p>Ainda não há cópias disponíveis.</p><?php endif ?>
</details>
<section class="card">
<form action="<?= $home ?>admin" method="get" class="switch">
<label>Competição<select name="evento">
<?php foreach ($events as $item): ?>
<option value="<?= $item['id'] ?>" <?= $item['id'] === $event['id'] ? 'selected' : '' ?>><?= escape($item['nome']) ?><?= $item['destaque'] ? ' · Pública' : '' ?></option>
<?php endforeach ?>
</select></label>
<button class="button">Abrir</button>
</form>
<h2><?= escape($event['nome']) ?></h2>
<p><?= $event['destaque'] ? 'Em destaque no site' : 'Somente na administração' ?> · <?= $open ? 'Confirmações até' : 'Prazo encerrado em' ?> <?= $deadline ?></p>
<?php if (!$event['destaque']): ?>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<button class="button" name="acao" value="destacar">Exibir esta competição na página pública</button>
</form>
<?php endif ?>
<?php require __DIR__.'/contagem.php' ?>
<?php foreach (['salvar'=>'Editar competição','criar'=>'Nova competição'] as $action=>$label): ?>
<details <?= $error && field('acao') === $action ? 'open' : '' ?>><summary><?= $label ?></summary>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<label>Nome da competição<input name="nome" required maxlength="100" value="<?= $action === 'salvar' ? escape($event['nome']) : '' ?>"></label>
<label>Vagas<select name="limite"><option>16</option><option <?= $action === 'salvar' && $event['limite'] === 20 ? 'selected' : '' ?>>20</option></select></label>
<label>Prazo de confirmação (Brasília)<input type="datetime-local" required name="prazo" value="<?= $action === 'salvar' ? escape($event['prazo']) : '' ?>"></label>
<button class="button" name="acao" value="<?= $action ?>"><?= $action === 'salvar' ? 'Salvar alterações' : 'Criar competição' ?></button>
</form></details>
<?php endforeach ?>
<?php if ($open): ?>
<details <?= $error && field('acao') === 'inscrever' ? 'open' : '' ?>><summary>Cadastrar participante</summary>
<?php require __DIR__.'/formulario.php' ?>
</details>
<?php endif ?>
</section>
<?php require __DIR__.'/assistente.php' ?>
<?php require __DIR__.'/enquete.php' ?>
<details class="card" id="relatorios"><summary>Relatórios, exportações e histórico</summary>
<p>Abra um relatório para imprimir ou baixar em CSV.</p>
<div class="report-links">
<?php foreach (Relatorios::TIPOS as $slug=>$label): ?>
<a href="<?= $home ?>admin?evento=<?= $event['id'] ?>&amp;relatorio=<?= $slug ?>"><?= escape($label) ?> ↗</a>
<?php endforeach ?>
</div></details>
<?php if ($published) require __DIR__.'/jogos.php' ?>
<?php require __DIR__.'/sorteio.php' ?>
<h2 id="lista-inscritos">Inscrições · <?= count($lists['confirmada']) ?>/<?= $event['limite'] ?> confirmadas</h2>
<p>Ao liberar um pedido em revisão, a inscrição volta à posição original na fila. Cancelar uma inscrição libera a vaga para análise do próximo pedido.</p>
<?php foreach (['revisao'=>'Em revisão','pendente'=>'Aguardando confirmação','espera'=>'Lista de espera','confirmada'=>'Confirmados','cancelada'=>'Cancelados'] as $key=>$label): ?>
<details class="card" id="lista-<?= $key ?>" <?= $lists[$key] && ($key !== 'cancelada' || isset($lists[$key][field('registro')]) || isset($lists[$key][(int)($_GET['editado'] ?? 0)])) ? 'open' : '' ?>>
<summary><?= $label ?> (<?= count($lists[$key]) ?>)</summary>
<?php if (!$lists[$key]): ?><p>Nenhuma inscrição.</p><?php endif ?>
<?php foreach ($lists[$key] as $row): ?>
<?php $editError = $error && field('acao')==='editar_inscricao' && field('registro')===(string)$row['id']; ?>
<article class="entry" id="inscrito-<?= $row['id'] ?>">
<div><?php if ($notice==='Inscrição #'.$row['id'].' atualizada.'): ?><p role="status">Alterações salvas.</p><?php endif ?>
<strong>#<?= $row['id'] ?> · <?= escape($row['apelido']) ?></strong>
<div><?= escape($row['nome']) ?> · <?= escape($row['cidade']) ?></div>
<div>WhatsApp <?= escape($row['whatsapp']) ?></div></div>
<details class="edit-entry" <?= $editError ? 'open' : '' ?>>
<summary aria-label="Editar inscrição de <?= escape($row['apelido']) ?>">Editar</summary>
<?php if ($editError): ?><p role="alert"><?= escape($error) ?></p><?php endif ?>
<?php $editRow=$row; require __DIR__.'/formulario.php'; unset($editRow); ?>
</details>
<?php if ($key !== 'cancelada'): ?>
<form action="<?= $home ?>index.php?acao=admin" method="post">
<?php require __DIR__.'/campos.php' ?>
<input type="hidden" name="registro" value="<?= $row['id'] ?>">
<?php if ($open && $key === 'pendente'): ?><button class="button" name="acao" value="confirmar">Confirmar</button><?php endif ?>
<?php if ($key==='revisao' && Inscricoes::emRevisao($pares,$row['id'])): ?><a href="#duplicidades">Verificar duplicidades</a>
<?php elseif ($open && $key === 'revisao'): ?><button class="button" name="acao" value="liberar">Liberar após revisão</button><?php endif ?>
<details><summary>Cancelar inscrição</summary><button class="button danger" name="acao" value="cancelar">Confirmar cancelamento</button></details>
</form>
<?php endif ?>
</article>
<?php endforeach ?>
</details>
<?php endforeach ?>
</div>