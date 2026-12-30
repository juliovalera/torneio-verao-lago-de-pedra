<?php
declare(strict_types=1);

final class Correio
{
    public static function endereco(string $email): bool
    {
        return strlen($email)<=254 && preg_match('/^[a-zA-Z0-9._+%-]+@[a-zA-Z0-9.-]+$/D',$email)
            && filter_var($email,FILTER_VALIDATE_EMAIL)!==false;
    }

    public static function servidor(): string
    {
        return getenv('LAGO_SMTP_HOST') ?: 'mail.projetos.tec.br';
    }

    public static function validarServidor(string $host): void
    {
        if (!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)
            || ($host!==self::servidor() && !preg_match('/[.][a-z]{2,}$/iD',$host))) {
            throw new DomainException('Informe o nome do servidor SMTP sem protocolo, porta ou caminho.');
        }
    }

    private static function diagnostico(int $erro,int $codigo): string
    {
        return match (true) {
            $erro===67 || in_array($codigo,[534,535],true) => 'Autenticação recusada. Confira o usuário e a senha da caixa de e-mail.',
            $erro===6 => 'Servidor SMTP não encontrado. Confira o nome informado.',
            $erro===7 => 'Conexão recusada ou indisponível. Confira o servidor e a porta.',
            $erro===28 => 'Tempo de conexão ou envio esgotado. Verifique a hospedagem.',
            in_array($erro,[51,60,77],true) => 'Não foi possível validar o certificado TLS. Confira o nome do servidor e o certificado.',
            in_array($erro,[35,64],true) => 'Falha ao iniciar TLS. Confira a porta e o modo de segurança.',
            $erro===1 => 'O cURL da hospedagem não oferece o protocolo selecionado.',
            $codigo>=400 && $codigo<600 => 'Servidor SMTP recusou a solicitação (código '.$codigo.'). Confira a conta e os endereços.',
            default => 'O servidor não confirmou o envio. Confira os dados e as permissões da hospedagem.'
        };
    }

    public static function enviar(array $cfg,string $assunto,string $texto,?string &$falha=null): bool
    {
        $falha=LOCAL ? 'Envio externo desabilitado no ambiente local.' : 'Confira os endereços de e-mail.';
        if (LOCAL || !self::endereco($cfg['email']) || !self::endereco($cfg['remetente'])) return false;
        $from=$cfg['remetente'];
        $to=$cfg['email'];
        $headers=['From'=>'Lago de Pedra <'.$from.'>','MIME-Version'=>'1.0',
            'Content-Type'=>'text/plain; charset=UTF-8','Content-Transfer-Encoding'=>'base64'];
        $subject='=?UTF-8?B?'.base64_encode($assunto).'?=';
        $body=chunk_split(base64_encode($texto));
        if ($cfg['transporte']==='local') {
            $falha='O correio PHP não aceitou a mensagem. Verifique a função mail e as permissões do remetente na hospedagem.';
            return function_exists('mail') && @mail($to,$subject,$body,$headers);
        }
        $falha='A extensão cURL é necessária para SMTP.';
        if (!function_exists('curl_init')) return false;
        $falha='Informe a senha da caixa de e-mail.';
        if ($cfg['senha']==='') return false;
        $host=$cfg['host']??self::servidor();
        self::validarServidor($host);
        $porta=(string)($cfg['porta']??'465');
        $falha='Selecione 465 com SSL/TLS ou 587 com STARTTLS.';
        if (!in_array($porta,['465','587'],true)) return false;
        $opcoes=[];
        // Fixar o endereço público de servidores informados no painel durante esta conexão.
        if ($host!==self::servidor()) {
            $falha='Servidor SMTP sem endereço IPv4 público disponível. Confira o nome e o DNS.';
            $ip=gethostbyname($host);
            if (!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)
                || preg_match('/^100[.](6[4-9]|[7-9][0-9]|1[01][0-9]|12[0-7])[.]/',$ip)) return false;
            $opcoes[CURLOPT_RESOLVE]=[$host.':'.$porta.':'.$ip];
            $opcoes[CURLOPT_PROXY]='';
        }
        $falha='Não foi possível iniciar a conexão SMTP.';
        $headers+=['To'=>'<'.$to.'>','Subject'=>$subject,'Date'=>date(DATE_RFC2822)];
        $msg='';
        foreach ($headers as $key=>$value) $msg.=$key.': '.$value."\r\n";
        $msg.="\r\n".$body;
        $offset=0;
        $curl=curl_init(($porta==='465'?'smtps://':'smtp://').$host.':'.$porta);
        if (!$curl || !curl_setopt_array($curl,$opcoes+[CURLOPT_USE_SSL=>CURLUSESSL_ALL,
                CURLOPT_USERNAME=>($cfg['usuario']??'')!==''?$cfg['usuario']:$from,CURLOPT_PASSWORD=>$cfg['senha'],
                CURLOPT_MAIL_FROM=>'<'.$from.'>',CURLOPT_MAIL_RCPT=>['<'.$to.'>'],
                CURLOPT_UPLOAD=>true,CURLOPT_INFILESIZE=>strlen($msg),
                CURLOPT_READFUNCTION=>static function($curl,$file,$length) use ($msg,&$offset) {
                    $chunk=substr($msg,$offset,$length);
                    $offset+=strlen($chunk);
                    return $chunk;
                },
                CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>4,
                CURLOPT_TIMEOUT=>10,CURLOPT_RETURNTRANSFER=>true])) return false;
        $resultado=curl_exec($curl);
        $codigo=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
        if ($resultado!==false && $codigo===250) return true;
        $falha=self::diagnostico(curl_errno($curl),$codigo);
        return false;
    }
}