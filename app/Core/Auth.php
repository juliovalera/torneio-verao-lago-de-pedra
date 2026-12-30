<?php
declare(strict_types=1);

final class Auth
{
    public function __construct(private PDO $db) {}

    public function create(string $login, string $password): void
    {
        if (!preg_match('/^[a-zA-Z0-9._-]{3,48}$/D', $login)
            || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, chr(0))) {
            throw new InvalidArgumentException('Login inválido ou senha fora de 12 a 72 bytes.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO usuarios(login,senha_hash) VALUES(?,?)')->execute([$login,$hash]);
            $this->audit((int)$this->db->lastInsertId(), 'admin_criado');
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function audit(int $id, string $action): void
    {
        $this->db->prepare('INSERT INTO auditoria(usuario_id,acao) VALUES(?,?)')->execute([$id, $action]);
    }

    public int $restantes=5;
    public int $espera=0;

    private function chave(string $login,string $tipo): string
    {
        return hash('sha256',strtolower($login)).':'.$tipo.':'.hash('sha256',$_SERVER['REMOTE_ADDR']);
    }

    private function verificarSenha(string $login, string $password, string $tipo): ?array
    {
        $origem=$this->chave($login,$tipo);
        $db=$this->db;
        $this->espera=0;
        $this->restantes=5;
        $db->exec('BEGIN IMMEDIATE');
        try {
            $now=time();
            $db->prepare('DELETE FROM falhas_login WHERE instante<=?')->execute([$now-600]);
            $s=$db->prepare('SELECT instante FROM falhas_login WHERE origem=? ORDER BY instante DESC');
            $s->execute([$origem]);
            $falhas=$s->fetchAll(PDO::FETCH_COLUMN);
            if (count($falhas)>=5 && $falhas[0]+300>$now) {
                $this->espera=$falhas[0]+300-$now;
                $this->restantes=0;
                $db->exec('COMMIT');
                return null;
            }
            $db->prepare('DELETE FROM falhas_login WHERE origem=? AND instante<=?')->execute([$origem,$now-300]);
            $q=$db->prepare('SELECT * FROM usuarios WHERE login=? AND ativo=1');
            $q->execute([$login]);
            $user=$q->fetch();
            $q->closeCursor();
            $valida=strlen($password)<=72 && !str_contains($password,chr(0))
                && password_verify($password,$user['senha_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if (!$valida || !$user) {
                $db->prepare('INSERT INTO falhas_login(origem,instante) VALUES(?,?)')->execute([$origem,$now]);
                $this->restantes=4-count(array_filter($falhas,fn($t)=>$t>$now-300));
                if (!$this->restantes) {
                    $this->espera=300;
                    $db->prepare('INSERT INTO auditoria(usuario_id,acao) VALUES(?,?)')
                        ->execute([$user['id']??null,'limite_'.$tipo]);
                }
                $db->exec('COMMIT');
                return null;
            }
            $db->prepare('DELETE FROM falhas_login WHERE origem=?')->execute([$origem]);
            $db->exec('COMMIT');
            return $user;
        } catch (Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function reconfirmar(string $login, string $senha): bool
    {
        return isset($_SESSION['uid']) && ($this->verificarSenha($login,$senha,'backup')['id']??null)===$_SESSION['uid'];
    }

    public function attempt(string $login, string $password): bool
    {
        $user=$this->verificarSenha($login,$password,'login');
        if (!$user) return false;
        $this->audit($user['id'],'entrada');
        if (!session_regenerate_id(true)) throw new RuntimeException('Sessão indisponível.');
        $_SESSION=['uid'=>$user['id'],'last'=>time(),'cred'=>hash('sha256',$user['senha_hash'])];
        return true;
    }

    public function current(): ?string
    {
        if (!isset($_SESSION['uid'])) return null;
        $q=$this->db->prepare('SELECT login,senha_hash FROM usuarios WHERE id=? AND ativo=1');
        $q->execute([$_SESSION['uid']]);
        $user=$q->fetch();
        if (!$user || !hash_equals(hash('sha256',$user['senha_hash']),$_SESSION['cred']??'')
            || time()-$_SESSION['last']>=1800) {
            $_SESSION=[];
            session_regenerate_id(true);
            return null;
        }
        $_SESSION['last']=time();
        return $user['login'];
    }

    private function conta(string $login): ?array
    {
        if ($login==='') {
            $rows=$this->db->query('SELECT * FROM usuarios WHERE ativo=1 LIMIT 2')->fetchAll();
            return count($rows)===1?$rows[0]:null;
        }
        $q=$this->db->prepare('SELECT * FROM usuarios WHERE login=? AND ativo=1');
        $q->execute([$login]);
        return $q->fetch()?:null;
    }

    private function codigo(string $file,array $user): ?string
    {
        if (is_link($file)) throw new DomainException('Arquivo privado inválido.');
        if (!is_file($file)) return null;
        $lines=file($file,FILE_IGNORE_NEW_LINES);
        if (!$lines || count($lines)!==4 || !preg_match('/^[a-f0-9]{32}$/D',$lines[0])
            || $lines[1]!=='Usuário: '.$user['login'] || !str_starts_with($lines[2],'Validade: ')
            || strtotime(substr($lines[2],10))<=time()
            || !hash_equals(hash('sha256',$user['senha_hash']),$lines[3])) {
            if (!unlink($file)) throw new DomainException('Confira as permissões da pasta privada.');
            return null;
        }
        return $lines[0];
    }

    public function solicitar(Database $db,string $login): void
    {
        $user=$this->conta($login);
        if (!$user) return;
        $file=$db->arquivoRecuperacao($user['id']);
        if ($this->codigo($file,$user)!==null) return;
        $content=bin2hex(random_bytes(16))."\nUsuário: ".$user['login']."\nValidade: ".date('c',time()+900)."\n".hash('sha256',$user['senha_hash'])."\n";
        $h=fopen($file,'xb');
        if (!$h) throw new DomainException('Confira as permissões da pasta privada.');
        try {
            if (fwrite($h,$content)!==strlen($content)) throw new RuntimeException('Falha na gravação do código.');
        } finally { fclose($h); }
        $this->audit($user['id'],'recuperacao_solicitada');
    }

    public function trocar(Database $db,string $login,string $atual,string $nova,string $confirmacao,bool $recuperar): void
    {
        if ($nova!==$confirmacao) throw new DomainException('As novas senhas não coincidem.');
        if (strlen($nova)<12 || strlen($nova)>72 || str_contains($nova,chr(0)))
            throw new DomainException('Use uma senha de 12 a 72 bytes.');
        if ($recuperar) {
            $user=$this->conta($login);
            $codigo=$user?$this->codigo($db->arquivoRecuperacao($user['id']),$user):null;
            if (!$codigo || !hash_equals($codigo,trim($atual))) throw new DomainException('Código inválido ou vencido. Confira o arquivo privado ou solicite outro.');
        } else {
            $user=$this->verificarSenha($login,$atual,'conta');
            if (!$user || $user['id']!==($_SESSION['uid']??null)) throw new DomainException($this->espera?'Limite atingido. Aguarde cinco minutos.':'Senha atual incorreta.');
        }
        if (password_verify($nova,$user['senha_hash'])) throw new DomainException('Escolha uma senha diferente da atual.');
        $file=$db->arquivoRecuperacao($user['id']);
        if (is_link($file)) throw new DomainException('Arquivo privado inválido.');
        $hash=password_hash($nova,PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            $query=$this->db->prepare('UPDATE usuarios SET senha_hash=? WHERE id=? AND ativo=1 AND senha_hash=?');
            $query->execute([$hash,$user['id'],$user['senha_hash']]);
            if (!$query->rowCount()) throw new DomainException('Conta alterada. Tente novamente.');
            $this->db->prepare('DELETE FROM falhas_login WHERE origem LIKE ?')->execute([hash('sha256',strtolower($user['login'])).':%']);
            $this->audit($user['id'],$recuperar?'senha_recuperada':'senha_alterada');
            if (is_file($file) && !unlink($file)) throw new DomainException('Confira as permissões da pasta privada.');
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}