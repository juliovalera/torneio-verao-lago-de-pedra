<?php
declare(strict_types=1);

final class Avisos
{
    public const TIPOS=['pendente'=>'Aguardando confirmação','revisao'=>'Revisão de cadastro',
        'espera'=>'Lista de espera','vagas'=>'Vagas restantes e lotação','prazo'=>'Prazo próximo ou encerrado'];
    private string $file;
    public function __construct(private Database $db,private int $id,private ?Closure $transport=null)
    {
        $this->file=$db->arquivoAvisos($id);
    }

    public static function painel(array $evento,array $listas): array
    {
        $pendentes=$listas['pendente']+$listas['revisao']+$listas['espera'];
        ksort($pendentes);
        $vagas=max(0,$evento['limite']-count($listas['confirmada']));
        $fim=strtotime($evento['prazo'])+60;
        $prazo='';
        if ($pendentes && $fim-time()<=172800) {
            $prazo=($fim<=time()?'Prazo encerrado':'Prazo termina em até 48 horas').' · '.count($pendentes).' pedido(s) em aberto.';
        }
        return ['total'=>count($pendentes),'vagas'=>$vagas,'prazo'=>$prazo,'fim'=>$fim,
            'capacidade'=>$vagas ? "$vagas de ".$evento['limite']." vagas ainda sem confirmação." : 'Limite de participantes atingido.'];
    }

    private function ler(): array
    {
        if (is_link($this->file)) throw new RuntimeException('Arquivo privado inválido.');
        $cfg=is_file($this->file)?json_decode(file_get_contents($this->file),true,32,JSON_THROW_ON_ERROR):[];
        $geracao=(new Restauracao($this->db))->ultima()[0];
        if (($cfg['geracao']??0)!==$geracao) $cfg=[];
        return $cfg+['geracao'=>$geracao,'ativo'=>false,'email'=>'','remetente'=>'','senha'=>'',
            'host'=>Correio::servidor(),'porta'=>'465','usuario'=>'','historico'=>[],
            'transporte'=>'local','tipos'=>array_keys(self::TIPOS),'vistos'=>[],'erro'=>false,'tentativa'=>0,'ultimo'=>0];
    }

    public function preferencias(): array
    {
        $cfg=$this->ler();
        $cfg['temSenha']=$cfg['senha']!=='';
        unset($cfg['senha'],$cfg['vistos']);
        return $cfg;
    }

    private function salvar(array $cfg): void
    {
        $tmp=$this->file.'.'.bin2hex(random_bytes(8));
        try {
            if (file_put_contents($tmp,json_encode($cfg,JSON_THROW_ON_ERROR))===false || !rename($tmp,$this->file))
                throw new RuntimeException('Não foi possível gravar os avisos.');
        } finally { if (is_file($tmp)) @unlink($tmp); }
    }

    private function exclusivo(Closure $trabalho): mixed
    {
        $arquivo=$this->file.'.lock';
        if (is_link($arquivo) || !($lock=fopen($arquivo,'c'))) throw new RuntimeException('Falha de acesso aos avisos.');
        try {
            if (!flock($lock,LOCK_EX)) throw new RuntimeException('Falha de bloqueio dos avisos.');
            return $trabalho($this->ler());
        } finally { fclose($lock); }
    }

    public function configurar(array $dados,int $usuario): void
    {
        $this->exclusivo(function($cfg) use ($dados,$usuario) {
            $ativo=($dados['ativo']??'')==='1';
            $destino=trim($dados['email']);
            $remetente=trim($dados['remetente']);
            $metodo=$dados['transporte'];
            if (!in_array($metodo,['local','smtp'],true)
                || (($ativo || $destino!=='') && !Correio::endereco($destino))
                || (($ativo || $remetente!=='') && !Correio::endereco($remetente)))
                throw new DomainException('Confira o e-mail de destino e o remetente.');
            $tipos=array_values(array_filter(array_keys(self::TIPOS),fn($k)=>($dados[$k]??'')==='1'));
            if ($ativo && !$tipos) throw new DomainException('Escolha pelo menos um tipo de aviso.');
            $anterior=$cfg;
            $senha='';
            $mesmaConta=false;
            if ($metodo==='smtp') {
                $host=trim($dados['host']??$cfg['host']);
                $porta=$dados['porta']??$cfg['porta'];
                $login=trim($dados['usuario']??'');
                Correio::validarServidor($host);
                if (!in_array($porta,['465','587'],true)) throw new DomainException('Selecione a porta e a segurança SMTP.');
                if ($login!=='' && !preg_match('/^[a-zA-Z0-9._+%@-]{1,254}$/D',$login))
                    throw new DomainException('Confira o usuário SMTP ou deixe em branco para usar o remetente.');
                $mesmaConta=$cfg['transporte']==='smtp' && $cfg['host']===$host && $cfg['porta']===$porta
                    && $cfg['remetente']===$remetente && $cfg['usuario']===$login;
                $senha=$dados['senha']!==''?$dados['senha']:($mesmaConta?$cfg['senha']:'');
                if ($ativo && $senha==='') throw new DomainException('Informe a senha da caixa de e-mail na configuração SMTP. Ao mudar o servidor, porta ou conta, digite a senha novamente.');
                if (strlen($senha)>512 || str_contains($senha,chr(0))) throw new DomainException('Confira a senha da caixa de e-mail.');
                $cfg['host']=$host;
                $cfg['porta']=$porta;
                $cfg['usuario']=$login;
            }
            if ($destino!==$cfg['email'] || !$ativo) {
                $cfg['vistos']=[];
                $cfg['ultimo']=0;
            }
            $cfg=array_replace($cfg,['ativo'=>$ativo,'email'=>$destino,'remetente'=>$remetente,
                'transporte'=>$metodo,'senha'=>$senha,'tipos'=>$tipos,'erro'=>false,'tentativa'=>0]);
            if ($ativo && $metodo==='smtp' && (!$anterior['ativo'] || !$mesmaConta || $senha!==$anterior['senha'])) {
                $ok=$this->enviar($cfg,'Lago de Pedra · Teste de configuração','Teste da nova configuração SMTP. Confira a entrega na caixa de entrada.',true);
                $this->auditar($usuario,$ok?'teste_email_aceito':'teste_email_falhou');
                if (!$ok) {
                    $anterior['historico']=$cfg['historico'];
                    $this->salvar($anterior);
                    throw new DomainException($cfg['historico'][0]['resultado'].' Configuração anterior mantida.');
                }
            }
            $this->salvar($cfg);
            $this->auditar($usuario,$ativo?'avisos_ativados':'avisos_desativados');
        });
    }

    private function auditar(?int $usuario,string $acao): void
    {
        $this->db->pdo->prepare('INSERT INTO auditoria(usuario_id,competicao_id,acao) VALUES(?,?,?)')
            ->execute([$usuario,$this->id,$acao]);
    }

    private function enviar(array &$cfg,string $assunto,string $texto,bool $teste=false): bool
    {
        $texto.="\n\nAcessar painel administrativo\nhttps://projetos.tec.br/projetos/lagodepedra/admin?evento=".$this->id.'#avisos';
        $falha='Não foi possível enviar a mensagem.';
        try {
            $ok=$this->transport ? ($this->transport)($cfg,$assunto,$texto) : Correio::enviar($cfg,$assunto,$texto,$falha);
        } catch (Throwable) {
            $ok=false;
            $falha='Falha ao iniciar o envio. Confira os recursos da hospedagem.';
        }
        array_unshift($cfg['historico'],['data'=>time(),'tipo'=>$teste?'Teste':'Aviso',
            'metodo'=>$cfg['transporte']==='local'?'PHP':'SMTP '.$cfg['porta'],
            'resultado'=>$ok?'Aceito para envio.':$falha]);
        $cfg['historico']=array_slice($cfg['historico'],0,20);
        return $ok;
    }

    public function teste(int $usuario): bool
    {
        return $this->exclusivo(function($cfg) use ($usuario) {
            if (!$cfg['email'] || !$cfg['remetente']) throw new DomainException('Salve os endereços antes do teste.');
            $ok=$this->enviar($cfg,'Lago de Pedra · Teste de avisos','Este é um teste do e-mail da organização. Nenhuma inscrição foi alterada.',true);
            $this->salvar($cfg);
            $this->auditar($usuario,$ok?'teste_email_aceito':'teste_email_falhou');
            return $ok;
        });
    }

    public function processar(bool $forcar=false): bool
    {
        if (!is_file($this->file)) return true;
        try {
            return $this->exclusivo(function($cfg) use ($forcar) {
                if (!$cfg['ativo']) return true;
                if (!$forcar && $cfg['erro'] && time()-$cfg['tentativa']<300) return false;
                $servico=new Inscricoes($this->db->pdo);
                $evento=$servico->evento($this->id);
                $listas=$servico->listas($evento);
                $info=self::painel($evento,$listas);
                $estado=[];
                foreach ($cfg['tipos'] as $tipo) {
                    if ($tipo==='prazo') {
                        if ($info['prazo']) $estado['prazo-'.$info['fim'].'-'.(int)($info['fim']<=time())]=$info['prazo'];
                    } elseif ($tipo==='vagas') {
                        $estado['vagas-'.$info['vagas']]=$info['capacidade'];
                    } else {
                        if ($tipo==='revisao') {
                            foreach ($servico->duplicidades($this->id) as $key=>$par) {
                                $estado['par-'.$key]='Conferir inscrições #'.$par['a']['id'].' e #'.$par['b']['id'].' no painel.';
                            }
                        }
                        foreach ($listas[$tipo] as $row) {
                            $estado[$tipo.'-'.$row['id']]='#'.$row['id'].' · '.$row['apelido'].' · '.self::TIPOS[$tipo];
                        }
                    }
                }
                $novos=array_diff_key($estado,array_flip($cfg['vistos']));
                if (!$novos && $cfg['vistos']===array_keys($estado) && !$cfg['erro']) return true;
                $ok=true;
                if ($novos) {
                    $texto=$evento['nome']."\nPrazo de confirmação em ".date('d/m/Y H:i',$info['fim']-60)." (Brasília)\n\n".implode("\n",$novos);
                    $ok=$this->enviar($cfg,'Lago de Pedra · Avisos de inscrições',$texto);
                    $cfg['tentativa']=time();
                    if ($ok) $cfg['ultimo']=time();
                }
                $cfg['erro']=!$ok;
                if ($ok) $cfg['vistos']=array_keys($estado);
                $this->salvar($cfg);
                if ($novos) $this->auditar(null,$ok?'email_avisos_aceito':'email_avisos_falhou');
                return $ok;
            });
        } catch (Throwable) {
            error_log('Lago de Pedra: falha ao processar avisos da competição '.$this->id);
            return false;
        }
    }
}