# Histórico de alterações

## 1.0.18 — 30/12/2026

- Link para o código-fonte no GitHub no rodapé do site, login e painel. Atalho para o guia do sorteio junto aos grupos publicados pela urna da primeira edição.
- Os links abrem em nova aba e funcionam sem JavaScript. Nenhuma mudança no banco, nos potes ou nos resultados.

## 1.0.17 — 30/12/2026

- Recuperação de ensaios completos no histórico da competição e reconstrução manual por pote. Conferência das vinte posições com a referência do torneio quando os apelidos correspondem.
- Prévia privada, validação do elenco e da ordem, confirmação escrita e registro da origem na auditoria. Publicação separada.
- Sem migração de banco ou alteração automática dos potes e inscrições.

## 1.0.16 — 30/12/2026

- Oficialização de ensaio completo com confirmação escrita, registro em auditoria e publicação separada. Preserva as vinte retiradas, a composição dos potes e os grupos.
- Validação dos participantes, da revisão e dos potes. Descarte de ensaio completo exige confirmação escrita, inclusive para formulários antigos.
- Atualização sem migração de banco. Nenhuma oficialização ou publicação automática.

## 1.0.15 — 30/12/2026

- Central de Sorteio ao Vivo para 20 confirmados, com cinco potes conferidos pela organização, incluindo a sugestão de Leandrin no Pote 2 na primeira competição.
- Duas janelas sincronizadas, apresentação em tela cheia, animação, som e locução opcionais, ensaio, pausa e recuperação das retiradas no servidor.
- Todos os participantes passam pela urna. Os quatro destinos seguem a ordem dos grupos 01 a 04 em cada pote. O início oficial e a publicação exigem confirmação escrita.
- Exportação dos grupos em PNG, integração com a programação dos jogos e histórico por competição. Sem migração de banco ou alteração automática dos inscritos.

## 1.0.14 — 30/12/2026

- Contagens públicas de inscrições e início do torneio, sincronizadas com o servidor. Cores de prazo, indicação de lista de espera, destaque para o dia do torneio e campeão após homologação.
- Controles independentes, mensagens e horário configuráveis por competição. Exportação do início em calendário .ics.
- Sem migração do banco. As configurações de contagem ficam no histórico da competição. A atualização preserva os avisos e a agenda dos jogos.

## 1.0.13 — 30/12/2026

- Preservação das preferências de correio PHP e SMTP. Servidor, usuário e porta configuráveis no painel, com SSL/TLS na 465 ou STARTTLS obrigatório na 587.
- Campos SMTP automáticos e preservação dos dados digitados após erro, exceto a senha. Ao trocar de PHP ativo para SMTP ativo, o servidor precisa aceitar um teste antes da alteração.
- Histórico privado das últimas 20 tentativas por competição, diagnóstico de conexão, certificado, autenticação e recusa de envio. Sem migração do banco.

## 1.0.12 — 30/12/2026

- Validação por competição contra reenvios, com comparação de nome, apelido e WhatsApp, proteção contra clique duplo e revisão de contatos familiares.
- Comparação privada de inscrições ativas, inclusive antigas, decisões auditadas, preservação da ordem e aviso de pares por e-mail quando habilitado. Cancelamento manual com conferência de dados atualizados.
- Sem migração de banco ou alteração automática das inscrições existentes.

## 1.0.11 — 30/12/2026

- Central de notificações, sino e cinco indicadores por competição, incluindo pedidos anteriores. Acesso direto à inscrição e alertas de prazo e vagas.
- Preferências por competição, envio de teste por PHP ou SMTP autenticado, resumo inicial e reenvio em caso de falha. Nenhum contato dos inscritos é incluído nos avisos.
- Verificação agendada pelo comando avisos do console. Configurações privadas separadas do banco. Sem migração de esquema.

## 1.0.10 — 30/12/2026

- Recuperação por código de uso único no diretório privado do cPanel, válido por 15 minutos e disponível durante o bloqueio.
- Contadores separados por usuário, IP e finalidade. O quinto erro em cinco minutos inicia um bloqueio de cinco minutos. Exibição de tentativas restantes e contagem regressiva.
- Minha conta com alteração de senha, confirmação, opção de exibição e estimativa de força. Renovação das sessões exigida após atualização ou mudança de senha.
- Registro dos limites e das operações de recuperação e troca na auditoria. Sem migração do banco.

## 1.0.9 — 19/12/2026

- Criação de backups completos do banco pelo painel, com verificação de integridade e armazenamento privado.
- Download das dez cópias mais recentes mediante confirmação de senha. A criação e o início do download ficam registrados na auditoria global.
- Restauração das competições com prévia de cinco minutos, senha, frase exata e confirmação no servidor. A restauração gera uma cópia preventiva e permite recuperar o estado anterior com as mesmas proteções.
- Preservação das contas e senhas atuais e da auditoria global. Invalidação das outras sessões. Sem exclusão automática de backups nem alteração de esquema.

## 1.0.8 — 19/12/2026

- Menu de acessibilidade com escuta sob demanda em português brasileiro, indicador de microfone, comandos por tela e leitura em voz alta de conteúdo selecionado.
- Navegação por voz, ajuste de letra e contraste, controle de cronômetros com confirmação e integração com o assistente local.
- Identificação dos jogos de grupo no painel para pedidos de placar por número. A prévia e a confirmação administrativa continuam obrigatórias.
- A disponibilidade de voz depende do navegador e do dispositivo. Sem alteração no banco.

## 1.0.7 — 19/12/2026

- O botão dourado de acessibilidade fica no canto inferior direito e abre os controles de tamanho da letra e alto contraste. As duas preferências são armazenadas no navegador quando possível.
- O menu fecha pelo botão, pela tecla Esc ou ao clicar fora. O cabeçalho tem mais espaço para navegação.
- O rodapé identifica o Sistema de Gestão de Torneios e sua versão em linha separada. Sem alteração no banco.

## 1.0.6 — 19/12/2026

- Controles de tamanho da letra de 100% a 200% em passos de 25 pontos percentuais, com restauração pela porcentagem central e preferência salva no navegador.
- Versão discreta no fim das telas. A impressão de relatórios não inclui a versão nem os controles.
- Conferência da versão durante a geração do ZIP. Sem alteração no banco.

## 1.0.5 — 19/12/2026

- A organização pode editar nome, apelido, WhatsApp e cidade na seção Inscrições mesmo após o prazo. O histórico registra administrador, inscrição e campos alterados sem copiar valores pessoais.
- Uma troca de WhatsApp que criaria uma duplicidade ativa na competição é recusada. Contatos já compartilhados podem permanecer.
- A edição preserva posição na fila, situação, sorteio e resultados. O apelido atualizado aparece nas páginas e relatórios gerados em seguida. Sem migração de banco.

## 1.0.4 — 19/12/2026

- CSS, escudo e scripts carregam pelo index.php com uma lista fixa de recursos. O ícone da organização tem dimensões próprias mesmo sem CSS.
- Formulários POST usam o mesmo ponto de entrada do instalador. As verificações de autenticação e CSRF permanecem ativas.
- Atualização sem alterações no banco. Acesse /login com o administrador existente.

## 1.0.3 — 19/12/2026

- O cadastro inicial usa POST direto em index.php?acao=instalar, com sessão limitada à base do projeto, validação CSRF e bloqueio após a instalação.
- Diagnóstico privado e limitado de falhas de rota e cadastro, sem campos enviados. Reabra /instalar após atualizar. O código existente é preservado.
- Sem alteração no esquema do banco.

## 1.0.2 — 19/12/2026

- O instalador reconhece projetos.tec.br/projetos/lagodepedra diretamente na pasta inicial do cPanel e mantém o suporte a public_html.
- O código de instalação e o banco permanecem em lagodepedra-private fora da raiz pública. Nenhuma alteração de esquema.

## 1.0.1 — 19/12/2026

- Instalação inicial pelo navegador para a estrutura public_html do cPanel, sem necessidade de terminal ou LAGO_DATA.
- Criação do banco e do administrador após validação do código privado. Bloqueio de reinstalação por existência do banco ou do arquivo instalado.lock.
- Validação de PHP, PDO SQLite e pasta privada. A configuração explícita de LAGO_DATA continua prioritária. Nenhuma migração nova.
- Para concluir a primeira instalação, abra a rota /instalar e leia o código no Gerenciador de Arquivos, em lagodepedra-private/codigo-instalacao.txt, fora de public_html.

## 1.0.0 — 19/12/2026

- Primeira distribuição para extração direta em /projetos/lagodepedra/ com entrada PHP e regras Apache na raiz.
- Inclui as migrações 001 a 006, o escudo oficial e o console de instalação e manutenção. Dados privados e credenciais ficam fora do pacote.
- Sem mudanças de esquema em relação à versão candidata. Empates sem critério aprovado continuam bloqueando o avanço.

## 1.0.0-rc.1 — 19/12/2026

- Homologação local completa de campeonatos com 16 e 20 participantes, atualização e restauração em armazenamento isolado.
- Correção de descanso excessivo nas transições entre fases eliminatórias.
- Sessões em arquivos dentro do armazenamento privado, validação de caminhos e testes de privacidade.
- Entrada, regras de acesso e manifesto de distribuição verificados em Apache local. Sem ZIP de produção.

## 0.8.0 — 19/12/2026

- Assistente administrativo local e interpretação opcional pela OpenAI.
- Consultas, rascunho de WhatsApp, inscrição, placar e reprogramação com validação PHP.
- Prévia temporária vinculada à sessão, confirmação de uso único e auditoria.
- Testes locais e simulações de API sem credenciais reais. Sem migração de banco.

## 0.7.0 — 19/12/2026

- Migração 006 para enquete de confraternização, códigos individuais e índice de auditoria.
- Abertura, encerramento, reabertura e publicação opcional das contagens e percentuais.
- Oito relatórios administrativos em HTML para impressão e CSV, incluindo ações e versões dos placares.
- Testes de uso único, privacidade, isolamento, exportação e impressão em A4 paisagem.

## 0.6.0 — 18/12/2026

- Migração 005 para pausa de almoço, retorno, eliminatórias, histórico e homologação.
- Horários opcionais de almoço e retorno em todos os campos, com validação de sobreposição e exibição pública.
- Prévia e confirmação de cada fase, chaveamento, decisões em jogo único, prorrogação de dois tempos de cinco minutos e pódio dos quatro premiados.
- Testes de horários limítrofes, agenda, placares, empates, isolamento e publicação do pódio.

## 0.5.0 — 18/12/2026

- Migração 004 para agenda, partidas e histórico de resultados da fase de grupos.
- Programação automática em turno único com confirmação, horários manuais, campos inativos, descanso e cronômetros individuais.
- Tabela pública, classificação provisória e correções com controle de versão. Proteção dos grupos com resultados.
- Atualização da data e das decisões em jogo único no regulamento público.

## 0.4.0 — 18/12/2026

- Migração 003 de ranking e versões dos sorteios.
- Importação CSV por inscrição confirmada, cabeças de chave, potes, ajuste manual e prévia privada.
- Publicação administrativa por versão, grupos públicos e histórico isolados por competição.

## 0.3.1 — 18/12/2026

- Novo logo do primeiro torneio no site, acesso administrativo e ícone da aba. Original anterior preservado.

## 0.3.0 — 18/12/2026

- Migração 002 para competições, inscrições e auditoria por competição.
- Cadastro público e administrativo, revisão de WhatsApp, confirmação, cancelamento e fila cronológica.
- Painel para definir destaque, vagas e prazo. Listas públicas por apelido.
- Testes de isolamento, privacidade, lotação, fila e prazo. Prévias atualizadas.

## 0.2.0 — 18/12/2026

- Interface responsiva com escudo oficial, navegação pública, prazo inicial e regulamento resumido.
- Identidade compartilhada entre login, painel e página inicial.
- Testes HTTP do escudo e dos links internos. Revisão visual em Chrome com larguras de 320, 390, 768 e 1280 pixels.
- Formulário de inscrição previsto para a próxima etapa.

## 0.1.0 — 18/12/2026

- Fundação local em PHP com rotas no subdiretório do torneio e página provisória.
- Acesso administrativo, auditoria de criação e acesso, limite de tentativas e proteção CSRF.
- Instalação explícita, migrações com verificação de integridade e cópias SQLite.
- Scripts PowerShell e suíte de integração com servidor PHP e banco temporário.
- Versão de desenvolvimento. Nenhum pacote de produção gerado.