<div class="groups">
<?php foreach ($groups as $number=>$players): ?>
<section class="card">
<h3>Grupo 0<?= $number ?></h3>
<ol>
<?php foreach ($players as $pot=>$player): ?>
<li><?= escape($player['apelido']) ?><?php if ($pot===1): ?><small> Cabeça de chave</small><?php elseif ($pot===2 && ($viceAoVivo??false)): ?><small> Vice-cabeça de chave</small><?php endif ?></li>
<?php endforeach ?>
</ol>
</section>
<?php endforeach ?>
</div>