<?php
$torneio=$tipo==='inicio';
$alvo=$torneio?$inicio:$fimInscricoes;
$restam=max(0,$alvo-$agora);
$rotulo=$contagem['titulo_'.$tipo];
$hoje=$torneio && date('Y-m-d',$agora)===date('Y-m-d',$alvo);
$nivel=$torneio?'ouro':($restam<=86400?'vermelho':($restam<=604800?'amarelo':'verde'));
?>
<div class="contagem" data-contador="<?= $tipo ?>" data-alvo="<?= $alvo ?>" data-nivel="<?= $nivel ?>"
 data-dia="<?= strtotime('today',$alvo) ?>" data-hoje="<?= escape($contagem['hoje']) ?>"
 data-fim="<?= escape($contagem[$torneio?'andamento':'encerradas']) ?>">
<strong class="chamada"><?= escape(!$restam ? $contagem[$torneio?'andamento':'encerradas'] : ($hoje?$contagem['hoje']:$rotulo)) ?></strong>
<div class="digitos" role="timer" aria-live="off" <?= !$restam?'hidden':'' ?>>
<?php foreach (['dias'=>intdiv($restam,86400),'horas'=>intdiv($restam,3600)%24,'min'=>intdiv($restam,60)%60,'seg'=>$restam%60] as $unidade=>$valor): ?>
<span><b><?= sprintf('%02d',$valor) ?></b><?= $unidade ?></span>
<?php endforeach ?>
</div>
</div>