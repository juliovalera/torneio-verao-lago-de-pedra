<p align="center">
  <img src="logo/escudo2.png" width="238" alt="Escudo do 1º Torneio de Verão do Lago de Pedra">
</p>

<h1 align="center">Torneio de Verão do Lago de Pedra</h1>

<p align="center"><strong>Futebol de botão · 12 toques · Botões oficiais</strong><br>
23 de janeiro de 2027 · 9h · Horário de Brasília</p>

<p align="center">
  <a href="https://projetos.tec.br/projetos/lagodepedra/"><strong>Site do torneio</strong></a> ·
  <a href="docs/sorteio.md"><strong>Conferir o sorteio</strong></a> ·
  <a href="app/Services/Urna.php#L208-L211"><strong>Ver a retirada no código</strong></a>
</p>

---

No site, o link **Código-fonte no GitHub** fica no rodapé. Abaixo dos grupos publicados pela urna desta edição, **Como foi feito o sorteio?** abre o guia para os participantes.

## Como o meu grupo foi formado?

A organização distribuiu os 20 botonistas em **cinco potes de quatro**. Em cada pote, o sistema sorteia a ordem dos quatro nomes. O primeiro vai para o Grupo 01, o segundo para o 02, o terceiro para o 03 e o último para o 04. A sequência recomeça no pote seguinte.

**Os cabeças e os vice-cabeças também passam pela urna.** O pote define com quem cada jogador disputa uma posição. A ordem de saída define o grupo.

| Pote | Critério | Grupo 01 | Grupo 02 | Grupo 03 | Grupo 04 |
|:---:|:---|---:|---:|---:|---:|
| 1 | Cabeças de chave | 1ª | 2ª | 3ª | 4ª |
| 2 | Vice-cabeças | 5ª | 6ª | 7ª | 8ª |
| 3 | Terceira vaga | 9ª | 10ª | 11ª | 12ª |
| 4 | Quarta vaga | 13ª | 14ª | 15ª | 16ª |
| 5 | Quinta vaga | 17ª | 18ª | 19ª | 20ª |

Os números da tabela indicam **retiradas**, não posições no campeonato. Por exemplo, a 14ª retirada é a segunda do Pote 4. Esse jogador entra no Grupo 02.

### Onde o programa escolhe o nome?

A [classe Urna, linhas 208 a 211](app/Services/Urna.php#L208-L211) executa a retirada no servidor. Estas são as três instruções centrais da versão 1.0.17.

```php
$restantes=array_values(array_diff($s['potes'][intdiv($n,4)],$s['ordem']));
$retirado=$restantes[random_int(0,count($restantes)-1)];
$s['ordem'][]=$retirado;
```

1. Identifica o pote da vez e exclui quem já saiu.
2. Escolhe uma posição aleatória entre as que restam.
3. Acrescenta o jogador ao fim da sequência. O servidor grava a retirada e a [tela de apresentação](public/urna.js#L136) exibe o resultado.

Com quatro nomes no pote, cada um tem **1 chance em 4** de sair primeiro. Na última retirada, sobra apenas um nome. A animação, a locução e a integração opcional com IA não participam da escolha.

> [!IMPORTANT]
> **Sobre a transmissão desta edição.** As retiradas aconteceram com a central em modo Ensaio. A versão 1.0.15 usa o mesmo trecho de sorteio nos modos Ensaio e Oficial. Versões posteriores acrescentaram a oficialização e a recuperação. A versão 1.0.17 inclui a composição da captura de tela como referência para conferência e reconstrução manual. Consulte [a explicação e as versões da urna](docs/sorteio.md) para distinguir a retirada original de uma recuperação.

### O que posso verificar?

| Quero conferir | Onde encontrar |
|---|---|
| Os 20 nomes da imagem, por pote e grupo | [Quadro de conferência](docs/sorteio.md#quadro-de-conferencia) |
| A regra de escolha antes da recuperação | [Urna da versão 1.0.15](docs/historico/Urna-1.0.15.php.txt#L96-L135) |
| O tratamento de duplicidades e potes | [Validação do resultado](app/Services/Urna.php#L87-L99) |
| A diferença entre histórico e digitação manual | [Recuperação e prévia](app/Services/Urna.php#L102-L156) |
| Como a ordem vira quatro grupos | [Publicação](app/Services/Urna.php#L158-L169) |
| Os testes de pausa, reenvio, recuperação e publicação | [Testes da urna](tests/urna.php) |

O código permite examinar as regras e fazer novas simulações. Por si só, ele não comprova qual versão estava no servidor no horário da chamada nem qual caminho foi usado para oficializar o resultado. Para conferir a execução histórica, compare a transmissão ou captura com os grupos publicados e o registro da organização.

## Experimente a urna

Com PHP 8.1 ou superior e PDO SQLite, baixe este repositório e execute na pasta do projeto.

```sh
php tests/demonstrar-urna.php
```

No Windows, se a extensão estiver na pasta `ext` do PHP, também é possível usar o script do projeto.

```powershell
.\bin\dev.ps1 tests/demonstrar-urna.php
```

A [demonstração](tests/demonstrar-urna.php) usa jogadores fictícios de A1 a E4 e SQLite em memória. Ela imprime as 20 retiradas e verifica se cada grupo recebeu um jogador de cada pote, sem repetição. Cada execução produz um novo sorteio. Nenhum acesso à hospedagem ou senha administrativa é necessário.

## Do cadastro ao pódio

O sistema acompanha inscrições, controle de vagas e lista de espera, sorteio, programação dos campos, resultados e classificação. Na edição de 20 jogadores, cada grupo disputa dez partidas. Os dois primeiros avançam às quartas de final.

| Fase | Partidas |
|---|---:|
| Quatro grupos de cinco | 40 |
| Quartas de final | 4 |
| Semifinais | 2 |
| Disputa de terceiro lugar e final | 2 |
| **Total** | **48** |

A página pública oferece ajuste de letras, alto contraste, comandos de voz compatíveis com o navegador e contagem regressiva. A organização dispõe de avisos por e-mail, relatórios e backup com confirmação de restauração.

## Documentação técnica

| Documento | Conteúdo |
|---|---|
| [Guia do sorteio](docs/sorteio.md) | Matemática, código, referência da captura e limites da verificação |
| [Manual de operação](docs/manual.md) | Painel, inscrições, sorteio, jogos, acessibilidade e ambiente local |
| [Instalação e atualização](docs/publicacao.md) | Hospedagem compartilhada, cPanel e armazenamento privado |
| [Homologação local](docs/homologacao.md) | Cenários simulados e registro dos testes |
| [Histórico de versões](CHANGELOG.md) | Evolução do programa até a versão 1.0.18 |

<details>
<summary><strong>Para desenvolvedores · estrutura e testes</strong></summary>

O sistema usa PHP, PDO SQLite, HTML, CSS e JavaScript. Os horários seguem `America/Sao_Paulo`.

| Diretório | Responsabilidade |
|---|---|
| [app/Services](app/Services) | Regras de inscrição, urna, partidas e classificação |
| [app/Core](app/Core) | Banco, autenticação, instalação e restauração |
| [app/Views](app/Views) | Páginas públicas, painel e apresentação |
| [public](public) | Entrada HTTP, scripts e estilos |
| [database/migrations](database/migrations) | Estrutura e restrições do banco |
| [tests](tests) | Simulações e verificações automatizadas |

```powershell
.\bin\dev.ps1 tests/run.php
.\bin\dev.ps1 tests/homologacao.php --urna
```

A primeira suíte inicia um servidor HTTP local e exercita o sistema. A segunda simula torneios até a homologação do pódio. Os testes usam bancos descartáveis.

</details>

**Privacidade.** O repositório inclui os apelidos usados no quadro público e exemplos de teste. Banco de produção, contatos privados dos jogadores, credenciais, registros de auditoria e backups ficam fora da publicação. Para relatar uma divergência, informe o pote e o grupo sem divulgar telefones ou dados de acesso.

---

## Créditos

**Júlio César Valera**<br>
Professor de Matemática, Programação e Robótica<br>
Desenvolvimento e documentação do sistema<br>
[**julio@utisoft.com.br**](mailto:julio@utisoft.com.br)