<?php
request('/admin',303,['pedido'=>'cadastrar Wellington']+$botForm);
$details=['acao'=>'completar_pedido','nonce'=>nonceBot(),'nome'=>'Wellington Teste','apelido'=>'Wellington','cidade'=>'Teste','whatsapp'=>'11911112222']+$adminForm;
request('/admin',422,['whatsapp'=>'123']+$details);
request('/admin',303,$details);
$confirm=['acao'=>'confirmar_pedido','nonce'=>nonceBot()]+$adminForm;
check($storage->pdo->query("SELECT COUNT(*) FROM inscricoes WHERE apelido='Wellington'")->fetchColumn()===0,'cadastro aguarda confirmação');
request('/admin',303,$confirm);
request('/admin',422,$confirm);
check($storage->pdo->query("SELECT COUNT(*) FROM inscricoes WHERE apelido='Wellington' AND competicao_id=1")->fetchColumn()===1,'cadastro único pelo assistente');
request('/admin',303,['pedido'=>'classificados']+$botForm);
check(str_contains(request('/admin?evento=1',200),'Quartas confirmadas'),'classificados oficiais');