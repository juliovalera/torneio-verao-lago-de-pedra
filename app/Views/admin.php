<div class="hero">
<div class="wrap split auth">
<div class="crest"><img src="<?= $home ?>index.php?recurso=escudo" alt="Escudo do torneio"></div>
<section class="card">
<p class="tag">Lago de Pedra</p>
<h1><?= $heading ?></h1>
<?php if ($avisoSenha): ?><p role="status"><?= escape($avisoSenha) ?></p><?php endif ?>
<?php if ($error): ?><p role="alert"><?= escape($error) ?>
<?php if ($auth->espera): ?><span id="espera" data-segundos="<?= $auth->espera ?>">Tente novamente em <?= gmdate('i:s',$auth->espera) ?>.</span><?php endif ?></p><?php endif ?>
<?php if ($recuperando): ?>
<p>Se houver apenas um administrador ativo, você pode deixar o usuário em branco.</p>
<form action="<?= $home ?>index.php?acao=login" method="post">
<input type="hidden" name="csrf" value="<?= $token ?>">
<input type="hidden" name="acao" value="solicitar_codigo">
<label>Usuário<input name="login" autocomplete="username" maxlength="48" value="<?= escape(field('login')) ?>"></label>
<button class="button">Gerar código no cPanel</button>
</form>
<h2>Definir nova senha</h2>
<p>No cPanel, clique em Início e abra <strong>lagodepedra-private</strong>. Procure o arquivo <strong>recuperacao-1.txt</strong> (o número pode variar). Confira o usuário na segunda linha e copie apenas a primeira linha. O código vale por 15 minutos e só pode ser usado uma vez.</p>
<form action="<?= $home ?>index.php?acao=login" method="post">
<input type="hidden" name="csrf" value="<?= $token ?>">
<input type="hidden" name="acao" value="redefinir">
<label>Usuário<input name="login" maxlength="48" autocomplete="username" value="<?= escape(field('login')) ?>"></label>
<label>Código do arquivo<input name="codigo" required autocomplete="off" maxlength="64" spellcheck="false"></label>
<?php require __DIR__.'/senha.php' ?>
<button class="button">Redefinir senha</button>
</form>
<a href="<?= $home ?>login">← Voltar ao login</a>
<?php else: ?>
<form action="<?= $home ?>index.php?acao=login" method="post">
<input type="hidden" name="csrf" value="<?= $token ?>">
<label>Usuário<input name="login" required autocomplete="username" maxlength="48" value="<?= escape(field('login')) ?>"></label>
<label>Senha<input type="password" name="password" required autocomplete="current-password"></label>
<button class="button" id="entrar">Entrar</button>
</form>
<p><a href="<?= $home ?>login?recuperar=1">Esqueci minha senha</a></p>
<a href="<?= $home ?>">← Voltar ao torneio</a>
<?php endif ?>
</section></div></div>