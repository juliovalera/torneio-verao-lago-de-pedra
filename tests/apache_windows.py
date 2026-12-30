import secrets, urllib.parse
import sys, zipfile, tempfile, pathlib, subprocess, shutil, socket, os, time, http.client, re
from pathlib import Path
os.chdir(Path(__file__).resolve().parents[1])
base=Path('C:/Program Files/NetMake/v9-php81/components')
a=base/'apache'
php=base/'php'
cpanel='--cpanel' in sys.argv
if cpanel: sys.argv.remove('--cpanel')
adicional='--adicional' in sys.argv
if adicional:
    assert cpanel
    sys.argv.remove('--adicional')
browser_test='--letras' in sys.argv
if browser_test: sys.argv.remove('--letras')
existing='--banco-existente' in sys.argv
if existing:
    sys.argv.remove('--banco-existente')
    assert cpanel and len(sys.argv)==2
upgrade='--atualizar' in sys.argv
if upgrade:
    sys.argv.remove('--atualizar')
    assert cpanel and len(sys.argv)==3
    previous=sys.argv.pop(1)
with tempfile.TemporaryDirectory(prefix="lago-apache-") as tmp:
    temp=Path(tmp)
    www=temp/('projetos.tec.br' if adicional else 'public_html' if cpanel else 'www')
    route='/projetos/lagodepedra/'
    root=www/route.strip('/')
    root.mkdir(parents=True)
    files={p.removeprefix('deploy/'):Path(p) for p in Path('deploy/manifesto.txt').read_text().splitlines()}
    if len(sys.argv)>1:
        with zipfile.ZipFile(sys.argv[1]) as package:
            if sorted(package.namelist())!=sorted(files) or package.testzip():
                raise ValueError('Manifesto ou CRC invalido')
            for dest,source in files.items():
                if package.read(dest)!=source.read_bytes():
                    raise ValueError(dest)
            if not upgrade: package.extractall(root)
        print(len(files),'arquivos conferidos')
    else:
        for dest,source in files.items():
            target=root/dest
            target.parent.mkdir(parents=True,exist_ok=True)
            shutil.copy(source,target)
    if upgrade:
        with zipfile.ZipFile(previous) as package:
            assert set(package.namelist())<=set(files) and package.testzip() is None
            package.extractall(root)
    (root/'dummy.sqlite').write_text('teste')
    (root/'backups').mkdir()
    (root/'backups/copia.txt').write_text('teste')
    env=dict(os.environ,LAGO_ENV='test',LAGO_DATA=(temp/'private').as_posix(),LAGO_BASE=route[:-1])
    env.pop('OPENAI_API_KEY',None)
    ini=temp/'php.ini'
    ini.write_text(f'extension_dir="{php.as_posix()}/ext"\nextension=pdo_sqlite\nsession.save_path="{temp.as_posix()}"\ndisplay_errors=Off\n')
    if cpanel: env.pop('LAGO_DATA',None)
    for command in ([] if cpanel else ['check','install','migrate','backup']):
        subprocess.run([str(php/'php.exe'),'-c',str(ini),'bin/console.php',command],cwd=root,env=env,check=True)
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        port=sock.getsockname()[1]
    conf=temp/'httpd.conf'
    t=temp.as_posix()
    conf.write_text(f'''ServerRoot "{a.as_posix()}"
PidFile "{t}/httpd.pid"
Listen 127.0.0.1:{port}
ServerName 127.0.0.1
ErrorLog "{t}/error.log"
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule mime_module modules/mod_mime.so
LoadModule dir_module modules/mod_dir.so
LoadModule alias_module modules/mod_alias.so
LoadModule actions_module modules/mod_actions.so
LoadModule cgi_module modules/mod_cgi.so
LoadModule env_module modules/mod_env.so
SetEnv PHPRC "{t}"
SetEnv LAGO_DATA "{t}/private"
SetEnv LAGO_ENV test
SetEnv LAGO_BASE "{route[:-1]}"
ScriptAlias /php-handler "{php.as_posix()}/php-cgi.exe"
<Directory "{php.as_posix()}">
 Require all granted
</Directory>
Action lago-php /php-handler
DocumentRoot "{www.as_posix()}"
<Directory />
 Require all denied
</Directory>
<Directory "{www.as_posix()}">
 AllowOverride All
 Require all granted
 Options +ExecCGI +FollowSymLinks
 DirectoryIndex index.php
 <FilesMatch "\\.php$">
  SetHandler lago-php
 </FilesMatch>
</Directory>
''')
    if cpanel:
        conf.write_text(conf.read_text().replace(f'SetEnv LAGO_DATA "{t}/private"',''))
    subprocess.run([str(a/"bin/httpd.exe"),"-d",a.as_posix(),"-t","-f",conf.as_posix()],cwd=temp,check=True)
    proc=subprocess.Popen([str(a/'bin/httpd.exe'),"-d",a.as_posix(),'-X','-f',conf.as_posix()],env=env,cwd=temp,creationflags=subprocess.CREATE_NO_WINDOW)
    try:
        for i in range(50):
            if proc.poll()!=None: raise Exception(proc.returncode)
            try:
                socket.create_connection(('127.0.0.1',port),.2).close()
                break
            except OSError: time.sleep(.1)
        if cpanel:
            def request_page(path,expected,form=None,cookie=''):
                conn=http.client.HTTPConnection('127.0.0.1',port,timeout=8)
                conn.request('POST' if form else 'GET',route+path,urllib.parse.urlencode(form) if form else None,
                             {'Cookie':cookie,'Content-Type':'application/x-www-form-urlencoded'})
                r=conn.getresponse()
                body=r.read()
                conn.close()
                print(path,r.status)
                if r.status!=expected: raise ValueError(body[:240])
                return r,body
            private=temp/'lagodepedra-private'
            db=private/'lago.sqlite'
            assert request_page('',303)[0].getheader('Location')==route+'instalar'
            r,page=request_page('instalar',200)
            cookie=r.getheader('Set-Cookie').split(';')[0]
            assert private.resolve().parent==www.parent.resolve() and not private.resolve().is_relative_to(www.resolve())
            target='index.php?acao=instalar'
            assert ('action="'+route+target+'"').encode() in page
            assert 'path='+route+';' in r.getheader('Set-Cookie')
            log=private/'diagnostico-instalacao.log'
            request_page('desconhecida',404,dict(login='teste'))
            assert 'rota_desconhecida' in log.read_text()
            request_page(target,404)
            code=(private/'codigo-instalacao.txt').read_text()
            assert len(code)==32 and code.encode() not in page and not db.exists()
            def token(page): return re.search(rb'name="csrf" value="([a-f0-9]+)"',page).group(1).decode()
            password=secrets.token_hex(14)
            form=dict(csrf=token(page),codigo=code,login='editor',senha=password,confirmacao=password)
            request_page(target,403,dict(form,csrf='x'),cookie)
            assert 'sessao_invalida' in log.read_text()
            request_page('instalar',403,dict(form,csrf='x'),cookie)
            request_page(target,422,dict(form,codigo='x'),cookie)
            request_page(target,422,dict(form,confirmacao='x'),cookie)
            request_page(target,422,dict(form,login='x'),cookie)
            assert not db.exists()
            trace=log.read_text()
            assert 'validacao_recusada' in trace and all(x not in trace for x in [code,password,form['csrf'],'editor'])
            assert request_page(target,303,form,cookie)[0].getheader('Location')==route+'login'
            assert db.exists() and not (private/'codigo-instalacao.txt').exists()
            before=db.read_bytes()
            request_page(target,404,form,cookie)
            request_page('instalar',404,form,cookie)
            request_page('instalar',404)
            assert before==db.read_bytes()
            r,page=request_page('login',200)
            assert ('action="'+route+'index.php?acao=login"').encode() in page
            for key,source,mime in [('estilo','public/style.css','text/css'),('escudo','logo/escudo2.png','image/png'),
                                    ('relatorio','public/relatorio.js','text/javascript'),('relogio','public/relogio.js','text/javascript')]:
                endpoint='index.php?recurso='+key
                if key in ('estilo','escudo'):
                    assert (route+endpoint).encode() in page
                res,raw=request_page(endpoint,200)
                assert res.getheader('Content-Type').split(';')[0]==mime
                assert raw==(root/source).read_bytes()
            request_page('index.php?recurso=desconhecido',404)
            request_page('index.php?acao=admin',404)
            request_page('index.php?acao=admin',403,dict(csrf='x'))
            request_page('index.php?acao=site',403,dict(csrf='x'))
            r,_=request_page('index.php?acao=login',303,dict(csrf=token(page),login='editor',password=password),r.getheader('Set-Cookie').split(';')[0])
            assert r.getheader('Location')==route+'admin'
            session=r.getheader('Set-Cookie').split(';')[0]
            dashboard=request_page('admin',200,cookie=session)[1]
            assert b'<strong>editor</strong>' in dashboard
            assert b'index.php?acao=admin' in dashboard
            auth=dict(csrf=token(dashboard),evento='1')
            entry=dict(auth,acao='inscrever',nome='Nome Teste',apelido='Inicial',cidade='Cidade Teste',whatsapp='11999998888')
            request_page('index.php?acao=admin',303,entry,session)
            if existing:
                request_page('index.php?acao=logout',303,dict(csrf=token(dashboard)),session)
            # Instalação temporária, isolada da competição dos testes de recuperação.
            recuperar_ensaio=upgrade and Path(previous).name=='lagodepedra-v1.0.16.zip'
            validar_ensaio=recuperar_ensaio or (upgrade and Path(previous).name=='lagodepedra-v1.0.15.zip')
            if validar_ensaio:
                import json, sqlite3
                banco=sqlite3.connect(db)
                with banco:
                    banco.execute("INSERT INTO competicoes(nome,limite,prazo) VALUES ('Teste de promoção',20,'2099-01-01T00:00')")
                    for i in range(20):
                        banco.execute("INSERT INTO inscricoes(competicao_id,nome,apelido,whatsapp,cidade,estado) VALUES (2,?,?,?,'Teste','confirmada')",
                                      ('Teste '+str(i),'Atleta '+str(i),'1190000%04d'%i))
                banco.close()
                def estado_urna():
                    return json.loads(request_page('admin?evento=2&urna=estado',200,cookie=session)[1])
                def comando_urna(passo,esperado=303,**extras):
                    post=dict(auth,evento='2',acao='urna',passo=passo,revisao=estado_urna()['revisao'])
                    post.update(extras)
                    return request_page('index.php?acao=admin',esperado,post,session)
                comando_urna('preparar',**{'potes[%d]'%(k+2):str(k//4+1) for k in range(20)})
                comando_urna('ensaio')
                for _ in range(20): comando_urna('retirar')
                salvo=estado_urna()
                assert salvo['modo']=='ensaio' and len(salvo['ordem'])==20
                print('OK ensaio completo gerado em',previous)
                if recuperar_ensaio:
                    comando_urna('descartar',descarte='DESCARTAR')
                    assert estado_urna()['modo']=='preparo'
            if upgrade or existing:
                before=db.read_bytes()
                with zipfile.ZipFile(sys.argv[1]) as package:
                    package.extractall(root)
                assert db.read_bytes()==before
                assert request_page('index.php?recurso=estilo',200)[1]==Path('public/style.css').read_bytes()
                print('OK atualizacao preservou banco anterior')
                if validar_ensaio:
                    controle=request_page('admin?evento=2&urna=controle',200,cookie=session)[1]
                    if recuperar_ensaio:
                        assert estado_urna()['modo']=='preparo'
                        origem=re.search(rb'name="origem" value="([0-9]+)"',controle)[1].decode()
                        preview=comando_urna('prever_recuperacao',200,origem=origem)[1]
                        codigo=re.search(rb'name="codigo_previa" value="([a-f0-9]+)"',preview)[1].decode()
                        comando_urna('recuperar',422,confirmacao='RECUPERAR',codigo_previa='invalido')
                        assert estado_urna()['modo']=='preparo'
                        comando_urna('recuperar',confirmacao='RECUPERAR',codigo_previa=codigo)
                        print('OK ensaio descartado na 1.0.16 recuperado do historico com previa')
                    else:
                        assert b'Oficializar este sorteio' in controle
                        comando_urna('descartar',422)
                        comando_urna('oficializar',422,confirmacao='oficializar')
                        comando_urna('oficializar',403,csrf='x',confirmacao='OFICIALIZAR')
                        comando_urna('publicar',422,confirmacao='PUBLICAR')
                        assert estado_urna()==salvo
                        comando_urna('oficializar',confirmacao='OFICIALIZAR')
                    oficial=estado_urna()
                    assert oficial['modo']=='oficial' and oficial['potes']==salvo['potes'] and oficial['ordem']==salvo['ordem']
                    comando_urna('oficializar',422,revisao=salvo['revisao'],confirmacao='OFICIALIZAR')
                    comando_urna('descartar',422,descarte='DESCARTAR')
                    comando_urna('retirar',422)
                    banco=sqlite3.connect(db)
                    assert not banco.execute("SELECT id FROM sorteios WHERE competicao_id=2").fetchall()
                    comando_urna('publicar',confirmacao='PUBLICAR')
                    linhas=banco.execute("SELECT t.grupo,t.pote,i.apelido FROM sorteio_itens t JOIN inscricoes i ON i.id=t.inscricao_id WHERE t.competicao_id=2 ORDER BY t.pote,t.grupo").fetchall()
                    assert linhas==[(i%4+1,i//4+1,nome) for i,nome in enumerate(salvo['ordem'])]
                    assert banco.execute("SELECT count(*) FROM auditoria WHERE competicao_id=2 AND acao LIKE ?",('%recuperar%' if recuperar_ensaio else '%oficializar%',)).fetchone()[0]==1
                    banco.close()
                    print('OK 1.0.17 preservou as 20 posicoes e os 5 potes, oficializou, auditou e publicou')
                if upgrade:
                    request_page('index.php?acao=logout',303,dict(csrf=token(dashboard)),session)
                request_page('admin',303,cookie=session)
                r,loginPage=request_page('login',200)
                password=secrets.token_hex(14)
                anonymous=r.getheader('Set-Cookie').split(';')[0]
                reset=dict(acao='solicitar_codigo',csrf=token(loginPage))
                request_page('index.php?acao=login',200,reset,anonymous)
                recovery=(private/'recuperacao-1.txt').read_text().splitlines()[0]
                request_page('index.php?acao=login',303,dict(reset,acao='redefinir',codigo=recovery,nova=password,confirmacao=password),anonymous)
                assert not (private/'recuperacao-1.txt').exists()
                r,loginPage=request_page('login',200)
                r,_=request_page('index.php?acao=login',303,dict(login='editor',password=password,csrf=token(loginPage)),r.getheader('Set-Cookie').split(';')[0])
                session=r.getheader('Set-Cookie').split(';')[0]
                dashboard=request_page('admin',200,cookie=session)[1]
                auth=dict(csrf=token(dashboard),evento='1')
                print('OK recuperacao pelo arquivo privado apos atualizar')
            panel=request_page('admin',200,cookie=session)[1]
            assert b'Pedidos em aberto (1)' in panel and b'href="#inscrito-1"' in panel
            assert b'aviso_email' not in request_page('',200)[1]
            assert b'index.php?acao=admin#avisos-email' in panel
            print('OK central com pendencia anterior')
            for name,path in [('inicio',''),('login','login'),('painel','admin'),('relatorio','admin?evento=1&relatorio=participantes')]:
                html=request_page(path,200,cookie=session if name in ('painel','relatorio') else '')[1]
                assert b'index.php?recurso=letras' in html and b'data-font="up"' in html and 'Versão 1.0.17'.encode() in html
                if browser_test:
                    (www/(name+'.html')).write_bytes(html.replace(b'</head>',b'<script src="/voz-test.js"></script></head>'))
            res,ics=request_page('?calendario=1',200)
            assert res.getheader('Content-Type').startswith('text/calendar') and b'DTSTART:20270123T120000Z' in ics
            assert request_page('index.php?recurso=contador',200)[1]==Path('public/contador.js').read_bytes()
            print('OK calendario e contadores')
            res,voice=request_page('index.php?recurso=voz',200)
            assert res.getheader('Content-Type').startswith('text/javascript') and voice==Path('public/voz.js').read_bytes()
            res,js=request_page('index.php?recurso=letras',200)
            assert res.getheader('Content-Type').startswith('text/javascript') and js==Path('public/letras.js').read_bytes()
            assert b'Criar backup agora' in panel
            request_page('index.php?acao=admin',303,dict(auth,acao='criar_backup'),session)
            backupPage=request_page('admin',200,cookie=session)[1]
            file=re.search(rb'<option value="([0-9]{8}-[0-9]{6}-[a-f0-9]{12}\.sqlite)" selected',backupPage).group(1).decode()
            download=dict(auth,acao='baixar_backup',copia=file,senha_backup=password)
            res,raw=request_page('index.php?acao=admin',200,download,session)
            assert res.getheader('Content-Type')=='application/octet-stream'
            assert 'attachment;' in res.getheader('Content-Disposition') and 'no-store' in res.getheader('Cache-Control')
            assert raw==(private/'backups'/file).read_bytes() and raw.startswith(b'SQLite format 3')
            request_page('backups/'+file,403)
            print('OK backup privado e download autenticado')
            assert b'Editar inscri' in panel and b'value="editar_inscricao"' in panel and b'value="Inicial"' in panel
            updated=dict(entry,csrf=token(panel),acao='editar_inscricao',registro='1',apelido='Atualizado')
            result,_=request_page('index.php?acao=admin',303,updated,session)
            location=result.getheader('Location')
            assert location==route+'admin?evento=1&editado=1#inscrito-1'
            assert b'value="Atualizado"' in request_page('admin?evento=1&editado=1',200,cookie=session)[1]
            print('OK editar inscricao no painel')
            def restore(name,session,csrf):
                form=dict(acao='prever_backup',csrf=csrf,copia=name,evento='1')
                request_page('index.php?acao=admin',303,form,session)
                review=request_page('admin?evento=1&revisar=1',200,cookie=session)[1]
                assert b'value="restaurar_backup" disabled' in review
                key=re.search(rb'name="chave_restauro" value="([a-f0-9]+)"',review)[1].decode()
                if browser_test:
                    (www/'revisao.html').write_bytes(review)
                form=dict(acao='restaurar_backup',evento='1',chave_restauro=key,csrf=csrf,senha_backup=password,frase='CONFIRMO A RESTAURAÇÃO')
                result,_=request_page('index.php?acao=admin',303,form,session)
                session=result.getheader('Set-Cookie').split(';')[0]
                current=request_page('admin',200,cookie=session)[1]
                assert b'Recuperar estado anterior' in current
                return session,current
            session,current=restore(file,session,token(dashboard))
            assert b'value="Inicial"' in current and b'value="Atualizado"' not in current
            if browser_test:
                browserLogin,formLogin=request_page('login',200)
                tempCookie=browserLogin.getheader('Set-Cookie').split(';')[0]
                for attempt in range(5):
                    _,blocked=request_page('index.php?acao=login',401 if attempt<4 else 429,dict(login='teste_local',password='incorreta',csrf=token(formLogin)),tempCookie)
                    if attempt==0: assert b'Restam 4' in blocked
                (www/'bloqueado.html').write_bytes(blocked)
                (www/'recuperar.html').write_bytes(request_page('login?recuperar=1',200)[1])
                shutil.copy('tests/voz.js',www/'voz-test.js')
                shutil.copy('tests/letras.html',www/'letras.html')
                chrome='C:/Program Files/Google/Chrome/Application/chrome.exe'
                test=subprocess.run([chrome,'--headless','--no-first-run','--disable-background-networking',
                    '--user-data-dir='+str(temp/'chrome'),'--dump-dom','--virtual-time-budget=12000',
                    f'http://127.0.0.1:{port}/letras.html'],capture_output=True,timeout=35,creationflags=subprocess.CREATE_NO_WINDOW)
                assert b'<body>LETRAS_OK</body>' in test.stdout, (test.stdout[:850],test.stderr[-400:])
                print('OK letras e persistencia no Chrome')
                request_page('admin?evento=1&urna=tela',303)
                tela=request_page('admin?evento=1&urna=tela',200,cookie=session)[1]
                assert b'csrf' not in tela and b'11999998888' not in tela
                assert request_page('index.php?recurso=urna',200)[1]==Path('public/urna.js').read_bytes()
                (www/'tela.html').write_bytes(tela.replace(b'</head>',b'<script src="/urna-test.js"></script></head>'))
                shutil.copy('tests/urna.js',www/'urna-test.js')
                test=subprocess.run([chrome,'--headless','--no-first-run','--disable-background-networking',
                    '--user-data-dir='+str(temp/'chrome'),'--dump-dom','--virtual-time-budget=10500','--window-size=1366,768',
                    f'http://127.0.0.1:{port}/tela.html'],capture_output=True,timeout=35,creationflags=subprocess.CREATE_NO_WINDOW)
                assert b'<body>URNA_OK</body>' in test.stdout, test.stdout[-650:]
                print('OK apresentacao, animacao, pausa e retomada no Chrome')
            previous=re.search(rb'name="copia" value="([^"]+.sqlite)"',current)[1].decode()
            session,current=restore(previous,session,token(current))
            assert b'value="Atualizado"' in current
            print('OK restauracao e recuperacao do estado anterior')
            assert request_page('index.php?acao=logout',303,dict(csrf=token(current)),session)[0].getheader('Location')==route
            print('OK instalacao cPanel e login sem LAGO_DATA')
        for path,code in [('CHANGELOG.md',403),('bin/console.php',403),('',200),('style.css',200),('escudo.png?v=2',200),('admin',303),('login',200),('config/app.php',403),('app/Core/Auth.php',403),('database/migrations/001_admin.sql',403),('dummy.sqlite',403),('backups/copia.txt',403),('public/index.php',403),('nao-existe',404)]:
            conn=http.client.HTTPConnection('127.0.0.1',port,timeout=5)
            conn.request('GET',route+path)
            resp=conn.getresponse()
            data=resp.read()
            print(path or '/',resp.status,len(data))
            if resp.status!=code: raise Exception(data[:200])
            if not path: assert b'Inscri' in data
            if path=='admin': assert resp.getheader('Location')==route+'login'
            if path=='login':
                assert b'name="csrf"' in data
                cookie=resp.getheader('Set-Cookie')
                assert 'HttpOnly' in cookie and 'SameSite=Strict' in cookie and 'path='+route in cookie
                assert 'no-store' in resp.getheader('Cache-Control')
                assert "frame-ancestors 'none'" in resp.getheader('Content-Security-Policy')
            conn.close()
    finally:
        if proc.poll() is None:
            proc.terminate()
            proc.wait()
        time.sleep(.6)
        if (temp/'error.log').exists(): print((temp/'error.log').read_text(errors='replace')[-900:])