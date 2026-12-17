# Diferenciais do desafio

Como o projeto atende cada item da seção "Diferenciais" do [enunciado](desafio.md), com o
caminho do código para conferir. Quando um item é atendido só em parte, isso está dito.

| # | Diferencial | Situação |
|---|-------------|----------|
| 1 | Testes automatizados | Atendido |
| 2 | Ambiente de desenvolvimento (Docker) | Atendido |
| 3 | Boa documentação e boas práticas | Atendido |
| 4 | Código limpo e bem escrito | Atendido |
| 5 | DDD, TDD, SOLID, Clean Code, Command Bus, GraphQL, Design Patterns | SOLID, Clean Code e Design Patterns atendidos; DDD e Command Bus em parte; TDD e GraphQL não |
| 6 | GitHub para versionar | Atendido |
| 7 | Brokers de mensagens | Atendido (RabbitMQ) |

## 1. Testes automatizados

- **Backend:** 186 testes (PHPUnit) rodando em MySQL, o mesmo banco do projeto, em um
  banco separado (`arctron_teste`). Cobrem validação, idempotência, filtros, indicadores
  com valores calculados à mão, regras do banco (`CHECK`, colunas geradas), webhook do
  WooCommerce e assistente de IA. Veja [backend/tests](../backend/tests).
- **Frontend:** 62 testes (Vitest e Testing Library) para páginas, filtros, gráficos e
  formatação. Ficam ao lado de cada arquivo, em `frontend/src/**/*.test.tsx`.
- **Ponta a ponta:** 4 testes com o Playwright, no navegador, contra o ambiente em
  Docker. Três registram uma compra pela API e a conferem na listagem e no painel, e
  rodam também no CI. O quarto faz a jornada completa: venda na loja WooCommerce,
  Clientes, Compras e a pergunta ao assistente de IA, salvando uma tela por passo. Veja a [decisão 016](decisoes/016-testes-ponta-a-ponta.md).
- **Por que MySQL nos testes:** SQLite não se comporta igual nas colunas geradas e nas
  `CHECK`. Veja a [decisão 004](decisoes/004-testes-em-mysql.md).

## 2. Ambiente de desenvolvimento

`docker compose up -d --build` sobe API, worker da fila, painel, MySQL, RabbitMQ e
Mailpit, sem instalar PHP, Node ou MySQL na máquina. A API prepara a si mesma na primeira
subida (dependências, `.env`, chave e migrations). A loja WooCommerce de demonstração é
opcional (`--profile woocommerce`).

O roteiro com o resultado esperado em cada etapa está em
[instalacao-passo-a-passo.md](instalacao-passo-a-passo.md). Foi validado a partir de um
clone limpo.

## 3. Documentação e boas práticas

- [README](../README.md): mapa de cada pedido do desafio, arquitetura, API e problemas
  comuns.
- **Swagger interativo** em `/docs/api`, gerado do código: não fica desatualizado.
- **16 decisões de arquitetura** em [decisoes/](decisoes/README.md), cada uma com
  contexto, decisão e consequências.
- [Modelo de dados](modelo-de-dados.md) com o diagrama entidade-relacionamento e as
  regras que o banco garante.
- [Estrutura do frontend](../frontend/estrutura.md) com os componentes React.
- **Integração contínua** ([workflow](../.github/workflows/integracao-continua.yml)): a
  cada push roda Pint (estilo), Larastan nível 6 (análise estática) e os testes.

## 4. Código limpo

- **Métodos pequenos que se explicam sozinhos.** O registro de compra,
  [RegistrarCompra](../backend/app/Acoes/RegistrarCompra.php#L26-L49), lê como uma
  história: busca a compra existente, grava numa transação e trata a corrida entre duas
  requisições iguais.
- **Comentários só onde a lógica não é óbvia**, explicando o porquê. Por exemplo, o
  desempate por `id` em
  [ConsultarCompras](../backend/app/Consultas/ConsultarCompras.php#L26-L28): sem ele,
  compras com a mesma data podem aparecer em páginas diferentes.
- **Objetos imutáveis e tipados**, como
  [DadosCompra](../backend/app/Dados/DadosCompra.php) (`final readonly`).
- **Nomes do domínio em português**, convenção do projeto.

## 5. Princípios e padrões

### O que o projeto usa

| Tema | Onde |
|------|------|
| Responsabilidade única | [EnviarConfirmacaoCompra](../backend/app/Listeners/EnviarConfirmacaoCompra.php) e [InvalidarCacheIndicadores](../backend/app/Listeners/InvalidarCacheIndicadores.php) reagem ao mesmo evento, cada um com um único trabalho |
| Inversão de dependência e Strategy | A interface [ProvedorAssistente](../backend/app/Assistente/ProvedorAssistente.php) esconde o provedor de IA. O [AppServiceProvider](../backend/app/Providers/AppServiceProvider.php#L25-L33) escolhe a implementação pelo `.env`: trocar de provedor é criar uma classe |
| Reuso e aberto/fechado | `RegistrarCompra` serve à API e ao WooCommerce. Uma origem nova só precisa de um conversor para `DadosCompra` |
| Injeção de dependência | [FerramentasVendas](../backend/app/Assistente/FerramentasVendas.php#L30-L34) recebe as consultas pelo construtor e reaproveita as do painel |
| Objetos de dados (DTO) | [App\Dados](../backend/app/Dados): `DadosCompra`, `DadosCliente` e `DadosItemCompra` |
| Query Object | [ConsultarCompras](../backend/app/Consultas/ConsultarCompras.php), [CalcularIndicadores](../backend/app/Consultas/CalcularIndicadores.php) e [FiltrarCompras](../backend/app/Consultas/FiltrarCompras.php) isolam a leitura |
| Eventos de domínio | [CompraRegistrada](../backend/app/Events/CompraRegistrada.php) só é disparado depois que a transação confirma (`ShouldDispatchAfterCommit`): nunca sai e-mail de uma compra inexistente |
| Cadeia de responsabilidade | [ValidarAssinaturaWooCommerce](../backend/app/Http/Middleware/ValidarAssinaturaWooCommerce.php#L35-L40) valida o HMAC com `hash_equals`, que compara em tempo constante |
| Consumidor idempotente | `RegistrarCompra` combina verificação prévia, índice único no banco e tratamento da corrida |

### O que atende só em parte, ou não

- **DDD: em parte.** O projeto tem a linguagem do negócio em português, objetos de
  dados, enums, eventos e ações de negócio. Não adota agregados nem repositórios: as
  ações usam o Eloquent direto, porque o escopo não pedia mais camadas.
- **Command Bus: em parte, sem o nome.** A importação de pedidos do WooCommerce
  ([ImportarPedidoWooCommerce](../backend/app/Jobs/ImportarPedidoWooCommerce.php)) é um
  comando assíncrono: é despachado com `::dispatch(...)` e executado pelo método
  `handle`, que recebe as dependências pelo container. É o barramento do próprio
  Laravel. Não há um Command Bus dedicado, como o Symfony Messenger, com mapa de
  comandos e handlers.
- **TDD: não comprovável.** Há testes para cada regra de negócio, mas eles não foram
  necessariamente escritos antes do código. O projeto afirma que "os testes acompanham
  cada funcionalidade", não que seguiu TDD.
- **GraphQL: não.** A API é REST, que o enunciado permitia.

## 6. GitHub

O projeto foi desenvolvido em branches por etapa (`configuracao/`, `funcionalidade/`,
`integracao/`, `documentacao/`), cada uma entregue em um pull request com título e
descrição em português, e mesclada na `main` com o CI verde.

## 7. Brokers de mensagens (RabbitMQ)

- **Duas filas de verdade:** o e-mail de confirmação da compra
  ([EnviarConfirmacaoCompra](../backend/app/Listeners/EnviarConfirmacaoCompra.php), com
  `tries` e `backoff`) e a importação dos pedidos do WooCommerce
  ([ImportarPedidoWooCommerce](../backend/app/Jobs/ImportarPedidoWooCommerce.php)).
- **Falhas tratadas:** uma falha temporária é tentada de novo; um pedido com dados
  inválidos falha direto e fica registrado em `failed_jobs` e no log.
- **Conexão:** [config/queue.php](../backend/config/queue.php#L94-L107) e o serviço
  `fila` do Docker, que roda o `queue:work`. O painel do RabbitMQ fica em
  http://localhost:15672.
- **Sem dependência do broker:** o código usa só a interface de fila do Laravel, então
  `QUEUE_CONNECTION=database` troca o RabbitMQ sem mexer no código. Veja a
  [decisão 001](decisoes/001-fila-configuravel.md).

## Além do que o enunciado listou

- **Assistente de IA** que responde sobre as vendas chamando funções de leitura, sem
  SQL e sem enviar CPF nem e-mail ao provedor
  ([decisão 014](decisoes/014-assistente-ia.md)).
- **Mapa de vendas por estado** e aba de **clientes sem comprar** há 30, 60 e 90 dias.
- **Acessibilidade nos gráficos:** visão em tabela, tooltips por teclado e temas claro
  e escuro.
- **Segurança básica:** token para registrar compras, assinatura HMAC no webhook e
  limite de requisições.
