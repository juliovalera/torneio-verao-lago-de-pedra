<?php
declare(strict_types=1);

final class Restauracao
{
    public const FRASE='CONFIRMO A RESTAURAÇÃO';
    // Ordem de dependência das chaves estrangeiras. As contas continuam sob controle do administrador atual.
    private const TABELAS=['competicoes','inscricoes','ranking_anterior','sorteios','sorteio_itens',
        'agendas','partidas','historico_resultados','eliminatorias','historico_eliminatorias','enquetes','convites'];
    private PDO $db;
    public function __construct(private Database $banco)
    {
        $this->db=$banco->pdo;
    }

    public function ultima(): array
    {
        $row=$this->db->query("SELECT id,acao FROM auditoria WHERE competicao_id IS NULL
            AND acao LIKE 'restauracao concluida %' ORDER BY id DESC LIMIT 1")->fetch();
        if (!$row) return [0,null];
        return [(int)$row['id'],explode(' ',$row['acao'])[3]??null];
    }

    private function compatibilidade(): void
    {
        foreach (["SELECT type,name,sql FROM %s.sqlite_master WHERE name NOT GLOB 'sqlite_*' ORDER BY type,name",
                  "SELECT version,checksum FROM %s.migrations ORDER BY version"] as $sql) {
            if ($this->db->query(sprintf($sql,'main'))->fetchAll()!==$this->db->query(sprintf($sql,'copia'))->fetchAll())
                throw new DomainException('Esta cópia tem uma estrutura incompatível com a versão instalada.');
        }
        if ($this->db->query('SELECT id,login FROM copia.usuarios EXCEPT SELECT id,login FROM main.usuarios')->fetch()
            || (int)$this->db->query('SELECT count(*) FROM copia.competicoes WHERE destaque=1')->fetchColumn()!==1) {
            throw new DomainException('A cópia não é compatível com os administradores ou as competições deste sistema.');
        }
    }

    private function resumo(string $base): array
    {
        $sql="SELECT (SELECT count(*) FROM $base.competicoes),
            (SELECT count(*) FROM $base.inscricoes WHERE estado<>'cancelada'),
            (SELECT count(*) FROM $base.partidas)+(SELECT count(*) FROM $base.eliminatorias),
            (SELECT count(*) FROM $base.partidas WHERE ga IS NOT NULL)+(SELECT count(*) FROM $base.eliminatorias WHERE ga IS NOT NULL)";
        return $this->db->query($sql)->fetch(PDO::FETCH_NUM);
    }

    private function estado(): string
    {
        $hash=hash_init('sha256');
        hash_update($hash,(string)$this->ultima()[0]);
        foreach (self::TABELAS as $tabela) {
            hash_update($hash,$tabela);
            foreach ($this->db->query("SELECT * FROM main.$tabela ORDER BY rowid",PDO::FETCH_NUM) as $row)
                hash_update($hash,serialize($row));
        }
        return hash_final($hash);
    }

    private function anexar(string $nome): array
    {
        $arquivo=$this->banco->caminhoBackup($nome,$this->ultima()[1]);
        $hash=hash_file('sha256',$arquivo);
        if ($hash===false) throw new RuntimeException('Arquivo ilegível.');
        $this->db->prepare('ATTACH DATABASE ? AS copia')->execute([$arquivo]);
        $this->compatibilidade();
        return [$hash,filemtime($arquivo)];
    }

    public function previa(string $nome, int $uid, int $evento): array
    {
        [$hash,$data]=$this->anexar($nome);
        $this->db->beginTransaction();
        try {
            $preview=['nome'=>$nome,'hash'=>$hash,'data'=>$data,'uid'=>$uid,'evento'=>$evento,
                'estado'=>$this->estado(),'atual'=>$this->resumo('main'),'copia'=>$this->resumo('copia'),
                'nonce'=>bin2hex(random_bytes(24)),'expira'=>time()+300];
            $this->db->commit();
        } finally {
            if ($this->db->inTransaction()) $this->db->rollBack();
        }
        (new Auth($this->db))->audit($uid,'restauracao previa '.$nome);
        return $preview;
    }

    public function confirmar(array $previa, int $uid, int $evento, string $nonce, string $frase, string $login, string $senha): void
    {
        if (!$this->banco->exclusiva() || !$previa || $previa['uid']!==$uid || $previa['evento']!==$evento
            || $previa['expira']<=time() || !hash_equals($previa['nonce'],$nonce)) {
            throw new DomainException('Prévia inválida ou vencida. Selecione a cópia novamente.');
        }
        if ($frase!==self::FRASE) throw new DomainException('A frase não confere. Revise a cópia novamente.');
        $auth=new Auth($this->db);
        if (!$auth->reconfirmar($login,$senha)) throw new DomainException('Senha não confirmada. Revise a cópia e tente novamente.');
        [$hash]=$this->anexar($previa['nome']);
        if (!hash_equals($previa['hash'],$hash) || !hash_equals($previa['estado'],$this->estado()))
            throw new DomainException('Os dados ou a cópia mudaram desde a prévia. Faça uma nova comparação.');
        Database::verify($this->db);
        $anterior=basename($this->banco->backup());
        $auth->audit($uid,'restauracao seguranca '.$anterior);
        $this->db->beginTransaction();
        try {
            $this->db->exec('DELETE FROM main.auditoria WHERE competicao_id IS NOT NULL');
            foreach (array_reverse(self::TABELAS) as $tabela) $this->db->exec("DELETE FROM main.$tabela");
            foreach (self::TABELAS as $tabela) $this->db->exec("INSERT INTO main.$tabela SELECT * FROM copia.$tabela");
            $this->db->exec('INSERT INTO main.auditoria(usuario_id,acao,criado_em,competicao_id,inscricao_id)
                SELECT usuario_id,acao,criado_em,competicao_id,inscricao_id FROM copia.auditoria WHERE competicao_id IS NOT NULL ORDER BY id');
            $auth->audit($uid,'restauracao concluida '.$previa['nome'].' '.$anterior);
            Database::verify($this->db);
            $this->db->commit();
        } finally {
            if ($this->db->inTransaction()) $this->db->rollBack();
        }
    }
}