<?php
declare(strict_types=1);

// Demonstração local. O banco existe somente na memória deste processo.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../app/Services/Urna.php';
require_once __DIR__.'/../app/Services/Sorteio.php';
date_default_timezone_set('America/Sao_Paulo');

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys=ON');
foreach (glob(__DIR__.'/../database/migrations/*.sql') as $arquivo) {
    $db->exec(file_get_contents($arquivo));
}
$db->exec("INSERT INTO usuarios(login,senha_hash,ativo) VALUES ('simulacao','inativo',0)");
$db->exec("INSERT INTO competicoes(nome,limite,prazo) VALUES ('Exemplo',20,'2099-12-31T23:59')");
$evento = (int)$db->lastInsertId();
$cadastro = $db->prepare("INSERT INTO inscricoes(competicao_id,nome,apelido,whatsapp,cidade,estado)
    VALUES (?,?,?,'','Exemplo','confirmada')");
$potes = [];
foreach (range('A','E') as $i=>$letra) {
    $lista = [];
    for ($k=1;$k<=4;$k++) {
        $nome = $letra.$k;
        $cadastro->execute([$evento,$nome,$nome]);
        $potes[(int)$db->lastInsertId()] = (string)($i+1);
        $lista[] = $nome;
    }
    printf("Pote %d    %s\n",$i+1,implode('   ',$lista));
}

$urna = new Urna($db,$evento);
$acao = function(string $passo,string $texto='',array $dados=[]) use ($urna): void {
    $urna->executar(1,$passo,$urna->estado()['revisao'],$dados,$texto);
};
$acao('preparar','',$potes);
$acao('oficial','INICIAR');
echo "\nSIMULAÇÃO LOCAL • 20 retiradas\n";
for ($i=0;$i<20;$i++) {
    $acao('retirar');
    $estado = $urna->estado();
    $id = $estado['ordem'][$i];
    printf("%02d    Pote %d    %s    Grupo %02d\n",$i+1,$potes[$id],$estado['nomes'][$id],1+$i%4);
}
$acao('publicar','PUBLICAR');
$grupos = (new Sorteio($db,$evento))->grupos('publicado');
$vistos = [];
echo "\nCONFERÊNCIA DOS GRUPOS\n";
for ($g=1;$g<=4;$g++) {
    $linha = [];
    for ($p=1;$p<=5;$p++) {
        $id = $grupos[$g][$p]['inscricao_id'] ?? null;
        if (!isset($potes[$id]) || isset($vistos[$id]) || (int)$potes[$id]!==$p
            || $estado['ordem'][4*($p-1)+$g-1]!==$id) {
            throw new RuntimeException("Divergência no grupo $g, pote $p.");
        }
        $vistos[$id]=true;
        $linha[]=$estado['nomes'][$id];
    }
    printf("Grupo %02d    %s\n",$g,implode('   ',$linha));
}
echo "OK • 20 jogadores distintos, um por pote em cada grupo, na ordem sorteada.\n";