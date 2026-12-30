# Manual de operação e desenvolvimento

Versão 1.0.18 · [Visão geral](../README.md) · [Conferência do sorteio](sorteio.md) · [Instalação pelo navegador](publicacao.md)

A página inicial apresenta o escudo, o prazo de confirmação e um resumo do regulamento com seções expansíveis. O menu usa links internos e funciona sem JavaScript. O painel gerencia competições e inscrições. O assistente local funciona sem chave. A integração OpenAI é opcional. A rota /escudo.png dentro da base serve o arquivo original logo/escudo2.png. Preserve esse recurso na publicação.

Abra o botão dourado de acessibilidade no canto inferior direito. Use **Alto contraste** para alternar as cores e **Esc** para fechar. Use **A+** e **A−** para ajustar a letra entre 100% e 200%. A porcentagem central restaura 100%. Com JavaScript ativo, o navegador lembra as duas preferências neste dispositivo se o armazenamento local estiver disponível. A versão aparece no rodapé e é definida em config/app.php por APP_VERSION.

## Central de notificações

O sino no painel conta os pedidos aguardando confirmação, revisão ou vaga na competição selecionada. Os cinco indicadores levam às respectivas listas. A central mostra também inscrições anteriores e sinaliza as últimas 48 horas e o encerramento com pendências. Os números são atualizados ao carregar a página.

Configure **Avisos por e-mail** separadamente por competição. Salve os endereços, envie um teste e, ao confirmar o recebimento, ative os avisos. Escolha as categorias de interesse. Os e-mails de inscrição usam número, apelido e situação, sem nome completo, cidade ou WhatsApp. A primeira ativação resume as pendências existentes. Mudanças de situação podem gerar novos avisos. O sistema não repete avisos aceitos para o mesmo estado em condições normais.

A atualização mantém o método de envio já salvo. Se o e-mail por PHP já chega, não é necessário alterar as preferências. Na central, o método salvo aparece separado dos dados em edição. Em SMTP, informe servidor, porta com segurança (465 com SSL/TLS ou 587 com STARTTLS obrigatório) e usuário opcional. O remetente é o usuário padrão. Ao manter os avisos ativos e trocar de PHP para SMTP, o sistema exige a aceitação de um teste antes de salvar a troca. O histórico guarda as últimas 20 tentativas por competição a partir desta versão, sem endereços, senhas ou conteúdo. Consulte [o roteiro](publicacao.md) para configurar e testar.

A pasta privada contém avisos-ID.json e seu arquivo de bloqueio. A configuração, a senha SMTP e o controle de envios ficam fora do banco e do ZIP. Proteja a pasta e suas cópias. Após restaurar o banco pelo painel, confira e reative as preferências. Para verificação agendada, use `php bin/console.php avisos` conforme o [guia de publicação](publicacao.md). Os testes em modo local não usam serviços reais. O teste opcional `python tests/smtp_local.py` requer PHP cURL com SMTPS, OpenSSL e porta 465 livre no loopback.

## Voz em português do Brasil

No botão dourado, toque em **Comando por voz**, permita o microfone e fale uma frase da lista. O microfone encerra após uma resposta, ao fechar o menu ou em até 20 segundos. O navegador pode usar um serviço externo de voz. Não dite dados privados. A aplicação não grava o áudio. **Ler em voz alta** narra títulos e informações selecionadas, sem ler formulários e prévias. Toque em **Parar leitura** para interromper.

No painel, “Resultado do jogo cinco, três a dois” prepara o comando para o jogo 5 da fase de grupos, na ordem dos jogadores exibidos. Use o número real da partida na competição aberta. O assistente recebe o comando em modo local. Confira o texto, solicite a prévia, confira os jogadores e confirme manualmente. Para “Cadastrar jogador”, preencha os dados no formulário antes de revisar. Os cronômetros são locais e pedem confirmação no navegador. Use os controles manuais quando a voz estiver indisponível. Nenhuma chave de API é necessária para esses comandos.

Para corrigir um cadastro, abra a competição no painel, localize o participante em **Inscrições**, escolha **Editar** e depois **Salvar alterações**. Apenas o apelido fica público. O histórico administrativo informa os campos alterados, sem os valores pessoais. A edição preserva o estado da inscrição, inclusive em revisão ou cancelada, a ordem, os grupos e os jogos. Um novo WhatsApp de uma inscrição ativa precisa estar livre na mesma competição.

[Prévia em celular](celular.png) · [Prévia em computador](computador.png)

[Relatório de homologação](homologacao.md) · [Roteiro para hospedagem compartilhada](publicacao.md)

## Assistente da organização

Abra **Assistente da organização** no painel da competição selecionada. A opção local é a padrão. Ela usa PHP e SQLite, sem chamadas à API. O acesso ao servidor do torneio continua necessário. A versão 0.8.0 usa o histórico existente e não exige nova migração.

| Comando local | Efeito |
|---|---|
| `jogos pendentes grupo 02` | Lista pendências. Omita o grupo para incluir as eliminatórias. |
| `próxima rodada` | Mostra as partidas do primeiro horário ainda pendente. |
| `classificação grupo 01` | Mostra a tabela. Omita o grupo para consultar todos. |
| `classificados` | Consulta as quartas a partir dos resultados oficiais. |
| `resultados de hoje` e `gerar mensagem whatsapp` | Usam a data agendada em Brasília. A mensagem é um rascunho para copiar, sem envio. |
| `cadastrar Wellington` | Abre o formulário local para completar a inscrição. |
| `resultado Júlio 3 x 1 Celso` | Propõe lançar ou corrigir o placar da fase atual. Use números como #12 para apelidos ambíguos. Corrija prorrogações no painel. |
| `organizar 3 campos` | Reprograma os pendentes de uma agenda existente com três campos ativos, mantendo almoço e descanso. Confira os números dos campos e horários antes de substituir ajustes manuais. |

Cada alteração exige confirmação. A prévia fica na sessão por até cinco minutos, vinculada ao administrador e à competição. Uma nova solicitação substitui a anterior. Alterações na tabela invalidam as prévias de partidas. O histórico identifica o modo usado, sem salvar o texto livre do pedido.

### OpenAI opcional

Configure **OPENAI_API_KEY** no ambiente privado do processo PHP e habilite cURL com HTTPS e certificados válidos. No Windows, o script de desenvolvimento tenta carregar php_curl.dll quando a variável existe. Reinicie o servidor após mudar o ambiente. Nunca grave a chave no código, na pasta pública ou no ZIP. Para desativar, remova a variável do processo e reinicie.

O modelo padrão é gpt-4.1-mini. OPENAI_MODEL permite escolher outro modelo compatível com Chat Completions e saída JSON estruturada. A indicação de configuração verifica apenas chave presente e cURL carregado, sem consultar saldo ou validar a credencial. Selecione OpenAI explicitamente para interpretar pedidos em linguagem natural. A API recebe o comando e instruções fixas, sem acesso ao banco. Use apenas apelidos e não digite dados privados no comando. Os campos complementares de cadastro não são enviados à API.

A integração solicita um comando estruturado com armazenamento desativado. O PHP valida o comando e monta a resposta. Em falhas, escolha o modo local ou o painel. A suíte remove a chave no processo de testes e simula as respostas externas sem gerar custos. O uso real depende de uma chave com acesso e créditos.

## Confraternização

Antes do primeiro uso desta versão, execute `./bin/dev.ps1 bin/console.php migrate`. Há uma enquete por competição, inicialmente inativa. Em **Confraternização** abra a votação e expanda **Códigos individuais dos confirmados**. Gere o código de cada inscrição e entregue-o em particular. O código aparece uma única vez no painel. Se for perdido antes do uso, gere um substituto. O anterior perde a validade.

A votação pública vale para a competição em destaque. O jogador escolhe restaurante ou churrasco com rateio e fornece o código. Quem tiver o código poderá usá-lo, sem autenticação adicional. O sistema verifica a confirmação da inscrição no momento do voto. A escolha é definitiva. A contagem agregada não contém o nome do votante e não é revertida por cancelamento posterior da inscrição.

A organização acompanha os totais e percentuais. Encerre a votação antes de publicar o resultado. É possível ocultar os totais e reabrir a enquete mantendo votos e códigos ainda válidos. Não há envio automático de códigos.

## Impressão e exportação

No painel, selecione a competição e abra **Relatórios, exportações e histórico**. Selecione participantes e espera, grupos, jogos, classificação, premiação, confraternização, histórico administrativo ou histórico de placares. A impressão usa A4 paisagem. O CSV usa UTF-8 com BOM e ponto e vírgula. O histórico administrativo lista ações da competição e seus responsáveis. O histórico de placares detalha os lançamentos e correções, incluindo prorrogação. Restrinja o acesso aos relatórios administrativos.

## Programação da fase de grupos

Após atualizar o código, execute `./bin/dev.ps1 bin/console.php migrate`. Com um sorteio publicado, abra **Programar os campos**. Informe a quantidade de campos e confirme o turno único para gerar e publicar a agenda. A primeira edição tem como sugestão 23/01/2027 às 9h. Outros eventos exigem data própria.

- O bloco proposto de 25 minutos inclui dois tempos de dez, intervalo e troca de jogadores. O descanso configurado é adicional ao bloco. Zero permite blocos consecutivos. Em **Programar os campos → Almoço e retorno**, escolha dois horários no mesmo dia, no fuso de Brasília. Por exemplo, de 12h a 13h15 são 75 minutos. Deixe ambos em branco para desativar. O sistema desloca para o retorno blocos que atravessariam a pausa. Um jogo pode terminar exatamente no início do almoço. O painel e o site exibem a pausa salva. Para mudar o horário, reprogramar é necessário. Jogos realizados são preservados e pausas incompatíveis são recusadas. A pausa atua na agenda, sem interromper cronômetros já iniciados.
- Informe os números de campos inativos separados por vírgula. Reprogramar substitui horários manuais pendentes e inicia no horário informado ou após o último bloco com placar, o que vier depois. A previsão cobre apenas a fase classificatória. A geração prioriza rodadas iniciais e busca vagas livres, sem garantir tempo ótimo.
- O horário manual precisa respeitar a data, a disponibilidade e o descanso. Salve um resultado por vez. A correção preserva o histórico no banco. Depois de lançar placares, o sorteio fica protegido contra substituição e cancelamento de confirmados.
- Os cronômetros individuais são auxiliares por campo e por aba. Inicie cada tempo de 10 minutos manualmente. Mantenha a aba ativa e o som habilitado para os sinais. O relógio continua entre recargas na mesma aba se o armazenamento de sessão estiver disponível. Não existe sincronização entre aparelhos.
- Vitória vale 3, empate 1, derrota 0. Empates após pontos, vitórias, saldo e gols marcados mantêm a mesma posição até definição do regulamento. Sem W.O. automático. Em caso de empate absoluto envolvendo as duas primeiras vagas, o avanço fica pendente.

## Mata-mata e premiação

Depois do último resultado dos grupos, revise os pares em **Jogos e classificação → Mata-mata**. Confirme os cruzamentos e o formato em partida única para publicar a fase. A confirmação bloqueia os placares da fase anterior. A agenda reserva 11 minutos extras em cada bloco eliminatório para eventual prorrogação e troca de lados. Terceiro lugar e final podem ocorrer em paralelo com campos disponíveis. O almoço continua valendo em todas as fases.

Use dois tempos de 10 minutos. Em caso de empate, selecione o botão de 5 minutos para cada tempo adicional e registre separadamente os gols da prorrogação. Se permanecer empatado, o sistema aguarda definição do regulamento e não escolhe um vencedor. Revise o pódio e homologue os quatro primeiros para publicar e bloquear o resultado final. Não há critério aprovado para ordenar os eliminados do quinto lugar em diante.

## Recuperar um sorteio após voltar à preparação

Com 20 confirmados, cinco potes salvos e nenhum grupo publicado, abra **Central de Sorteio ao Vivo → Recuperar sorteio anterior**. O histórico inclui as retiradas finais de ensaios completos desta competição que ainda correspondem aos participantes e potes. Os horários são de Brasília. Abra **Conferir grupos do ensaio** e compare os quatro grupos com a imagem original.

Se o registro estiver ausente, abra **Reconstruir grupos manualmente**. Para o torneio da primeira competição, a sugestão baseada na captura só aparece quando todos os 20 apelidos são identificados sem ambiguidade nos potes corretos. Confira cada posição e clique em **Conferir reconstrução**. O sistema rejeita repetições, trocas de pote e pessoas de fora dos confirmados.

A prévia fica na sessão do administrador. Confira as posições, digite RECUPERAR e clique em **Recuperar e oficializar**. Isso registra a origem no histórico e mostra o resultado na janela de apresentação. Para liberar o resultado no site, confira novamente os grupos, digite PUBLICAR e clique em **Publicar grupos no site**. Não há restauração do banco, novo sorteio nem publicação automática.

## Oficializar um ensaio completo

Quando a organização tiver realizado o sorteio válido em modo Ensaio, preserve a tela 20/20 e faça um backup. Reabra a central após a atualização. Confira os quatro grupos, digite **OFICIALIZAR** e clique em **Oficializar este sorteio**. O sistema valida os 20 confirmados e seus potes no servidor, registra a decisão no histórico e mantém as retiradas na mesma ordem. Confira o indicador Oficial. Digite **PUBLICAR** e escolha **Publicar grupos no site** somente depois de conferir o resultado.

Um ensaio incompleto, já descartado ou com elenco alterado não pode ser oficializado por esse fluxo. O descarte de um ensaio com 20 retiradas exige digitar DESCARTAR. Não use essa opção para preservar o sorteio.

## Central de Sorteio ao Vivo

Para competições de 20 participantes, abra a opção **Central de Sorteio ao Vivo** no painel da competição. O método clássico continua disponível enquanto os potes não forem salvos. O formato de 16 participantes permanece no método clássico. A central não substitui grupos já publicados.

1. Confira os 20 confirmados. A competição 1 recebe sugestões por apelidos únicos, ignorando caixa e acentos portugueses. Confira as correspondências e escolha manualmente os demais. O sistema valida cinco potes com quatro IDs distintos em cada. O Pote 1 contém os cabeças, o 2 os vices, incluindo Leandrin. Os demais são os potes 3 a 5. A sugestão não modifica o ranking do campeonato.
2. Clique em **Salvar e conferir potes**. As alterações posteriores só valem ao salvar. Antes do início oficial, é possível voltar ao método clássico em **Editar potes**.
3. Abra **Abrir apresentação** no mesmo perfil de navegador e mova a janela para o segundo monitor. Habilite som e voz se desejar e use **Tela cheia**. Compartilhe apenas essa janela. A locução depende do navegador e das vozes instaladas. Confira o compartilhamento de áudio na chamada. A apresentação depende de JavaScript e da sessão administrativa, nunca compartilhe o acesso administrativo.
4. Escolha **Iniciar ensaio**. Clique em **Sortear próximo jogador** e espere cada revelação. Teste a pausa e a retomada. Para um teste que realmente deseja descartar, volte aos potes salvos em **Encerrar ensaio** ou, se já estiver em 20/20, em **Descartar o resultado do ensaio** com a confirmação DESCARTAR. As retiradas simuladas permanecem apenas na auditoria. O resultado oficial começa vazio.
5. Confira o elenco e os potes. Digite INICIAR e confirme. O servidor sorteia um jogador restante por clique com random_int e salva a decisão antes da animação. Em cada pote a ordem de destino é 01, 02, 03, 04. A quarta retirada apresenta o último participante. Uma revisão impede reaplicar o mesmo comando. Não há desfazer no modo oficial.
6. Em caso de queda, reabra a central e a apresentação. Confira a última retirada registrada antes de continuar. A tela pede o estado ao servidor quando o controle avisa e a cada quatro segundos. Após 30 minutos sem atividade do operador poderá ser preciso entrar novamente.
7. Confira os quatro grupos, baixe a imagem em PNG e digite PUBLICAR para liberar os grupos no site. A publicação arquiva eventual prévia clássica. Depois, programe as partidas no painel.

As etapas ficam no histórico de auditoria da própria competição e acompanham o backup do banco. Alterar o elenco confirmado invalida a composição e as retiradas. Não cancele inscritos nem altere vagas durante o sorteio. Não há substituição automática pela lista de espera. Para validar o torneio completo com a urna, use `./bin/dev.ps1 tests/homologacao.php --urna`.

## Sorteio dos grupos pelo método clássico

No painel, abra a competição e confira os números de inscrição dos confirmados em **Classificação anterior**. Importe um CSV em UTF-8 de até 256 KiB, com vírgula ou ponto e vírgula. Exemplo ilustrativo com o 3º colocado ausente:

~~~csv
posicao;inscricao
1;12
2;7
4;3
5;8
~~~

Use os números da competição selecionada. Omita ausentes e jogadores sem ranking. Cada importação válida substitui o ranking e arquiva a prévia. Importações inválidas preservam o ranking. Com menos de quatro classificados, a formação dos cabeças fica pendente.

Após confirmar 16 ou 20 participantes, clique em **Sortear por potes**. Os quatro melhores encabeçam os grupos 01 a 04. Os demais formam potes de quatro na ordem do ranking, com os não classificados embaralhados ao final. Cada grupo recebe um jogador por pote. Para fazer o sorteio manual, abra a prévia, ajuste os destinos em cada pote e salve uma nova prévia antes de publicar.

A confirmação publica apenas a versão salva. Até lá o sorteio publicado anteriormente permanece visível. Alterar a quantidade de vagas ou cancelar uma inscrição confirmada arquiva os grupos, retirando-os do site. O histórico de versões permanece no painel. A publicação dos grupos dentro do sistema não gera pacote de produção.

## Inscrições

Em instalações anteriores, execute `./bin/dev.ps1 bin/console.php migrate` antes de acessar. O torneio inicial tem 16 vagas e prazo até 31/12/2026 às 23h59 de Brasília, inclusive. O painel permite criar e editar competições deste formato, selecionar uma para administrar e definir qual aparece no site. Só a competição em destaque recebe solicitações públicas. Todos os administradores locais gerenciam todas as competições.

- Nome completo, apelido, WhatsApp brasileiro com DDD e cidade são obrigatórios. Apenas o apelido é publicado. Cada inscrição guarda os dados da respectiva edição.
- Em **Central de notificações → Verificar duplicidades**, confira os pares da competição, inclusive pedidos antigos. As comparações ignoram acentos portugueses, caixa, espaços repetidos e formatação do número. Cancelados não entram na análise.
- Nome completo e WhatsApp iguais impedem o reenvio mesmo com outro apelido. Nomes diferentes com telefone compartilhado vão para revisão, inclusive se o apelido coincidir. O mesmo ocorre com nome e apelido iguais em números diferentes. Só o apelido igual gera aviso e preserva a fila. Edições mantêm o estado e a posição.
- Marque **São participantes distintos** para cada par legítimo. Durante o prazo, ao resolver as coincidências que exigem revisão, o pedido retoma a ordem original sem confirmação automática. Se o outro registro foi cancelado, use **Liberar após revisão**. Decisões ficam na auditoria e uma edição de nome, apelido ou WhatsApp reabre a comparação. Para duplicata real, confira os números das inscrições e confirme o cancelamento da mais recente. Se ela já estiver confirmada, revise na lista. A opção de aviso por e-mail **Revisão de cadastro** inclui os pares pendentes.
- Os primeiros pedidos sem pendência de revisão ocupam a fila de análise até o limite de vagas restantes. Os demais aparecem na lista de espera. Cancelar ou ampliar para 20 vagas promove os próximos pedidos para análise. A confirmação sempre exige ação administrativa.
- O prazo bloqueia novos pedidos, liberações e confirmações. Para reabrir, edite o prazo. Cancelamentos permanecem disponíveis.
- As ações ficam registradas na auditoria. Não há envio de mensagens ou verificação externa do WhatsApp.

## Desenvolvimento no Windows

Use o terminal PowerShell do VS Code na raiz do projeto. Requer PHP CLI 8.1+ com PDO e extensão pdo_sqlite na pasta ext, SQLite 3.27+ e permissões de leitura e escrita no armazenamento privado. Para produção, use uma versão com suporte ativo. O script local ignora o php.ini da NetMake e carrega somente o necessário, sem alterar a instalação.

~~~powershell
.\bin\dev.ps1 bin/console.php check
.\bin\dev.ps1 bin/console.php install
.\bin\admin.ps1 organizador
.\bin\dev.ps1 serve
~~~

Execute install apenas em instalações novas. O script local usa %LOCALAPPDATA%\LagoDePedra\dev\lago.sqlite. Não existe conta padrão. Para criar um administrador escolha um login de 3 a 48 letras ASCII, algarismos, ponto, hífen ou sublinhado e digite uma senha única de 12 a 72 bytes no prompt oculto. Não passe senhas como argumentos.

Se o Windows bloquear scripts locais, execute o comando individual em um processo como no exemplo abaixo, após revisar o script.

~~~powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\bin\dev.ps1 serve
~~~

Abra [a página inicial](http://127.0.0.1:8080/projetos/lagodepedra/) ou [o painel](http://127.0.0.1:8080/projetos/lagodepedra/admin). Encerre o servidor com Ctrl+C. A sessão expira após 30 minutos de inatividade. O painel distingue erro de credenciais de bloqueio. Cinco erros em cinco minutos para o mesmo usuário e endereço IP iniciam uma espera de cinco minutos a partir da quinta falha. Tentativas durante o bloqueio não o prolongam. O login bem-sucedido zera o contador correspondente.

### Recuperar acesso pelo cPanel

Na tela de login, abra **Esqueci minha senha** e clique em **Gerar código no cPanel**. Com uma única conta ativa, o usuário pode ficar em branco. Em contas múltiplas, informe o usuário nas duas etapas. No Gerenciador de Arquivos, vá até Início e abra lagodepedra-private/recuperacao-1.txt (o número identifica a conta). A primeira linha é o código e a segunda identifica o usuário. Mantenha o arquivo privado. Cole apenas a primeira linha no formulário, defina uma nova senha e repita-a. A validade é de 15 minutos e um novo pedido não substitui um código válido.

Em **Minha conta**, informe a senha atual para alterá-la. Ao redefinir ou alterar a senha, as sessões anteriores e códigos pendentes da conta perdem a validade e os contadores dessa conta são zerados. A auditoria registra solicitações, trocas e limites atingidos sem gravar senhas ou códigos. O indicador de força é uma estimativa local.

## Estrutura

- app/Core contém autenticação e persistência. app/Views contém os modelos HTML.
- public é a única raiz HTTP local. bin/router.php atende o servidor embutido.
- config/app.php lê variáveis de ambiente. bin/console.php concentra a manutenção via CLI.
- database/migrations contém os scripts SQL numerados. tests contém os testes.

## Verificações

~~~powershell
.\bin\dev.ps1 tests/run.php
.\bin\dev.ps1 tests/homologacao.php
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object { php -n -l $_.FullName }
~~~

A suíte requer proc_open, allow_url_fopen e uma porta local livre. Cria um diretório aleatório em TEMP, inicia e encerra um servidor PHP na interface de loopback e limpa os dados após sucesso. Verifica instalação, atualização, rollback, backups, autenticação, sessão, auditoria e acesso HTTP. A suíte também simula 16 e 20 confirmações, duplicidade, cancelamento, privacidade, prazos e isolamento entre competições. A segunda suíte simula duas competições completas e testa restauração em diretório separado. Para verificar a distribuição local no Windows com a instalação NetMake deste projeto, execute também `python tests/apache_windows.py`. O script usa um diretório temporário, porta de loopback e o manifesto de distribuição. Python é opcional e exclusivo do teste de infraestrutura.

## Atualizações e manutenção

~~~powershell
.\bin\dev.ps1 bin/console.php backup
.\bin\dev.ps1 bin/console.php migrate
~~~

No painel administrativo, abra **Backup do sistema** e escolha **Criar backup agora**. O sistema verifica a integridade e as chaves estrangeiras antes de listar a cópia. Para baixar, selecione uma das dez cópias mais recentes, confirme a senha do administrador conectado e clique em **Baixar backup**. A criação e o início do download ficam na auditoria global. O limite de confirmação de senha para backup e restauração é independente do login e de Minha conta.

A cópia SQLite reúne todas as competições, inclusive dados pessoais e hashes de senha. O arquivo não é criptografado. Guarde-o em armazenamento protegido fora da raiz pública. O backup não inclui o código-fonte, arquivos de configuração externos, sessões ou cronômetros do navegador. As cópias antigas continuam na pasta privada e ocupam espaço. Verifique a cota da hospedagem regularmente.

O comando backup grava uma cópia verificada em backups dentro do armazenamento privado. Guarde também cópias protegidas fora da máquina. Nunca edite migrações já aplicadas. Adicione arquivos SQL numerados em ordem crescente. O comando migrate exige banco existente, confere os hashes e gera backup antes de aplicar atualizações em transação. Em caso de falha, interrompa a atualização e verifique o erro antes de repetir.

### Restauração pelo painel

Em **Backup do sistema → Restaurar backup**, escolha a cópia privada e clique em **Comparar com o banco atual**. Confira a data e as quantidades de todas as competições. Os totais não identificam alterações individuais. A prévia é de uso único, vale cinco minutos e depende da sessão, da competição aberta e do conteúdo revisado. Digite a senha atual e a frase exata `CONFIRMO A RESTAURAÇÃO`. Confira novamente antes de clicar em **Restaurar todas as competições**.

O sistema exige estrutura e migrações compatíveis, verifica a integridade, bloqueia acessos concorrentes durante a confirmação e cria uma cópia preventiva. A restauração usa uma transação e mantém contas e senhas atuais, controle de tentativas e auditoria global. As demais sessões são invalidadas. A opção **Recuperar estado anterior** abre uma nova comparação com a cópia feita antes da última restauração e exige a mesma confirmação. Não há upload de banco pelo painel.

### Recuperação manual de emergência

Se o painel estiver inacessível, suspenda acessos e processos, preserve a pasta atual inteira e valide uma cópia do backup em diretório privado separado com PRAGMA integrity_check e PRAGMA foreign_key_check. Use a versão compatível do código, aponte a configuração para a cópia validada com nome lago.sqlite e teste antes de reabrir. Restauração nunca é automática.

## Hospedagem de produção

Destino previsto em https://projetos.tec.br/projetos/lagodepedra/. Esta árvore de desenvolvimento não é um pacote de publicação. Não envie o repositório inteiro. Cada ZIP exige autorização específica, manifesto de arquivos permitidos e validação em homologação.

No cPanel com o domínio projetos.tec.br na pasta inicial da conta ou com public_html, siga primeiro o roteiro de instalação pelo navegador. Para configuração por terminal, configurar HTTPS, LAGO_BASE=/projetos/lagodepedra e LAGO_DATA com caminho absoluto privado fora do projeto e da raiz HTTP. Deixar LAGO_ENV ausente em produção. Os valores local e test são exclusivos de ambientes isolados. Validar PHP, PDO SQLite, permissões, reescrita de URLs, bloqueio de arquivos privados e disponibilidade de CLI na hospedagem antes de publicar. Os scripts PowerShell são locais. Para manutenção no servidor usar php bin/console.php com as variáveis do servidor. Nunca executar install em atualização.

Na atualização das versões 1.0.3 a 1.0.10, preserve o banco e acesse /login diretamente. O CSS, o escudo e os scripts usam index.php com uma lista fixa de recursos.

Na primeira instalação, abra /instalar novamente após atualizar o pacote. O formulário envia os dados ao index.php da base do projeto. Para investigar falhas, consulte o procedimento de diagnóstico em publicacao.md.

## Contagem regressiva e calendário

Em **Organização → Contagem regressiva e calendário**, ajuste a data de início em Brasília, os dois contadores e as mensagens por competição. A primeira competição usa 23/01/2027 às 9h até a organização salvar outra configuração. Com a data em branco, o primeiro jogo publicado serve de referência. A data sugerida para a primeira programação acompanha o cadastro. Alterar o banner não reprograma partidas já marcadas.

O prazo em **Editar competição** inclui o último minuto inteiro. A contagem fica amarela nos últimos sete dias e vermelha nas últimas 24 horas. O site avisa quando os novos pedidos vão para a espera. O servidor valida o prazo mesmo com o contador desativado. A página sincroniza o horário ao abrir e ao voltar para a aba. Atualize a página depois de alterações administrativas. O pódio depende da homologação.

O arquivo de calendário (.ics) contém o nome público, a data de início e o link do site. Importe-o no calendário de sua preferência. Se houver mudança de horário, atualize a entrada importada. O histórico da competição guarda as preferências de contagem e acompanha o backup do banco.

A entrada e as regras Apache estão em deploy/. O roteiro de publicação explica o mapeamento do manifesto. O pacote 1.0.17 foi gerado para instalação manual. A validação do ambiente do provedor permanece pendente.