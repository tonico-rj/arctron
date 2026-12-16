# Testes automatizados

O que cada teste do projeto verifica. São **186 testes no backend** (PHPUnit), **62 no
frontend** (Vitest e Testing Library) e **4 de ponta a ponta** (Playwright, no navegador). Os nomes abaixo vêm das próprias suítes, e os
números batem com a saída de `php artisan test` e `npm test`.

## Como rodar

```sh
docker compose exec api php artisan test       # backend
docker compose exec frontend npm test          # frontend
docker compose --profile e2e run --rm e2e      # ponta a ponta (com o ambiente no ar)
```

O CI do GitHub roda os três a cada push ([workflow](../.github/workflows/integracao-continua.yml)).

## Como os testes são feitos

- **Backend em MySQL.** Os testes rodam num banco separado (`arctron_teste`), o mesmo
  motor do projeto, porque colunas geradas e `CHECK` não se comportam igual no SQLite.
  O banco de desenvolvimento nunca é apagado. Veja a
  [decisão 004](decisoes/004-testes-em-mysql.md).
- **Fila síncrona nos testes.** O RabbitMQ não é necessário: os jobs rodam na hora.
- **Gemini simulado.** Os testes do assistente usam respostas falsas (`Http::fake`), então
  não gastam cota nem dependem de internet.
- **Frontend com a API simulada.** O `fetch` é substituído por respostas de teste
  ([renderizar.tsx](../frontend/src/testes/renderizar.tsx)).

## Backend: 186 testes

| Área | Testes | Arquivo |
|------|-------:|---------|
| [Registro de compras](#registro-de-compras) | 28 | `Feature/Api/RegistrarCompraTest.php` |
| [Consulta de compras](#consulta-de-compras) | 36 | `Feature/Api/ListarComprasTest.php` |
| [Indicadores](#indicadores) | 16 | `Feature/Api/IndicadoresTest.php` |
| [Totais por cliente e por produto](#totais-por-cliente-e-por-produto) | 10 | `Feature/Api/TotaisTest.php` |
| [Clientes sem comprar](#clientes-sem-comprar) | 10 | `Feature/Api/ClientesInativosTest.php` |
| [Assistente de IA](#assistente-de-ia) | 13 | `Feature/Api/AssistenteTest.php` |
| [Integração WooCommerce](#integração-woocommerce) | 17 | `Feature/Integracoes/WebhookWooCommerceTest.php`, `Unit/ConversorPedidoTest.php` |
| [Regras do banco de dados](#regras-do-banco-de-dados) | 20 | `Feature/BancoDeDados/` |
| [Documentação da API](#documentação-da-api) | 5 | `Feature/DocumentacaoApiTest.php` |
| [Ambiente e fila](#ambiente-e-fila) | 4 | `Feature/SaudeTest.php`, `Feature/TestarFilaComandoTest.php` |
| [CPF e dinheiro](#cpf-e-dinheiro) | 27 | `Unit/CpfTest.php`, `Unit/DinheiroTest.php` |

Os testes de "dados inválidos" usam *data providers*: um mesmo teste roda com vários casos,
e cada caso conta como um teste. Por isso o total passa do número de métodos.

### Registro de compras

`POST /api/compras` ([RegistrarCompraTest](../backend/tests/Feature/Api/RegistrarCompraTest.php))

- **Caminho feliz:** registra uma compra nova (201) e grava cliente, produtos e itens.
- **Idempotência:** o mesmo código de referência devolve a compra original com
  `"duplicada": true` e status 200, sem criar outra.
- **Reaproveitamento:** cliente existente (mesmo CPF) é reaproveitado e atualizado;
  produto existente é reaproveitado ignorando maiúsculas; o mesmo produto repetido com o
  mesmo preço tem as quantidades somadas.
- **Datas:** uma data com fuso é convertida para o horário de Brasília.
- **Campos opcionais** (cidade, UF, observações) podem ser omitidos.
- **Dados inválidos (13 casos), recusados com 422 e sem gravar nada no banco:** CPF inválido, e-mail inválido, UF
  inexistente, soma dos produtos diferente do total, desconto maior que o total, desconto
  negativo, valor unitário negativo, quantidade zero, mais de 2 casas decimais, sem
  produtos, data inválida, sem código de referência e produto repetido com preços
  diferentes.
- **Mensagens:** os erros de validação vêm em português; JSON malformado responde 400.
- **Fila e e-mail:** a confirmação é enviada pela fila, vai para o cliente e mostra os
  itens e o desconto negativo.
- **Autenticação:** sem token a resposta é 401 (também sem o cabeçalho `Accept: application/json`),
  e o token gerado pelo comando `api:gerar-token` dá acesso.

### Consulta de compras

`GET /api/compras` ([ListarComprasTest](../backend/tests/Feature/Api/ListarComprasTest.php))

- **Listagem:** da compra mais recente para a mais antiga.
- **Filtros (18 casos):** código parcial, nome, e-mail e CPF do cliente (CPF com e sem
  pontuação, e parcial), UF minúscula, origem, data inicial, data final (inclui o dia
  inteiro), período de um dia, valor mínimo, faixa de valor, busca geral por código, nome,
  e-mail e CPF, filtros combinados e sem resultado.
- **Busca:** não ignora os demais filtros, e os curingas do LIKE (`%`, `_`) são buscados
  literalmente. Um termo com letras, como `WOO-2`, não procura os seus dígitos no CPF (antes,
  o "2" encontrava qualquer cliente com 2 no CPF); só números e pontuação, como `529.98`,
  continuam buscando no CPF.
- **Ordenação e paginação:** ordena por valor, pagina os resultados, e os links de
  paginação mantêm os filtros.
- **Filtros inválidos (8 casos), recusados:** data em outro formato, data final antes da
  inicial, valor máximo menor que o mínimo, valor negativo, ordenação por campo não
  permitido, direção inválida, página grande demais e UF inexistente.
- **Acesso:** a listagem não exige token.
- **Uma compra:** `GET /api/compras/{id}` devolve a compra; um id inexistente responde 404
  em português.

### Indicadores

`GET /api/indicadores` ([IndicadoresTest](../backend/tests/Feature/Api/IndicadoresTest.php))

- **Cálculos conferidos à mão:** resumo das compras (quantidade, totais, médias,
  descontos) e resumo dos produtos.
- **Rankings:** por cliente (pelo valor pago) e por produto, com o limite configurável.
- **Vendas por estado**, incluindo clientes sem localização, e **evolução mensal**.
- **Filtros:** respeita o período; o filtro por UF restringe também os produtos.
- **Consistência:** indicadores e listagem consideram as mesmas compras para os mesmos
  filtros.
- **Sem compras:** o filtro sem resultado devolve zeros, e não erro.
- **Cache:** o resultado fica em cache, e uma compra registrada pela API invalida o cache.
- **Filtros inválidos (3 casos):** limite zero, limite acima de 50 e data final antes da
  inicial.

### Totais por cliente e por produto

`GET /api/indicadores/clientes` e `/produtos` ([TotaisTest](../backend/tests/Feature/Api/TotaisTest.php))

- **Cálculos conferidos à mão** por cliente (compras, bruto, descontos, valor pago e
  ticket médio) e por produto (unidades, valor vendido, média por compra e preço médio).
- **Lista completa:** vai além do limite de 10 do ranking dos indicadores.
- **Paginação:** a ordem se mantém entre as páginas.
- **Consistência:** os números são os mesmos dos rankings de `GET /api/indicadores`.
- **Filtros:** respeita estado e período; sem compras no filtro, a lista vem vazia.
- **Paginação inválida (3 casos):** zero itens por página, mais de 100 e página zero.

### Clientes sem comprar

`GET /api/indicadores/clientes-inativos` ([ClientesInativosTest](../backend/tests/Feature/Api/ClientesInativosTest.php))

- **Faixas exclusivas** nos limites exatos de dias (até 30, 31 a 60, 61 a 90, mais de 90).
- **Compra mais recente:** usa a compra mais recente de cada cliente; uma data futura
  conta como zero dias.
- **Lista:** quem está há mais tempo sem comprar vem primeiro; filtrar pela faixa não
  muda o resumo.
- **Filtros:** estado e origem; busca por nome, e-mail ou CPF (um termo com letras não
  procura os seus dígitos no CPF).
- **Paginação**, faixas zeradas quando não há compras e validação dos parâmetros.

### Assistente de IA

`POST /api/assistente/perguntas` ([AssistenteTest](../backend/tests/Feature/Api/AssistenteTest.php)), com o Gemini simulado

- **Situação:** informa se o assistente está configurado; sem chave responde 503 com
  orientação.
- **Entrada:** valida a pergunta e o histórico.
- **Ciclo de ferramentas:** o modelo pede uma consulta de indicadores, o sistema a executa
  e devolve o resultado; vale também para clientes sem comprar.
- **Argumentos inválidos** voltam ao modelo como erro, para ele corrigir.
- **Privacidade:** a busca de compras **não envia CPF nem e-mail** ao provedor.
- **Resiliência:** o limite do plano gratuito vira uma mensagem clara; tenta de novo
  quando o Gemini está sobrecarregado e desiste após três tentativas; falha de rede vira
  503; um ciclo sem fim de ferramentas é interrompido.
- **Limite:** máximo de perguntas por minuto.

### Integração WooCommerce

([WebhookWooCommerceTest](../backend/tests/Feature/Integracoes/WebhookWooCommerceTest.php) e [ConversorPedidoTest](../backend/tests/Unit/ConversorPedidoTest.php))

- **Pedido pago vira compra** de origem `woocommerce`, e o processamento acontece na fila.
- **Idempotência:** reenviar o mesmo pedido não duplica a compra.
- **Pedidos que não viram compra:** ainda não pago (ignorado), sem CPF e outros eventos.
- **Assinatura HMAC:** assinatura inválida, requisição sem assinatura e corpo alterado são
  recusados; o *ping* de criação do webhook é respondido; sem segredo configurado a
  integração fica indisponível.
- **Conversor (6 testes):** converte o pedido para o formato da API; o frete não entra no
  valor da compra; busca o CPF nos metadados quando não vem no endereço; cliente fora do
  Brasil fica sem UF; a soma dos produtos bate mesmo com preço arredondado; só pedidos pagos
  viram compra.

### Regras do banco de dados

([CompraTest](../backend/tests/Feature/BancoDeDados/CompraTest.php),
[ItemCompraTest](../backend/tests/Feature/BancoDeDados/ItemCompraTest.php) e
[ClienteProdutoTest](../backend/tests/Feature/BancoDeDados/ClienteProdutoTest.php)):
provam que **é o banco que protege os dados**, não só a aplicação.

- **Colunas geradas:** o `valor_final` da compra e o `valor_total` do item são calculados
  pelo MySQL, e acompanham a alteração do desconto.
- **Restrições `CHECK`:** o banco recusa valor total negativo, desconto negativo, desconto
  maior que o total, quantidade zero e valor unitário negativo. Um desconto igual ao
  total é permitido.
- **Unicidade:** código de referência, CPF e nome de produto duplicados são recusados, e o
  mesmo produto não se repete na compra.
- **Integridade:** cliente com compras e produto com vendas não podem ser excluídos; excluir
  uma compra remove os itens.
- **Consistência:** a compra com itens tem o total igual à soma dos itens, cidade e UF são
  opcionais, e o seeder de demonstração gera dados consistentes.

### Documentação da API

([DocumentacaoApiTest](../backend/tests/Feature/DocumentacaoApiTest.php)): garante que o
Swagger gerado do código não fica desatualizado.

- A página `/docs/api` abre fora do ambiente local.
- A especificação OpenAPI lista todos os endpoints.
- Somente o envio de compras exige token.
- O envio de compras documenta as respostas 201 e 200, e o assistente documenta o 503.

### Ambiente e fila

- **Saúde** (`/api/saude`): responde ok quando todos os serviços respondem, e 503 quando o
  banco falha.
- **Fila:** o comando de teste envia um job para a fila, e o job envia o e-mail ao
  destinatário.

### CPF e dinheiro

- **CPF (10 testes):** válido com e sem pontuação, primeiro ou segundo dígito errado, todos
  os dígitos iguais, curto demais, longo demais e vazio; e a remoção da pontuação.
- **Dinheiro (17):** converte para centavos sem erro de `float` (0,1 + 0,2 dá exatamente 30
  centavos); lê texto, inteiro e o float que vem do JSON, com 1 ou 2 casas, sem zero à
  esquerda, negativo e o maior valor aceito pela API (13 casos); arredonda a terceira casa
  como o `round` do PHP; recusa texto que não é número (`12,50`); converte de centavos para
  decimal e formata em reais com separador de milhar.

## Frontend: 62 testes

Ficam ao lado de cada arquivo, em `frontend/src/**/*.test.ts(x)`.

| Arquivo | Testes | O que verifica |
|---------|-------:|----------------|
| `paginas/Painel.test.tsx` | 6 | Mostra os indicadores com o desconto negativo e em destaque; mostra o valor por mês com a legenda de valor pago e desconto; repassa os filtros da URL para a API; exibe a mensagem de erro da API; abre a lista completa de clientes com os filtros e a paginação (a posição continua na página 2); abre a lista de produtos depois de fechar a de clientes |
| `paginas/Compras.test.tsx` | 3 | Lista as compras com CPF formatado e desconto negativo; ordena pela coluna clicada e inverte a direção no segundo clique; avisa quando nenhuma compra corresponde aos filtros |
| `paginas/Clientes.test.tsx` | 1 | Repassa a busca e o estado da URL, mas não o período |
| `paginas/Assistente.test.tsx` | 4 | Envia a pergunta com o histórico e mostra a resposta formatada; pergunta pela sugestão e limpa com "Nova conversa"; mostra o erro da API e devolve a pergunta para a caixa de texto; avisa quando não está configurado e bloqueia o envio |
| `paginas/rankings.test.ts` | 2 | Monta o ranking de clientes com cidade e UF como complemento; usa o valor bruto no ranking de produtos e flexiona o plural |
| `componentes/CartaoRanking.test.tsx` | 4 | Mostra os 5 maiores e expande para todos; mantém a quantidade de linhas ao alternar para a tabela; não exibe o botão quando já cabem todos; mostra "Ver lista completa" só quando há para onde ir |
| `componentes/TabelaCompras.test.tsx` | 2 | Marca a coluna que ordena (`aria-sort`) e avisa qual coluna foi clicada; abre o detalhe pelo código e mostra o desconto negativo |
| `componentes/Paginacao.test.tsx` | 3 | Bloqueia "Anterior" na primeira página e avança; bloqueia "Próxima" na última; não aparece com uma página só |
| `componentes/FormularioPergunta.test.tsx` | 3 | Envia com Enter e quebra a linha com Shift+Enter; conta os caracteres e só libera o envio a partir de 3; bloqueia tudo quando o assistente não está configurado |
| `componentes/MensagemConversa.test.tsx` | 2 | Lista as consultas usadas pela IA, sem repetir; mostra a pergunta da pessoa como texto puro |
| `componentes/RankingBarras.test.tsx` | 2 | Desenha barras proporcionais ao maior valor; mostra os detalhes ao focar a linha pelo teclado |
| `componentes/ClientesInativos.test.tsx` | 4 | Mostra as quatro faixas com quantidade e percentual; lista os clientes com a última compra e os dias sem comprar; filtra pela faixa escolhida e repassa o estado do painel; avisa quando não há clientes |
| `componentes/TextoFormatado.test.tsx` | 2 | Monta parágrafos, listas e negrito; **não interpreta HTML vindo da IA** |
| `componentes/mapa/VendasPorEstado.test.tsx` | 3 | Desenha os 27 estados, inclusive os sem vendas; lista os totais por UF, inclusive compras sem estado informado; selecionar o estado no mapa destaca a linha na tabela |
| `componentes/mapa/estados.test.ts` | 4 | Divide os estados em 5 faixas com quantidades parecidas; ignora estados sem vendas e junta faixas repetidas; classifica cada valor na sua faixa; ordena pelo valor, calcula o percentual e nomeia os estados |
| `filtros/BarraFiltros.test.tsx` | 2 | Mostra todos os filtros nas abas de compras; na aba Clientes mostra só estado e busca |
| `filtros/filtros.test.ts` | 9 | Lê os filtros da URL e ignora período desconhecido; grava na URL somente o que difere do padrão; converte os períodos 30d, 90d, mês e ano em datas para a API (4 casos); usa as datas digitadas no período personalizado; descarta campos vazios e remove espaços; conta só os filtros avançados preenchidos |
| `formatacao.test.ts` | 6 | Formata moeda em reais; exibe o desconto como negativo, embora chegue positivo; não coloca sinal em desconto zero; formata CPF somente com dígitos; mantém o horário informado pela API, sem converter fuso; formata meses |

## Ponta a ponta: 4 testes

### Fluxo principal (3 testes)

Em [e2e/testes/compra.spec.ts](../e2e/testes/compra.spec.ts), com o Playwright no
Chromium, contra o ambiente de verdade (API, nginx, Vite, MySQL e fila). Seguem o fluxo
principal do desafio, em sequência:

| Teste | O que verifica |
|-------|----------------|
| Registra a compra pela API e não duplica no reenvio | `POST /api/compras` com token responde 201 e calcula o valor pago; o mesmo código responde 200 com `"duplicada": true` |
| A compra aparece na listagem e abre o detalhe | A busca pelo código encontra a compra, com o cliente, o desconto negativo e o valor pago; o detalhe lista os produtos |
| O painel soma a compra nos indicadores | Com a busca pelo código, os cartões "Valor pago" e "Descontos" e o ranking de clientes mostram a compra |

O teste cria o próprio token antes de começar e, no fim, apaga a compra, o cliente, os
produtos, o token e o cache dos indicadores: os dados de demonstração não mudam. Veja a
[decisão 016](decisoes/016-testes-ponta-a-ponta.md).

### Jornada completa (1 teste, só com a loja no ar)

Em [e2e/testes/jornada.spec.ts](../e2e/testes/jornada.spec.ts). Faz o caminho da
apresentação e salva uma captura de tela por passo, em `e2e/capturas/` e no relatório:

| Passo | O que verifica | Captura |
|-------|----------------|---------|
| Loja | Entra como `ana.ribeiro@exemplo.com`, põe a Camiseta no carrinho, aplica o cupom `ARCTRON10` e finaliza | `01-loja-checkout`, `02-loja-pedido-recebido` |
| Webhook e fila | A compra `WC-<número do pedido>` aparece em `GET /api/compras` (até 90 s) | — |
| Clientes | A busca por "Ana Ribeiro" mostra a última compra com a data de hoje | `03-painel-clientes` |
| Compras | A busca pelo código mostra a compra, com o desconto negativo, e abre o detalhe | `04-painel-compras` |
| Assistente | "Qual foi a última venda?" é respondida com o código da compra | `05-assistente` |

- **Sem a loja** (perfil `woocommerce` desligado, como no CI), o teste é pulado: a saída
  mostra `3 passed, 1 skipped`.
- **Sem a chave do Gemini**, só o passo do assistente fica de fora, com uma anotação no
  relatório; o resto da jornada continua sendo verificado.
- A resposta da IA muda a cada vez: o teste confere apenas que ela cita o código da compra.
- No fim, a compra é apagada do painel; o pedido continua no histórico da loja.
- Serve de ensaio da apresentação: rode na véspera e confira as capturas.

**Relatório.** Cada execução grava um relatório em `e2e/relatorio/index.html`: abra o arquivo
no navegador (no Windows, `start e2e\relatorio\index.html`). Para ver também o *trace* de um
teste que falhou, sirva o relatório pelo container e abra http://localhost:9323:

```sh
docker compose --profile e2e run --rm --no-deps -p 9323:9323 e2e npx playwright show-report relatorio --host 0.0.0.0
```

O fim da execução mostra esses comandos (e os de macOS e Linux). A dica padrão do Playwright,
`npx playwright show-report relatorio`, só funciona dentro do container e foi trocada por esse
aviso (`e2e/apoio/avisoRelatorio.ts`).

## O que os testes não cobrem

- **Os testes de ponta a ponta cobrem só o fluxo principal.** As demais telas são
  testadas com a API simulada; a conferência visual (temas claro e escuro, celular) foi
  feita à mão.
- **O Gemini real não é chamado nos testes.** O contrato com a API dele é coberto pelas
  respostas simuladas.
- **Os testes de componentes não medem o visual dos gráficos**, só o que eles mostram e
  como respondem ao teclado.
