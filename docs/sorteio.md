[Voltar à página inicial](../README.md) · [Código da urna](../app/Services/Urna.php) · [Testar uma simulação](../tests/demonstrar-urna.php)

# Como conferir o sorteio do Lago de Pedra

Há duas perguntas diferentes para quem acompanhou a chamada. **Como o sistema escolhe os nomes?** E **como conferir se os grupos registrados correspondem aos anunciados?** A primeira pode ser examinada no código. A segunda exige comparar o resultado com uma evidência da transmissão.

<a id="quadro-de-conferencia"></a>

## Quadro de conferência

Esta transcrição usa os apelidos da captura de tela de 20/20 retiradas fornecida pela organização. Leia cada linha da esquerda para a direita para obter a sequência do pote. Leia cada coluna de cima para baixo para conferir os cinco integrantes do grupo.

| Pote | Grupo 01 | Grupo 02 | Grupo 03 | Grupo 04 |
|:---:|---|---|---|---|
| **1** | Rafa | Luís Enrico | Almeidense | Alexandre Bortolato |
| **2** | Hugo | Leandrin | Branco | Tiago |
| **3** | Mateus Adorno | Matheus Ambrosio | Júlio | Panone |
| **4** | Ivinho | Giselle | Eldo | Wellington |
| **5** | Alexandre Rodrigues | Alexandre Teixeira | Nelsinho | Mairon |

**Exemplo.** Leandrin aparece na segunda coluna do Pote 2. É a sexta retirada. Júlio aparece na terceira coluna do Pote 3. É a décima primeira. A última é Mairon, no Grupo 04.

Compare esta tabela com o [site do torneio](https://projetos.tec.br/projetos/lagodepedra/). A tabela é uma referência da captura e não consulta o banco em tempo real.

## O que foi definido antes de sortear

A organização escolheu os integrantes de cada pote com base na classificação do Campeonato Lago de Pedra, considerando os inscritos na edição e a inclusão de Leandrin no Pote 2. A [sugestão por apelidos](../app/Services/Urna.php#L5-L34) auxilia o operador. Ele pode conferir e ajustar os potes antes de iniciar.

A lista de cada pote define os quatro candidatos. A primeira posição na lista não reserva o Grupo 01. O botão de sorteio individual usa a classe [Urna](../app/Services/Urna.php). O sistema também mantém um [método clássico](../app/Services/Sorteio.php#L74-L117) com outros critérios para os cabeças de chave. São fluxos distintos.

## A matemática das retiradas

Considere um pote fictício com A, B, C e D. Se C sair primeiro, somente A, B e D seguem disponíveis. Se A sair em seguida, sobram B e D. A última retirada tem um único candidato.

| Retirada no pote | Candidatos disponíveis | Chance de cada candidato restante | Destino |
|---:|---:|---:|---|
| 1ª | 4 | 1/4 | Grupo 01 |
| 2ª | 3 | 1/3 | Grupo 02 |
| 3ª | 2 | 1/2 | Grupo 03 |
| 4ª | 1 | 1 | Grupo 04 |

Antes da primeira retirada, cada jogador tem a mesma chance de ocupar cada grupo. Por exemplo, para chegar ao Grupo 03, o jogador precisa ficar de fora das duas primeiras retiradas e sair na terceira. A probabilidade é **3/4 × 2/3 × 1/2 = 1/4**.

Cada pote admite **4 × 3 × 2 × 1 = 24** ordens. Para cinco potes fixos e quatro grupos identificados, há **24⁵ = 7.962.624** quadros possíveis. Essa conta descreve uma execução com escolhas uniformes e independentes entre potes. Ela não mede a força das equipes nem comprova o que aconteceu em uma chamada específica.

### Como o programa aplica essa regra

- **Pote.** O número de retiradas já realizadas é dividido por quatro, descartando a parte decimal. Com zero a três retiradas, o índice é zero e o programa usa o primeiro pote.
- **Escolha.** O [trecho da retirada](../app/Services/Urna.php#L208-L211) remove os IDs já escolhidos, renumera a lista e usa a função PHP `random_int` para escolher um índice entre zero e o último disponível.
- **Grupo.** A [publicação](../app/Services/Urna.php#L158-L169) usa o resto da divisão do índice da retirada por quatro, mais um. A sequência é 1, 2, 3, 4 e recomeça.
- **Gravação.** O servidor [confere a revisão](../app/Services/Urna.php#L171-L182) e [grava a operação](../app/Services/Urna.php#L219-L230) na mesma transação. Uma tela antiga não pode reaplicar a mesma retirada.
- **Apresentação.** O [JavaScript](../public/urna.js#L105-L168) recebe o estado do servidor. Depois, mostra a animação e anuncia o nome. É possível abrir novamente a tela e consultar o último estado salvo.

## A transmissão e a recuperação

O sorteio transmitido foi conduzido em modo **Ensaio**. Esse modo permitia descartar o resultado e voltar aos potes. O indicador “Ensaio” na captura identifica o modo utilizado. No código da versão 1.0.15, tanto Ensaio quanto Oficial passam pelo [mesmo bloco de retirada](historico/Urna-1.0.15.php.txt#L96-L135).

| Versão | O que o leitor pode examinar |
|---|---|
| [1.0.15](historico/Urna-1.0.15.php.txt#L96-L135) | Retiradas ao vivo, gravação, descarte de ensaio e publicação oficial. |
| [1.0.16](historico/Urna-1.0.16.php.txt#L110-L161) | Oficialização de um ensaio completo ainda ativo e confirmação para descartá-lo. |
| [1.0.17](../app/Services/Urna.php#L102-L169) | Busca de ensaios anteriores, referência da captura e possibilidade de reconstrução manual. |

### Por que há nomes em uma ordem específica no código?

A função [referencia](../app/Services/Urna.php#L102-L120) foi acrescentada na versão 1.0.17, depois da transmissão. Ela reproduz o quadro acima para comparar o histórico e preencher a sugestão de reconstrução manual. Só devolve essa sugestão quando todos os apelidos correspondem de forma única e pertencem aos potes esperados. A [tela de recuperação](../app/Views/recuperar_urna.php) usa a referência. A operação `retirar` usa apenas os candidatos do pote e a ordem já gravada.

**Recuperar pelo histórico** preserva a ordem de um registro anterior. **Reconstruir manualmente** permite ao administrador selecionar a composição a partir de uma imagem. A validação exige um participante de cada pote por grupo. Uma composição válida, por si só, não demonstra que aquela foi a ordem sorteada.

Em ambos os caminhos há uma [prévia privada](../public/index.php#L232-L258), confirmação escrita e uma etapa separada para publicação. A recuperação não executa uma nova escolha aleatória.

### O que a organização pode conferir no servidor

1. Consultar o método registrado para a versão publicada em **Histórico dos sorteios**. Na recuperação, o método informa o número do ensaio ou a reconstrução manual.
2. Comparar as quatro colunas do quadro publicado com a captura ou gravação da chamada. Se houver referência a um ensaio, conferir também seu registro de 20 retiradas.
3. Em caso de divergência, identificar o grupo, o pote e o apelido. Preservar os registros originais e omitir credenciais e contatos ao compartilhar evidências.

O repositório não contém o banco da competição nem uma evidência independente de qual caminho foi utilizado na hospedagem. Os registros administrativos ficam sob controle da organização. Uma nova execução da urna realiza outro sorteio e não reproduz o anterior.

## Como reproduzir os testes

Na raiz do projeto, em um terminal com PHP CLI 8.1+ e PDO SQLite, execute uma simulação em memória.

```sh
php tests/demonstrar-urna.php
```

A [demonstração](../tests/demonstrar-urna.php) chama a classe real. No final ela compara os grupos publicados localmente com a ordem registrada e verifica os 20 IDs. É normal obter quadros diferentes ao repetir o teste.

| Teste | O que verifica |
|---|---|
| [Urna](../tests/urna.php) | Composição, ensaio, pausa, retirada repetida, isolamento, prévia e reconstrução manual |
| [Homologação](../tests/homologacao.php) | Geração dos jogos, mata-mata, pódio, backup e restauração |
| [Atualização no Apache](../tests/apache_windows.py) | Recuperação de um ensaio descartado na 1.0.16 e comparação das 20 posições com a 1.0.17, usando pacotes locais |
| [Apresentação](../tests/urna.js) | Exibição dos potes, animação, pausa e retomada com dados simulados |

As cópias históricas estão em formato de texto para leitura. A [conferência dos arquivos](historico/README.md) informa de quais pacotes elas foram extraídas.

---

**Júlio César Valera** · Professor de Matemática, Programação e Robótica<br>
[Contato por e-mail](mailto:julio@utisoft.com.br) · [Voltar ao README](../README.md)