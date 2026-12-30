<?php
$falhaContagem=$error && field('acao')==='contagem';
$valores=$falhaContagem ? $dadosContagem : $contagem;
?>
<details id="config-contagem" <?= $falhaContagem || isset($_GET['contagem'])?'open':'' ?>>
<summary>Contagem regressiva e calendário</summary>
<p>O prazo de inscrições vem de “Editar competição”. A data abaixo aparece no site e no calendário. Ela não altera partidas programadas. Sem data, será usado o primeiro jogo publicado, se houver.</p>
<form action="<?= $home ?>index.php?acao=admin#config-contagem" method="post">
<?php require __DIR__.'/campos.php' ?>
<label>Início do torneio (Brasília)<input type="datetime-local" name="data_inicio" value="<?= escape($valores['data_inicio']) ?>"></label>
<label class="accept"><input type="checkbox" name="mostrar_inicio" value="1" <?= $valores['mostrar_inicio']?'checked':'' ?>> Mostrar contagem do torneio</label>
<label class="accept"><input type="checkbox" name="mostrar_prazo" value="1" <?= $valores['mostrar_prazo']?'checked':'' ?>> Mostrar contagem das inscrições</label>
<small>Deixe uma mensagem em branco para restaurar o texto padrão.</small>
<?php foreach (['titulo_inicio'=>'Antes do torneio','hoje'=>'No dia do torneio','andamento'=>'Após o início','titulo_prazo'=>'Antes do prazo','encerradas'=>'Após o prazo'] as $campo=>$rotulo): ?>
<label><?= $rotulo ?><input type="text" maxlength="70" name="<?= $campo ?>" value="<?= escape($valores[$campo]) ?>"></label>
<?php endforeach ?>
<button class="button" name="acao" value="contagem">Salvar contagens</button>
</form>
</details>