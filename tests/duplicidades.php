<?php
// Dados exclusivos desta bateria, inclusive casos anteriores à proteção contra reenvios.
(function () {
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA foreign_keys=ON');
    foreach (glob(__DIR__.'/../database/migrations/*.sql') as $arquivo) $db->exec(file_get_contents($arquivo));
    $db->exec("UPDATE competicoes SET prazo='2099-12-31T23:59';
        INSERT INTO usuarios(login,senha_hash) VALUES('teste','inativo')");
    $s=new Inscricoes($db);
    $pai=['nome'=>'José Silva','apelido'=>'Zé','whatsapp'=>'11912345678','cidade'=>'São Paulo'];
    $filho=['nome'=>'José Silva Filho']+$pai;
    $s->executar(1,'inscrever',$pai,null);
    $s->executar(1,'inscrever',$filho,null);
    $s->executar(1,'inscrever',['nome'=>'Maria Silva','apelido'=>'Ma']+$pai,null);
    $listas=fn()=>$s->listas($s->evento(1),true);
    check(array_keys($listas()['revisao'])===[2,3],'família com mesmo telefone e apelido');
    $par=fn($a,$b)=>['registro'=>$a,'outro'=>$b,'comparacao'=>$s->duplicidades(1)[$a.'-'.$b]['versao']];
    $s->executar(1,'distintos',$par(1,2),1);
    check(isset($listas()['revisao'][2]),'outra coincidência continua pendente');
    $s->executar(1,'distintos',$par(2,3),1);
    $s->executar(1,'distintos',$par(1,3),1);
    check(array_keys($listas()['pendente'])===[1,2,3] && !$s->duplicidades(1),'mesma família sem perda de posição');
    $s->executar(1,'inscrever',['nome'=>'JOSE  SILVA','apelido'=>'ZE','whatsapp'=>'11900000001']+$pai,null);
    $s->executar(1,'inscrever',['nome'=>'Outro','whatsapp'=>'11900000002']+$pai,null);
    check(isset($listas()['revisao'][4],$listas()['pendente'][5]),'nome com apelido exige revisão, só apelido alerta');
    $velho=$par(1,4);
    $s->executar(1,'editar_inscricao',['registro'=>4,'cidade'=>'Santos','whatsapp'=>'11900000001']+$pai,1);
    rejected(fn()=>$s->executar(1,'cancelar_duplicada',$velho,1),'prévia desatualizada');
    $s->executar(1,'cancelar_duplicada',$par(1,4),1);
    check(isset($listas()['cancelada'][4],$listas()['pendente'][1]),'mantém a original e o histórico');
    $s->executar(1,'inscrever',['whatsapp'=>'11900000001']+$pai,null);
    $s->executar(1,'editar_inscricao',['registro'=>2,'whatsapp'=>'11900000002']+$filho,1);
    check(isset($s->duplicidades(1)['2-5'],$listas()['revisao'][6]),'edição aceita contato compartilhado e cancelamento permite nova inscrição');
    $db->exec("INSERT INTO inscricoes(competicao_id,nome,apelido,whatsapp,cidade,estado)
        SELECT competicao_id,nome,apelido,whatsapp,cidade,estado FROM inscricoes WHERE id=1");
    check(isset($s->duplicidades(1)['1-7']),'duplicata anterior aparece na revisão');
})();