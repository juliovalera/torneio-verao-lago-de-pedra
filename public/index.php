<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; connect-src 'self'; img-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
set_exception_handler(static function(Throwable $error): void {
    error_log($error->getMessage());
    http_response_code(503);
    exit('Serviço temporariamente indisponível.');
});
if (PHP_VERSION_ID < 80100) {
    http_response_code(503);
    exit('Selecione PHP 8.1 ou superior no cPanel, de preferência uma versão com suporte ativo.');
}
require dirname(__DIR__) . '/config/app.php';

function escape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function redirectTo(string $route): never {
    header('Location: ' . BASE_PATH . $route, true, 303);
    exit;
}
function field(string $name): string {
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

if (!LOCAL && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
    http_response_code(403);
    exit('HTTPS obrigatório.');
}
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if ($path === BASE_PATH && BASE_PATH !== '') redirectTo('/');
$route = substr($path, strlen(BASE_PATH));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
// Somente destinos conhecidos, sem depender da reescrita de recursos e formulários.
if ($path===BASE_PATH.'/index.php') {
    if ($post) {
        $route=match ($_GET['acao']??null) {
            'instalar'=>'/instalar', 'login'=>'/login', 'logout'=>'/logout',
            'admin'=>'/admin', 'site'=>'/', default=>$route,
        };
    } elseif ($_SERVER['REQUEST_METHOD']==='GET') {
        $route=match ($_GET['recurso']??null) {
            'estilo'=>'/style.css', 'escudo'=>'/escudo.png',
            'urna'=>'/urna.js','contador'=>'/contador.js','hora'=>'/hora','relogio'=>'/relogio.js', 'relatorio'=>'/relatorio.js', 'letras'=>'/letras.js', 'voz'=>'/voz.js', default=>$route,
        };
    }
}
if (!str_starts_with($path, BASE_PATH . '/') || !in_array($route, ['/', '/instalar', '/admin', '/login', '/logout', '/style.css', '/escudo.png', '/hora','/urna.js','/contador.js','/relogio.js', '/relatorio.js','/letras.js','/voz.js'], true)) {
    http_response_code(404);
    if ($post || isset($_SERVER['REDIRECT_STATUS'])) Instalador::diagnostico('rota_desconhecida');
    exit('Página não encontrada.');
}
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','POST'], true)
    || ($post && !in_array($route, ['/','/instalar','/admin','/login','/logout'], true)) || (!$post && $route === '/logout')) {
    http_response_code(405);
    exit;
}
if ($route==='/hora') {
    header('Content-Type: text/plain');
    exit((string)round(microtime(true)*1000));
}
if ($route === '/escudo.png') {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    readfile(dirname(__DIR__) . '/logo/escudo2.png');
    exit;
}
if (in_array($route,['/urna.js','/contador.js','/relogio.js','/relatorio.js','/letras.js','/voz.js'],true)) {
    header('Content-Type: text/javascript; charset=utf-8');
    readfile(__DIR__.$route);
    exit;
}
if ($route === '/style.css') {
    header('Content-Type: text/css; charset=utf-8');
    readfile(__DIR__ . '/style.css');
    exit;
}
$error = '';
if ($route==='/instalar') {
    if (CPANEL_DATA===null || Instalador::existente(CPANEL_DATA)) {
        http_response_code(404);
        exit('Instalador indisponível.');
    }
    $pronto=false;
    try {
        Instalador::preparar(CPANEL_DATA);
        session_name('LAGOINSTALADOR');
        if ($post) Instalador::diagnostico('envio_recebido');
        session_start([
            'use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_httponly'=>1,
            'cookie_secure'=>!LOCAL,'cookie_samesite'=>'Strict','cookie_path'=>BASE_PATH.'/'
        ]) || throw new RuntimeException('Sessão de instalação indisponível.');
        $_SESSION['instalacao']??=bin2hex(random_bytes(32));
        $pronto=true;
        if ($post) {
            if (!hash_equals($_SESSION['instalacao'],field('csrf'))) {
                http_response_code(403);
                Instalador::diagnostico('sessao_invalida');
                exit('Formulário expirado. Abra novamente a página de instalação.');
            }
            Instalador::criar(CPANEL_DATA,field('codigo'),field('login'),field('senha'),field('confirmacao'));
            $_SESSION=[];
            session_destroy();
            redirectTo('/login');
        }
    } catch (DomainException|InvalidArgumentException $e) {
        http_response_code(422);
        if ($post) Instalador::diagnostico('validacao_recusada');
        $error=$e->getMessage();
    } catch (Throwable $e) {
        Instalador::diagnostico('falha_interna');
        http_response_code(503);
        $error='Falha na instalação. Confira diagnostico-instalacao.log na pasta privada e o registro de erros do PHP.';
    }
    require dirname(__DIR__).'/app/Views/instalar.php';
    exit;
}
if (CPANEL_DATA!==null && !Instalador::existente(CPANEL_DATA)) {
    redirectTo('/instalar');
}
$login = null;
{
    $contaPost=$post && $route==='/admin' && field('acao')==='alterar_senha';
    $recuperando=$route==='/login' && ($post ? in_array(field('acao'),['solicitar_codigo','redefinir'],true) : isset($_GET['recuperar']));
    $database = new Database(false,$contaPost || ($post && ($recuperando || ($route==='/admin' && field('acao')==='restaurar_backup'))));
    $restauracao=new Restauracao($database);
    if (ini_get('session.save_handler')==='files') session_save_path($database->sessoes());
    session_name('LAGOADMIN');
    session_start([
        'use_strict_mode'=>1, 'use_only_cookies'=>1, 'cookie_httponly'=>1,
        'cookie_secure'=>!LOCAL, 'cookie_samesite'=>'Strict', 'cookie_path'=>BASE_PATH . '/',
    ]) || throw new RuntimeException('Falha de sessão.');
    [$geracao,$anterior]=$restauracao->ultima();
    if (($_SESSION['geracao']??0)!==$geracao) {
        $_SESSION=[];
        session_regenerate_id(true);
    }
    $_SESSION['geracao']=$geracao;
    $auth = new Auth($database->pdo);
    $ultimaAtividade=$_SESSION['last']??null;
    $login = $auth->current();
    if ($login && !$post && $route==='/admin' && ($_GET['urna']??null)==='estado' && $ultimaAtividade!==null) {
        // A consulta automática da apresentação não prolonga a sessão do operador.
        $_SESSION['last']=$ultimaAtividade;
    }
    $token = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    if ($post && !hash_equals($token, field('csrf'))) {
        http_response_code(403);
        exit('Formulário expirado. Recarregue a página.');
    }
    if ($route === '/logout') {
        if ($login) $auth->audit($_SESSION['uid'], 'saida');
        $_SESSION = [];
        session_destroy();
        setcookie(session_name(), '', time()-3600, BASE_PATH . '/', '', !LOCAL, true);
        redirectTo('/');
    }
    if ($route === '/admin' && !$login) {
        if (!$post && is_string($_GET['evento']??null) && preg_match('/^[1-9][0-9]*$/D',$_GET['evento'])) {
            $_SESSION['retorno_avisos']=(int)$_GET['evento'];
        }
        redirectTo('/login');
    }
    $contaErro='';
    if ($route==='/login' && $login) redirectTo('/admin');
    $avisoSenha=$_SESSION['aviso_senha']??'';
    unset($_SESSION['aviso_senha']);
    if ($contaPost || ($recuperando && $post)) {
        try {
            if (field('acao')==='solicitar_codigo') {
                $auth->solicitar($database,trim(field('login')));
                $avisoSenha='Se a conta foi identificada, o código está na pasta privada. Solicitar novamente mantém o código enquanto estiver válido.';
            } else {
                $auth->trocar($database,$contaPost?$login:trim(field('login')),field($contaPost?'atual':'codigo'),
                    field('nova'),field('confirmacao'),$recuperando);
                $_SESSION=['geracao'=>$geracao,'aviso_senha'=>'Senha atualizada. Entre com a nova senha.'];
                session_regenerate_id(true);
                redirectTo('/login');
            }
        } catch (DomainException $e) {
            http_response_code(422);
            if ($contaPost) $contaErro=$e->getMessage();
            else $error=$e->getMessage();
        }
    } elseif ($route==='/login' && $post) {
        $retorno=$_SESSION['retorno_avisos']??0;
        if ($auth->attempt(trim(field('login')),field('password'))) {
            $_SESSION['geracao']=$geracao;
            redirectTo($retorno?'/admin?evento='.$retorno.'#avisos':'/admin');
        }
        if ($auth->espera) {
            http_response_code(429);
            header('Retry-After: '.$auth->espera);
            $error='Acesso temporariamente bloqueado.';
        } else {
            http_response_code(401);
            $error='Usuário ou senha incorretos. '.($auth->restantes===1?'Resta 1 tentativa.':'Restam '.$auth->restantes.' tentativas.');
        }
    }
}
if ($route === '/' || $route === '/admin') {
    $admin = $route === '/admin';
    $service = new Inscricoes($database->pdo);
    $events = $service->competicoes();
    $event = $events[0];
    if ($admin) {
        $selected = $post ? field('evento') : ($_GET['evento'] ?? '');
        foreach ($events as $item) {
            if ((string)$item['id'] === $selected) $event = $item;
        }
    }
    if ($admin && !$post && isset($_GET['evento']) && (string)$event['id']!==$selected) {
        http_response_code(404);
        exit('Competição não encontrada.');
    }
    if ($admin && ((!$post && isset($_GET['urna'])) || ($post && field('acao')==='urna'))) {
        $urna=new Urna($database->pdo,$event['id']);
        $home=BASE_PATH.'/';
        $urlUrna=$home.'admin?evento='.$event['id'].'&urna=';
        $pagina=$post?'controle':$_GET['urna'];
        if (!in_array($pagina,['controle','tela','estado'],true)) {
            http_response_code(404);
            exit('Tela inexistente.');
        }
        $previaUrna=null;
        $chaveUrna='recuperar_urna_'.$event['id'];
        if ($post) {
            try {
                if (field('evento')!==(string)$event['id']) throw new DomainException('Competição inválida.');
                $passo=field('passo');
                $dados=is_array($_POST['potes']??null)?$_POST['potes']:[];
                if ($passo==='prever_recuperacao') {
                    $atual=$urna->estado();
                    if ($atual['revisao']!==field('revisao')) throw new DomainException('Tela desatualizada. Confira o sorteio novamente.');
                    $previaUrna=$urna->prever($atual,field('origem'),is_array($_POST['ordem']??null)?$_POST['ordem']:[]);
                    $previaUrna['codigo']=bin2hex(random_bytes(16));
                    $previaUrna['usuario']=$_SESSION['uid'];
                    $_SESSION[$chaveUrna]=$previaUrna;
                } else {
                    if ($passo==='recuperar') {
                        $dados=$_SESSION[$chaveUrna]??null;
                        if (!$dados || $dados['usuario']!==$_SESSION['uid'] || !hash_equals($dados['codigo'],field('codigo_previa'))) {
                            throw new DomainException('Prévia indisponível ou substituída. Confira os grupos novamente.');
                        }
                        $previaUrna=$dados;
                    }
                    $urna->executar($_SESSION['uid'],$passo,field('revisao'),$dados,field($passo==='descartar'?'descarte':'confirmacao'));
                    unset($_SESSION[$chaveUrna]);
                    redirectTo('/admin?evento='.$event['id'].'&urna=controle');
                }
            } catch (DomainException $e) {
                http_response_code(422);
                $error=$e->getMessage();
            }
        }
        $estadoUrna=$urna->estado();
        if (($previaUrna['revisao']??null)!==$estadoUrna['revisao']) $previaUrna=null;
        if ($pagina==='estado') {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(Urna::tela($estadoUrna),JSON_THROW_ON_ERROR));
        }
        require dirname(__DIR__).'/app/Views/urna.php';
        exit;
    }
    $backupErro='';
    $backupNovo='';
    $restaurado=$admin && !empty($_SESSION['restaurado']);
    if ($admin) unset($_SESSION['restaurado']);
    $previaRestauro=[];
    $pedidoBackup=$admin && $post && in_array(field('acao'),['criar_backup','baixar_backup','prever_backup','restaurar_backup','cancelar_restauro'],true);
    if ($admin) {
        if ($pedidoBackup) {
            try {
                if (field('evento')!==(string)$event['id']) throw new DomainException('Atualize o painel.');
                $pendente=$_SESSION['restauracao']??[];
                unset($_SESSION['restauracao']);
                if (field('acao')==='cancelar_restauro') {
                    $auth->audit($_SESSION['uid'],'restauracao cancelada');
                    redirectTo('/admin?evento='.$event['id'].'#backup');
                }
                if (field('acao')==='prever_backup') {
                    $_SESSION['restauracao']=$restauracao->previa(field('copia'),$_SESSION['uid'],$event['id']);
                    redirectTo('/admin?evento='.$event['id'].'&revisar=1#revisar-backup');
                }
                if (field('acao')==='restaurar_backup') {
                    $restauracao->confirmar($pendente,$_SESSION['uid'],$event['id'],field('chave_restauro'),field('frase'),$login,field('senha_backup'));
                    $_SESSION=['uid'=>$_SESSION['uid'],'cred'=>$_SESSION['cred'],'last'=>time(),'geracao'=>$restauracao->ultima()[0],'restaurado'=>true];
                    session_regenerate_id(true);
                    redirectTo('/admin#backup');
                }
                if (field('acao')==='criar_backup') {
                    $nome=basename($database->backup());
                    $auth->audit($_SESSION['uid'],'backup_criado '.$nome);
                    $_SESSION['backup_novo']=$nome;
                    redirectTo('/admin?evento='.$event['id'].'#backup');
                }
                if (!$auth->reconfirmar($login,field('senha_backup'))) {
                    throw new DomainException('Não foi possível confirmar a senha. Após cinco erros, aguarde cinco minutos.');
                }
                $nome=field('copia');
                $stream=$database->abrirBackup($nome,$anterior);
                $auth->audit($_SESSION['uid'],'backup_download '.$nome);
                session_write_close();
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="lagodepedra-'.$nome.'"');
                header('Cache-Control: private, no-store');
                fpassthru($stream);
                fclose($stream);
                exit;
            } catch (DomainException $e) {
                $backupErro=$e->getMessage();
            } catch (Throwable $e) {
                $backupErro='Não foi possível concluir o backup. Verifique espaço, permissões da pasta privada e integridade do banco.';
            }
            if (field('acao')==='restaurar_backup') $auth->audit($_SESSION['uid'],'restauracao recusada');
            http_response_code(422);
        }
        if (!$post && isset($_GET['revisar'],$_SESSION['restauracao'])) {
            $p=$_SESSION['restauracao'];
            if ($p['evento']===$event['id'] && $p['uid']===$_SESSION['uid'] && $p['expira']>time()) $previaRestauro=$p;
            else $backupErro='Prévia vencida. Faça uma nova comparação.';
        }
        $backupNovo=$_SESSION['backup_novo']??'';
        unset($_SESSION['backup_novo']);
        try {
            $copias=$database->backupsRecentes($anterior);
        } catch (Throwable $e) {
            $copias=[];
            $backupErro='Pasta privada de backups indisponível. Confira as permissões no cPanel.';
        }
    }
    $contador=new Contagem($database->pdo,$event['id']);
    $avisos=new Avisos($database,$event['id']);
    $avisoErro='';
    $avisoMensagem=$admin?($_SESSION['avisos_'.$event['id']]??''):'';
    if ($admin) unset($_SESSION['avisos_'.$event['id']]);
    $acaoAvisos=$admin && $post && in_array(field('acao'),['salvar_avisos','teste_avisos','reenviar_avisos'],true);
    $enquete=new Enquete($database->pdo,$event['id']);
    $pollKey='votacao_'.$event['id'].($admin?'_admin':'_site');
    $pollNotice=$_SESSION[$pollKey]??'';
    unset($_SESSION[$pollKey]);
    $pollError='';
    $erroBot='';
    $pedidoBot=$admin && $post && in_array(field('acao'),['assistir','confirmar_pedido','completar_pedido','cancelar_pedido'],true);
    $draw = new Sorteio($database->pdo,$event['id']);
    $games = new Jogos($database->pdo,$event['id']);
    $flashKey = $admin ? 'admin_notice' : 'public_notice';
    $notice = $_SESSION[$flashKey] ?? '';
    unset($_SESSION[$flashKey]);
    if ($post && !$pedidoBackup && !$contaPost) {
        $notice = '';
        try {
            if (field('evento') !== (string)$event['id']) throw new DomainException('Competição alterada. Atualize a página.');
            if ($admin && field('acao')==='contagem') {
                $dadosContagem=[];
                foreach (['data_inicio','mostrar_inicio','mostrar_prazo',...array_keys(Contagem::TEXTOS)] as $k) $dadosContagem[$k]=field($k);
                $contador->salvar($dadosContagem,$_SESSION['uid']);
                $_SESSION[$flashKey]='Contagens atualizadas.';
                redirectTo('/admin?evento='.$event['id'].'&contagem=1#config-contagem');
            }
            if ($acaoAvisos) {
                try {
                    if (field('acao')==='salvar_avisos') {
                        $dadosAvisos=[];
                        foreach (['ativo','email','remetente','transporte','senha','host','porta','usuario',...array_keys(Avisos::TIPOS)] as $k)
                            $dadosAvisos[$k]=field('aviso_'.$k);
                        if ($dadosAvisos['transporte']==='smtp' && !isset($_POST['aviso_host'],$_POST['aviso_porta']))
                            throw new DomainException('Recarregue a página para conferir os novos campos SMTP.');
                        $avisos->configurar($dadosAvisos,$_SESSION['uid']);
                        $mensagem=$avisos->processar(true)?'Preferências salvas.':'Preferências salvas. Há avisos com falha de envio.';
                    } elseif (field('acao')==='teste_avisos') {
                        if (!$avisos->teste($_SESSION['uid'])) throw new DomainException($avisos->preferencias()['historico'][0]['resultado']);
                        $mensagem='Teste aceito pelo servidor de envio. Confira a caixa de entrada e o spam.';
                    } else {
                        if (!$avisos->processar(true)) throw new DomainException('Falha ao reenviar. Confira a configuração de e-mail.');
                        $mensagem='Avisos processados.';
                    }
                    $_SESSION['avisos_'.$event['id']]=$mensagem;
                    redirectTo('/admin?evento='.$event['id'].'#avisos-email');
                } catch (DomainException $e) { throw $e; }
                catch (Throwable) { throw new DomainException('Não foi possível salvar os avisos. Verifique a pasta privada.'); }
            }
            if ($pedidoBot) {
                Pedidos::processar($database->pdo,$event,$draw,$games);
                if (field('acao')==='confirmar_pedido') $avisos->processar();
                redirectTo('/admin?evento='.$event['id'].'#assistente');
            }
            if ((!$admin && field('acao')==='votar') || ($admin && in_array(field('acao'),
                ['abrir_enquete','encerrar_enquete','publicar_enquete','ocultar_enquete','convite'],true))) {
                $codigo=$enquete->executar(field('acao'),$admin ? $_SESSION['uid'] : null,(int)field('registro'),field('codigo'),field('opcao'));
                $_SESSION[$pollKey]=$codigo!==null
                    ? 'Código da inscrição #'.(int)field('registro').' · '.$codigo
                    : ($admin ? 'Enquete atualizada.' : 'Seu voto foi registrado. Obrigado!');
                redirectTo(($admin ? '/admin?evento='.$event['id'] : '/').'#enquete');
            }
            if ($admin && in_array(field('acao'),['programar','mover','placar','avancar','eliminatoria','homologar'],true)) {
                $data=[];
                foreach (['acao','versao','revisao','formato','inicio','campos','inativos','bloco','descanso','partida','campo','ga','gb','almoco','retorno','pa','pb','fase'] as $k) $data[$k]=field($k);
                $games->executar($data,$_SESSION['uid']);
                $_SESSION['jogos']='Tabela atualizada.';
                redirectTo('/admin?evento='.$event['id'].'#jogos');
            }
            if ($admin && in_array(field('acao'),['ranking','sortear','ajustar','publicar'],true)) {
                $csv = '';
                if (field('acao') === 'ranking') {
                    $file = $_FILES['ranking'] ?? [];
                    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || $file['size'] > 262144 || !is_uploaded_file($file['tmp_name'])) {
                        throw new DomainException('Escolha um CSV de até 256 KiB.');
                    }
                    $csv = file_get_contents($file['tmp_name']);
                }
                $draw->executar(field('acao'),$_SESSION['uid'],(int)field('versao'),is_array($_POST['grupo'] ?? null) ? $_POST['grupo'] : [],$csv);
                $_SESSION[$flashKey] = match(field('acao')) {
                    'publicar'=>'Grupos publicados.', 'ranking'=>'Ranking importado.', default=>'Prévia salva. Confira os grupos antes de publicar.'
                };
                redirectTo('/admin?evento='.$event['id'].'#sorteio');
            }
            $data = [];
            foreach (['nome','apelido','cidade','whatsapp','limite','prazo','registro','outro','comparacao'] as $key) {
                $data[$key] = field($key);
            }
            $id = $service->executar($event['id'],field('acao'),$data,$admin ? $_SESSION['uid'] : null);
            $avisos->processar();
            if ($admin && in_array(field('acao'),['distintos','cancelar_duplicada'],true)) {
                $_SESSION[$flashKey]=field('acao')==='distintos' ? 'Participantes marcados como distintos.' : 'Inscrição mais recente cancelada. Original preservada.';
                redirectTo('/admin?evento='.$id.'#duplicidades');
            }
            if ($admin && field('acao')==='editar_inscricao') {
                $_SESSION[$flashKey]='Inscrição #'.(int)$data['registro'].' atualizada.';
                redirectTo('/admin?evento='.$id.'&editado='.(int)$data['registro'].'#inscrito-'.(int)$data['registro']);
            }
            $_SESSION[$flashKey] = $admin ? 'Alteração registrada.' : 'Solicitação recebida. A confirmação depende da organização.';
            redirectTo($admin ? '/admin?evento='.$id : '/#inscricoes');
        } catch (PDOException $e) {
            if (!str_contains($e->getMessage(),'placares_registrados')) throw $e;
            http_response_code(422);
            $error='Já há resultados. Os grupos e participantes confirmados precisam ser preservados.';
        } catch (DomainException $e) {
            http_response_code(422);
            if ($acaoAvisos) $avisoErro=$e->getMessage();
            elseif ($pedidoBot) $erroBot=$e->getMessage();
            elseif (field('acao')==='votar') $pollError=$e->getMessage();
            else $error = $e->getMessage();
        }
    }
    $published = $draw->grupos('publicado');
    $viceAoVivo=$published && (new Urna($database->pdo,$event['id']))->estado()['modo']==='publicado';
    [$agenda,$matches]=$published ? $games->dados($published[1][1]['id']) : [null,[]];
    $chaves=$agenda ? $games->chaves($agenda['sorteio_id']) : [];
    $lists = $service->listas($event,$admin);
    if ($admin && ($post || !isset($_GET['relatorio']))) {
        $pares=$service->duplicidades($event['id']);
        $resumoAvisos=Avisos::painel($event,$lists);
        $preferencias=null;
        try {
            if (!$post) $avisos->processar();
            $preferencias=$avisos->preferencias();
        } catch (Throwable) { $avisoErro='Confira os arquivos de avisos na pasta privada.'; }
    }
    $poll=$enquete->dados();
    if ($admin && !$post && isset($_GET['relatorio'])) {
        $tipo=$_GET['relatorio'];
        if (!is_string($tipo) || !isset(Relatorios::TIPOS[$tipo])) {
            http_response_code(404);
            exit('Relatório não encontrado.');
        }
        $relatorios=new Relatorios($database->pdo,$event['id']);
        [$cols,$rows]=$relatorios->gerar($tipo,$lists,$published,$matches,$chaves,$agenda,$poll);
        if (($_GET['formato']??'')==='csv') $relatorios->csv($tipo,$cols,$rows);
        require dirname(__DIR__).'/app/Views/relatorio.php';
        exit;
    }
    $contagem=$contador->ler();
    $agora=time();
    $fimInscricoes=strtotime($event['prazo'])+60;
    $inicio=$contagem['data_inicio']!=='' ? strtotime($contagem['data_inicio']) : ($matches ? min(array_column($matches,'horario')) : null);
    $finalizado=!empty($agenda['homologada']);
    if (!$admin && !$post && isset($_GET['calendario'])) {
        if (!$inicio || !$event['destaque'] || $_GET['calendario']!==(string)$event['id']) {
            http_response_code(404);
            exit('Calendário indisponível.');
        }
        header('Content-Type: text/calendar; charset=UTF-8');
        header('Content-Disposition: attachment; filename="torneio-'.$event['id'].'.ics"');
        exit(Contagem::calendario($event,$inicio));
    }
    $open = Inscricoes::aberto($event);
    $deadline = (new DateTimeImmutable($event['prazo']))->format('d/m/Y H:i');
}
require dirname(__DIR__) . '/app/Views/base.php';