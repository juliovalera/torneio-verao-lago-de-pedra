# Publicação em hospedagem compartilhada

Destino: https://projetos.tec.br/projetos/lagodepedra/

## Atualização das versões 1.0.3 a 1.0.17 para 1.0.18

Preserve uma cópia dos arquivos atuais e um backup íntegro do banco fora da raiz pública. Extraia lagodepedra-v1.0.18.zip na pasta projetos.tec.br/projetos/lagodepedra, substituindo os arquivos do sistema. Remova o ZIP do servidor. Mantenha lagodepedra-private intacta. Não execute o instalador. Não há migração de banco nesta versão.

Abra [o login](https://projetos.tec.br/projetos/lagodepedra/login) e recarregue com Ctrl+F5. Confira a aparência, o escudo e o acesso com o administrador existente. Na seção Inscrições, abra Editar e confira se os dados aparecem preenchidos. Feche o formulário sem salvar para manter os dados originais. Os recursos usam index.php?recurso=estilo, escudo, letras, voz, relogio, contador, hora, urna ou relatorio. Os formulários POST usam index.php?acao= com destinos fixos e a validação de sessão original.

Se a central já voltou à Preparação, mantenha os potes atuais. Abra **Recuperar sorteio anterior** e confira o ensaio compatível ou use **Reconstruir grupos manualmente**. Compare as 20 posições com a captura. Na prévia, digite RECUPERAR e clique em **Recuperar e oficializar**. O resultado aparece na apresentação. Depois, digite PUBLICAR e clique em **Publicar grupos no site**.

Se o sorteio válido ficou em modo Ensaio, não volte aos potes. Preserve a imagem, faça backup e confira os quatro grupos no painel atualizado. Com 20/20, digite OFICIALIZAR e clique em **Oficializar este sorteio**. Confira o modo Oficial, digite PUBLICAR e clique em **Publicar grupos no site**. Não inicie outro sorteio.

Para um novo sorteio, no painel da competição de 20 vagas, abra **Central de Sorteio ao Vivo**. Confira os potes sugeridos antes de salvar, incluindo Leandrin no Pote 2. A segunda janela deve mostrar apenas a apresentação. Faça um ensaio, confira a imagem e o áudio na chamada e encerre o ensaio antes de iniciar o sorteio oficial. O procedimento completo está no [manual](manual.md). A versão não substitui participantes automaticamente.

Em **Contagem regressiva e calendário**, confira o início da competição. Em **Editar competição**, confira o prazo de inscrições. Os horários são de Brasília. Confira a página inicial e abra **Adicionar ao calendário** para baixar o arquivo .ics antes do início do torneio. Nenhum ajuste nos avisos por e-mail é necessário.

Na Central de notificações, abra **Verificar duplicidades** e revise as coincidências antigas. A atualização não cancela inscrições. O aviso de revisão por e-mail, se ativo, também inclui pares a conferir.

Confira “Sistema de Gestão de Torneios · Versão 1.0.18” em uma linha própria no rodapé. Abra o botão dourado de acessibilidade, ative Alto contraste, clique em A+ e abra outra tela para verificar a preferência. Clique na porcentagem para restaurar 100%. Antes de gerar um pacote, ajuste APP_VERSION em config/app.php e registre a versão no CHANGELOG.md. O empacotador verifica a correspondência.

### Notificações da organização

1. Abra o painel, confira o nome da competição na central e use o sino para localizar pedidos antigos. Cada cartão leva à lista correspondente. A abertura da central não confirma inscrições.
2. Em **Avisos por e-mail**, informe o destinatário e uma caixa remetente válida do domínio. Em uma instalação nova, deixe os envios automáticos desativados durante o teste. Se o PHP já está ativo e funcionando, mantenha a configuração. Para trocar de PHP para SMTP sem desativar os avisos, mantenha a opção de ativação marcada. Ao salvar, o sistema testa a nova conexão. Se o servidor recusar o teste, ficam valendo as configurações anteriores. Selecione o correio PHP da hospedagem ou SMTP autenticado. O envio PHP requer a função mail habilitada.
3. Para SMTP, confira o servidor informado pelo cPanel para a caixa remetente. Ao selecionar SMTP, os campos aparecem automaticamente. Escolha 465 com SSL/TLS ou 587 com STARTTLS obrigatório, conforme a hospedagem. Requer PHP cURL com suporte ao protocolo e certificado válido. O servidor padrão é LAGO_SMTP_HOST ou mail.projetos.tec.br. Outros nomes definidos pelo painel precisam resolver para IPv4 público. Deixe o usuário em branco para usar o remetente. Ao trocar servidor, porta, usuário ou remetente, informe a senha novamente. Informe apenas a senha da caixa dedicada, nunca a do cPanel. A senha fica em arquivo privado sem criptografia. Trocar para correio PHP apaga a senha salva.
4. Clique em **Salvar preferências** e em **Enviar e-mail de teste**. Verifique a caixa de entrada e o spam. A aceitação pelo servidor não garante a entrega. O teste manual usa o método salvo, mesmo que o formulário mostre valores ainda em edição. Consulte **Histórico de envios** para ver até 20 tentativas recentes e diagnósticos de falhas por competição.
5. Selecione as categorias, marque **Ativar e-mails automáticos** e salve novamente. Repita por competição. O primeiro envio resume os pedidos anteriores das categorias escolhidas. Os avisos de prazo consideram as últimas 48 horas e o encerramento quando ainda há pendências.
6. Para que os avisos de prazo e novas tentativas de envio funcionem mesmo sem visitas, no cPanel configure uma tarefa cron a cada cinco minutos. Confira o caminho do PHP CLI 8.1 ou superior com PDO SQLite e adapte o exemplo abaixo ao provedor.

```sh
/usr/local/bin/php "$HOME/projetos.tec.br/projetos/lagodepedra/bin/console.php" avisos
```

Sem cron, o sistema verifica avisos ao registrar pedidos, alterar inscrições ou abrir o painel. Se o envio falhar, a inscrição permanece salva. Corrija a configuração e clique em **Tentar envio novamente**, ou aguarde a próxima verificação após cinco minutos. Os arquivos avisos-ID.json ficam em lagodepedra-private e não integram o backup SQLite. Após restauração pelo painel, reconfigure os avisos antes de voltar a enviar.

### Acesso após atualizar

Quem vem de uma versão anterior à 1.0.10 precisa entrar novamente. Abra [Esqueci minha senha](https://projetos.tec.br/projetos/lagodepedra/login?recuperar=1) mesmo se estiver no período de bloqueio. Se só há uma conta ativa, deixe Usuário em branco. Clique em Gerar código no cPanel. No Gerenciador de Arquivos, use Início, abra lagodepedra-private e visualize recuperacao-1.txt (o número pode variar). Confira o usuário e copie apenas a primeira linha. Cole no formulário, defina a nova senha e clique em Redefinir senha. Entre novamente. Não compartilhe o arquivo ou seu conteúdo.

O código é aceito uma vez por até 15 minutos. Uma nova solicitação durante a validade mantém o mesmo código. Após expirar, solicite outro. A pasta privada precisa estar acessível para leitura e gravação pelo PHP. Não mova o arquivo para a pasta pública.

### Backup no painel

Acesse Organização e abra **Backup do sistema**. Clique em **Criar backup agora** e aguarde a confirmação de integridade. O servidor mantém os arquivos em lagodepedra-private/backups. Confira o horário da cópia selecionada, digite a senha do administrador conectado e clique em **Baixar backup**. O arquivo .sqlite reúne os dados de todas as competições, inclusive contatos e hashes de senha. Armazene-o em local seguro. Nunca envie esse arquivo para a pasta pública.

A lista exibe as dez cópias mais recentes sem excluir as anteriores. Confira o espaço disponível na hospedagem. Em caso de falha na verificação, preserve as outras cópias. Em **Restaurar backup**, selecione o arquivo privado e confira a comparação. Para testar o fluxo em produção sem alterar dados, use **Cancelar**. A restauração vale para todas as competições. As contas e senhas atuais e a auditoria global são preservadas. As outras sessões perdem a validade.

Para uma restauração intencional, interrompa a operação do torneio e confira o horário de Brasília e os totais. Informe a senha atual, digite exatamente `CONFIRMO A RESTAURAÇÃO` e clique em **Restaurar todas as competições**. Uma prévia vence em cinco minutos. Se houver recusa, compare novamente. A aplicação verifica a cópia e cria um backup preventivo antes de substituir dados. A opção **Recuperar estado anterior** abre o mesmo fluxo protegido com o backup anterior à última restauração. Confira inscrições e placares ao terminar. Caso o painel esteja indisponível, siga a recuperação manual em ambiente privado separado, conforme o [manual](manual.md).

### Teste de voz após a atualização

Em HTTPS, abra o botão dourado e selecione Comando por voz. Permita o microfone e diga “Aumentar a letra”. Repita com “Ler o regulamento” na página inicial. Confira se Parar leitura interrompe o áudio. Em caso de bloqueio, confira a permissão do site no navegador e a disponibilidade do serviço de voz. Os controles manuais permanecem disponíveis. Para testar no painel sem gravar um resultado, use “Mostrar inscrições pendentes”. Não envie credenciais nem dados pessoais ao microfone.

## Instalação no cPanel sem terminal · 1.0.18

Pacote local `lagodepedra-v1.0.18.zip`. Use o instalador somente para uma instalação nova, inclusive se você já extraiu uma versão anterior mas não criou o banco.

1. No Gerenciador de Arquivos, abra projetos.tec.br/projetos/lagodepedra a partir da pasta inicial da conta. Em instalações sob public_html, mantenha o caminho original. Confira se o index.php e o .htaccess da versão anterior estão aí. Ative a exibição de arquivos ocultos para ver .htaccess. Preserve uma cópia dos arquivos atuais.
2. Extraia o pacote diretamente nessa mesma pasta, substituindo os arquivos do sistema. Confira se .htaccess está presente. Não exclua pastas de dados nem remova proteções. Remova os ZIPs do diretório público após a extração.
3. Abra [o instalador](https://projetos.tec.br/projetos/lagodepedra/instalar) por HTTPS. Na configuração automática, o PHP cria a pasta lagodepedra-private na pasta inicial da conta, ao lado da pasta do domínio.
4. No cPanel, volte à pasta inicial da conta. Dentro de lagodepedra-private, use **Visualizar** no arquivo codigo-instalacao.txt. Cole o código somente no formulário de instalação. Escolha o usuário administrador e digite duas vezes uma senha exclusiva de 12 a 72 bytes.
5. Clique em **Criar banco e administrador**. Entre em [Administração](https://projetos.tec.br/projetos/lagodepedra/admin). O instalador ficará indisponível e o arquivo de código será renomeado para instalado.lock.

Esse procedimento não define senha padrão e não requer configurar a OpenAI. O modo automático depende de PHP 8.1 ou superior com PDO SQLite, de uma das duas estruturas indicadas acima, de HTTPS e da permissão do PHP para gravar fora da raiz pública. Se o provedor restringir o acesso, solicite acesso à pasta privada. Nunca mova o banco para uma pasta pública.

Um LAGO_DATA explícito desativa o instalador web e mantém a configuração anterior. Com banco existente ou instalado.lock presente, não há reinstalação pelo navegador. Não apague esses arquivos para forçar uma instalação. O pacote 1.0.18 não altera o esquema do banco em relação a 1.0.0.

### Diagnóstico de envio do cadastro

Depois de extrair a versão 1.0.18, feche o formulário antigo e abra /instalar novamente. Confira a versão na página. O instalador usa uma nova sessão e envia o formulário para index.php?acao=instalar dentro da base do projeto. Preserve o código já existente.

Se o envio falhar, consulte lagodepedra-private/diagnostico-instalacao.log. O arquivo registra horários de São Paulo, método, evento e status interno enquanto a instalação está pendente, até aproximadamente 32 KiB. O evento rota_desconhecida indica uma rota não reconhecida pelo PHP. sessao_invalida indica que a sessão ou o token de formulário não conferiu. validacao_recusada indica rejeição dos dados. Se não aparecer uma linha no horário do envio, consulte os erros da hospedagem e peça ao suporte para conferir o POST nesse horário. Não compartilhe os valores do formulário, cookies ou arquivo de código.

## Pacote 1.0.0

Pacote local `lagodepedra-v1.0.0.zip` · 1.730.166 bytes · 42 arquivos.

SHA-256 `5c992e3e1b13b3d195614f7cd0dbcdd6b5ed993277f026474d29612672556b88`

Em 19/12/2026, o teste local `python tests/apache_windows.py lagodepedra-v1.0.0.zip` conferiu a integridade e os bytes de cada arquivo, extraiu o pacote em uma raiz temporária, executou check, install, migrate e backup e validou as rotas com Apache e PHP CGI. Não houve publicação remota.

## Antes de empacotar

- Obtenha autorização específica para o ZIP. Atualize o histórico e registre versão, testes e procedimentos.
- Execute as verificações do README. Use deploy/manifesto.txt como lista explícita. Apenas deploy/index.php e deploy/.htaccess perdem o prefixo deploy/ e vão à raiz. Preserve os demais caminhos. Não inclua public/.htaccess, pois a configuração da raiz controla as rotas.
- Confira que não há pasta extra, credenciais, arquivos de configuração privada, dados de teste, SQLite, backups, logs ou sessões. O arquivo config/app.php é código que lê variáveis de ambiente. O manifesto não inclui segredos.

## Compatibilidade do servidor

Verifique PHP com suporte ativo, PDO SQLite, SQLite 3.27 ou superior, sessões, acesso CLI para instalação e manutenção, HTTPS e Apache 2.4 com mod_rewrite e permissão para as diretivas de deploy/.htaccess. Um provedor diferente precisa de regras equivalentes. Garanta que requisições HTTPS sejam reconhecidas pelo PHP. Não ative o modo local em produção.

No fluxo por terminal, defina LAGO_BASE=/projetos/lagodepedra e LAGO_DATA apontando para uma pasta absoluta privada, fora de toda a raiz pública. Configure as mesmas variáveis no PHP web e no CLI. Restrinja leitura e gravação à conta da aplicação. O banco, backups e sessões em arquivos ficarão nessa pasta. Use OPENAI_API_KEY apenas no ambiente privado se for habilitar a API. O sistema básico dispensa essa variável.

## Instalação e atualização

Faça a primeira extração em homologação privada. Confirme que a configuração de acesso está carregada antes de expor o diretório ao público. Na raiz da aplicação, use php bin/console.php check e confirme os requisitos também no PHP web.

- Instalação nova, sem banco existente: php bin/console.php install. Crie o administrador com php bin/console.php admin LOGIN usando entrada padrão redirecionada de fonte segura, sem senha em argumento ou histórico.
- Atualização: suspenda acessos, preserve o código anterior e execute php bin/console.php backup antes de extrair. Confira a existência de lago.sqlite no caminho correto. Execute php bin/console.php migrate após atualizar os arquivos. A migração verifica e cria um novo backup antes de alterar tabelas. Em caso de falha, não inicialize outro banco. Siga a restauração descrita no [manual](manual.md) em pasta separada.

## Conferência no provedor

Acesse a página, o login, o painel e os recursos no subdiretório. Confira cookie Secure e ausência de erros. Verifique bloqueio HTTP 403 ou 404 de config/app.php, bin/console.php, database/migrations/001_admin.sql e public/index.php. Use apenas marcadores sem dados sensíveis para testar diretórios de backup e armazenamento. Nunca exponha um banco para verificar se está protegido. Confirme que os registros anteriores permanecem acessíveis e remova marcadores de teste antes da abertura.