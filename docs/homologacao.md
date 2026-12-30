# Relatório de homologação local

## Publicação do código 1.0.17

Em 30/12/2026 foram executadas as verificações abaixo em ambiente local, sem usar o banco de produção.

| Verificação | Resultado |
|---|---|
| Sintaxe do PHP | 63 arquivos aprovados |
| `tests/run.php` | Suíte HTTP e de domínio concluída em banco descartável |
| `tests/homologacao.php --urna` | Torneios simulados, 48 jogos com 20 participantes, pódio, isolamento e restauração |
| `tests/demonstrar-urna.php` | 20 IDs distintos e um jogador de cada pote por grupo |
| Pacote 1.0.17 | 61 arquivos conferidos com as origens indicadas no manifesto |

Esses testes avaliam o programa. A [conferência da transmissão](sorteio.md) depende também dos registros do evento.

## Registro histórico da primeira homologação

**Versão 1.0.0-rc.1 · 19/12/2026 · Windows, PHP 8.1.31, SQLite 3.36.0**

A versão candidata passou na homologação local. A validação do provedor e a autorização de empacotamento permanecem pendentes. Não houve acesso ao site em produção.

## Cenários esportivos

A suíte tests/homologacao.php criou duas competições no mesmo banco descartável e simulou inscrição, confirmação, importação do ranking, sorteio, publicação, agenda, fase de grupos, quartas, semifinais, terceiro lugar, final com prorrogação e homologação do pódio.

| Participantes | Jogos por atleta nos grupos | Classificatória | Eliminatórias | Total | Fim da agenda simulada |
|---:|---:|---:|---:|---:|---|
| 16 | 3 | 24 | 8 | 32 | 15h13 |
| 20 | 4 | 40 | 8 | 48 | 16h33 |

A simulação adotou 23/01/2027 às 9h, quatro campos ativos, turno único, 25 minutos por bloco, cinco minutos de descanso adicional, almoço das 12h às 13h15 e decisões simultâneas. Cada bloco eliminatório reserva 11 minutos adicionais. Os horários são estimativas até o fim do último bloco, sem tempo extra para homologação, atrasos ou cerimônia. As configurações simuladas não foram gravadas no banco de desenvolvimento.

O cálculo de transição entre fases foi corrigido para não arredondar o descanso de 5 minutos para outro bloco de 36 minutos. Os testes conferiram o descanso, os campos, a pausa, o número de jogos de cada atleta, os quatro premiados e o isolamento entre competições.

## Dados e acesso

- Atualização de uma instalação com as migrações 001 e 002 até a 006, preservando a inscrição anterior. Migração inválida revertida em teste independente.
- Cópia SQLite validada e restaurada em outra pasta. Conferência de integridade e chaves estrangeiras, comparação de conteúdo de 15 tabelas e nenhuma migração pendente. A restauração não transfere sessões.
- A suíte HTTP tests/run.php verificou autenticação, CSRF, renovação de sessão, bloqueio após falhas, escape de entrada inválida, privacidade, fila, sorteio, correções, empates, votação, relatórios e assistentes. OpenAI simulada sem créditos.
- Apache local com PHP CGI e ambiente de teste no caminho /projetos/lagodepedra/. Acesso público, CSS, escudo e login responderam 200. O painel sem sessão redirecionou para o login. Acesso a config, SQL, banco fictício, backup, classes PHP, console, histórico de versões e entrada interna retornou 403. Rota desconhecida retornou 404. Verificados HttpOnly, SameSite, caminho do cookie, política de conteúdo e ausência de cache do login.
- Chrome com HTML produzido pela suíte e dados fictícios. Página inicial, login, painel, torneio preenchido e relatório em 320, 390, 768 e 1280 px. Sem transbordamento horizontal da página com as seções abertas. As tabelas têm rolagem própria. Capturas de [mata-mata](mata-mata.png) e [assistente](assistente.png).

## Pendências

1. Confirmar a quantidade real de campos, horários, pausas e os cruzamentos na prévia administrativa. Os jogos de grupos e as fases eliminatórias exigem confirmação do formato.
2. Definir o desempate absoluto quando afetar as vagas dos grupos, o procedimento após empate na prorrogação, W.O. e desistências com jogos já realizados. Não há vencedor automático nesses casos. As posições do 5º lugar em diante não são ordenadas.
3. Conferir os avisos sonoros em aparelho real. Se a IA for usada, validar a integração com a chave do servidor. Ambos são independentes da homologação dos cálculos esportivos.
4. Verificar o ambiente do provedor conforme [roteiro de publicação](publicacao.md). O Apache local usa HTTP de teste, sem comprovar TLS, configuração de cookies Secure ou permissões do provedor.
5. Obter autorização específica antes de criar o ZIP. Não há pacote nem envio ao servidor nesta etapa.