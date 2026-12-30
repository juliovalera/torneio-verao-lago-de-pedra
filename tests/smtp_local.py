"""Exercita Correio em SMTPS no loopback com caixa fictícia e certificado temporário."""
from pathlib import Path
import sys, tempfile, subprocess, socket, ssl, os, shutil, threading, email, email.policy, base64
php=Path(shutil.which('php'))
openssl=shutil.which('openssl') or 'C:/Program Files/Git/usr/bin/openssl.exe'
with tempfile.TemporaryDirectory(prefix='lago-smtp-') as directory, socket.socket() as server:
    cert=Path(directory)/'local.pem'
    key=Path(directory)/'local.key'
    config=Path(directory)/'openssl.cnf'
    config.write_text('[req]\ndistinguished_name=dn\nx509_extensions=ext\n[dn]\n[ext]\nsubjectAltName=IP:127.0.0.1\nbasicConstraints=critical,CA:TRUE\n')
    subprocess.run([openssl,'req','-x509','-newkey','rsa:2048','-nodes','-days','1','-config',str(config),'-subj','/CN=127.0.0.1','-keyout',str(key),'-out',str(cert)],check=True,capture_output=True)
    tls=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    tls.load_cert_chain(cert,key)
    port=587 if '--starttls' in sys.argv else 465
    server.bind(('127.0.0.1',port))
    server.settimeout(12)
    server.listen(1)
    received=[]
    def serve():
        raw=server.accept()[0]
        raw.settimeout(10)
        if port==587:
            with raw.makefile('rb') as f:
                raw.sendall(b'220 localhost\r\n')
                assert f.readline().startswith(b'EHLO')
                raw.sendall(b'250-localhost\r\n250 STARTTLS\r\n')
                assert f.readline().strip()==b'STARTTLS'
                raw.sendall(b'220 Ready\r\n')
        with tls.wrap_socket(raw,server_side=True) as conn:
            conn.settimeout(10)
            f=conn.makefile('rb')
            def reply(line): conn.sendall(line+b'\r\n')
            if port==465: reply(b'220 localhost')
            assert f.readline().startswith(b'EHLO')
            reply(b'250-localhost')
            reply(b'250 AUTH PLAIN')
            assert f.readline().strip()==b'AUTH PLAIN'
            reply(b'334 ')
            assert base64.b64decode(f.readline())==b'\0login@example.org\0senha-local'
            if '--recusar' in sys.argv:
                reply(b'535 Invalid credentials')
                return
            reply(b'235 OK')
            assert f.readline().strip()==b'MAIL FROM:<torneio@example.org>'
            reply(b'250 OK')
            assert f.readline().strip()==b'RCPT TO:<admin@example.org>'
            reply(b'250 OK')
            assert f.readline().strip()==b'DATA'
            reply(b'354 Continue')
            data=b''
            while True:
                line=f.readline()
                assert line
                if line==b'.\r\n': break
                data+=line
            received.append(email.message_from_bytes(data,policy=email.policy.default))
            reply(b'250 OK')
            if f.readline().strip()==b'QUIT': reply(b'221 Bye')
    worker=threading.Thread(target=serve)
    worker.start()
    script="""define('LOCAL',false);require 'app/Services/Correio.php';
    $ok=Correio::enviar(['email'=>'admin@example.org','remetente'=>'torneio@example.org','transporte'=>'smtp','senha'=>'senha-local','usuario'=>'login@example.org','porta'=>'PORT'],'Inscrição','Aviso de confirmação',$erro);
    if (getenv('RECUSAR')) exit(!$ok && str_contains($erro,'Autenticação recusada')?0:1);
    exit($ok?0:1);""".replace('PORT',str(port))
    env=dict(os.environ,RECUSAR=str(int('--recusar' in sys.argv)),LAGO_SMTP_HOST='127.0.0.1',NO_PROXY='*',no_proxy='*')
    result=subprocess.run([str(php),'-n','-d','extension_dir='+str(php.parent/'ext'),'-d','extension=curl','-d','curl.cainfo='+str(cert)],input=('<?php '+script).encode(),env=env,timeout=15)
    worker.join()
    if '--recusar' in sys.argv:
        assert result.returncode==0 and not received
        print('OK autenticação recusada sem mensagem enviada')
        sys.exit()
    assert result.returncode==0 and received
    assert received[0]['Subject']=='Inscrição' and received[0].get_content()=='Aviso de confirmação', (received[0]['Subject'],received[0].get_content())
    print(port,'OK SMTP TLS local com autenticação, destinatário e texto em UTF-8')