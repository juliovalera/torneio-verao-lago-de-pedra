<form action="<?= $home ?>index.php?acao=<?= $admin ? 'admin' : 'site#inscricoes' ?>" method="post">
<?php require __DIR__.'/campos.php' ?>
<?php if (isset($editRow)): ?>
<input type="hidden" name="acao" value="editar_inscricao">
<input type="hidden" name="registro" value="<?= $editRow['id'] ?>">
<small>O apelido aparece no site. A situação da inscrição e a posição na fila serão mantidas.</small>
<?php else: ?>
<input type="hidden" name="acao" value="inscrever">
<?php endif ?>
<?php foreach (['nome'=>['Nome completo',100,'name'],'apelido'=>['Apelido público',40,'nickname'],'whatsapp'=>['WhatsApp com DDD',24,'tel'],'cidade'=>['Cidade',80,'address-level2']] as $campo=>[$label,$length,$auto]): ?>
<label><?= $label ?><input required type="<?= $campo === 'whatsapp' ? 'tel' : 'text' ?>" name="<?= $campo ?>" maxlength="<?= $length ?>" autocomplete="<?= $admin ? 'off' : $auto ?>" value="<?= escape(isset($editRow) ? ($editError ? field($campo) : $editRow[$campo]) : ($error && field('acao') === 'inscrever' ? field($campo) : '')) ?>"></label>
<?php endforeach ?>
<button class="button"><?= isset($editRow) ? 'Salvar alterações' : ($admin ? 'Cadastrar jogador' : 'Solicitar inscrição') ?></button>
</form>