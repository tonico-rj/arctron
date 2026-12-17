# Desafio Fullstack Arctron

Dashboard de compras: API Laravel que recebe/consulta compras e agrega métricas,
frontend React com dashboard, integração com e-commerce e fila de mensagens.
O enunciado completo está em [docs/desafio.md](docs/desafio.md).

## Stack

- **Backend:** Laravel 13 / PHP 8.4 — pasta `backend/`
- **Frontend:** React 19 + Vite + TypeScript — pasta `frontend/`
- **Banco:** MySQL 8.4
- **Fila:** RabbitMQ (pacote `vladimir-yuldashev/laravel-queue-rabbitmq`)
- **E-mail local:** Mailpit
- Tudo roda via Docker Compose (`docker-compose.yml` na raiz)

## Regras do projeto (obrigatórias)

1. **Nomes em português** para branches, tabelas, campos, variáveis, classes e
   métodos próprios. Exceção: métodos/convenções padrão do Laravel e do React
   (`index`, `store`, `handle`, `up`, `down`, `render`, `useEffect` etc.).
   - Models com plural irregular devem declarar `$table` (ex.: `ItemCompra` -> `itens_compra`).
2. **Branches:** prefixos `configuracao/`, `funcionalidade/`, `documentacao/`,
   `integracao/`, `correcao/`. Sempre confirmar o nome com o usuário antes de criar.
3. **Uma etapa por vez:** ao terminar um ambiente/funcionalidade, avisar o usuário
   para testar antes de seguir.
4. **Commits e PRs em português.**
5. **Código limpo**, comentários apenas onde a lógica não é óbvia (explicar o *porquê*).
6. **Testes** acompanham cada funcionalidade (`backend/tests`).
7. **Valores monetários:** `DECIMAL(12,2)`, sempre positivos no banco (CHECK constraints);
   desconto é exibido como negativo/vermelho só no frontend. Somas em SQL, nunca em
   float no PHP. Valores derivados (`compras.valor_final`, `itens_compra.valor_total`)
   são colunas geradas pelo banco e não são preenchíveis. Ver `docs/decisoes/002`.
8. **Decisões relevantes** são registradas em `docs/decisoes/` (contexto, decisão, consequências).
9. **Fila configurável:** o código nunca depende do RabbitMQ diretamente. Produção
   (Hostinger compartilhada) usa `QUEUE_CONNECTION=database` + cron.

## Modelo de dados

`clientes` (cpf único; cidade/uf opcionais) 1—N `compras` (codigo_referencia único;
valor_total, valor_desconto, valor_final gerado; origem: enum `OrigemCompra`)
1—N `itens_compra` (quantidade, valor_unitario, valor_total gerado) N—1 `produtos` (nome único).
Migrations nomeadas `criar_tabela_*`. A tabela `users` segue o padrão do Laravel.

## Arquitetura do backend

Fluxo de escrita: `FormRequest` (valida e normaliza; `paraDados()`) -> objeto
`App\Dados\*` (readonly, valores em centavos) -> ação `App\Acoes\*` (regra de
negócio, transação) -> evento -> listener `ShouldQueue` -> e-mail.
- `App\Acoes\RegistrarCompra`: idempotente por `codigo_referencia` (201 nova / 200 duplicada).
  Integrações (WooCommerce) devem converter seu payload para `DadosCompra` e reutilizá-la.
- Fluxo de leitura: `ListarComprasRequest::paraFiltros()` -> `App\Consultas\FiltrosCompras`
  -> `App\Consultas\ConsultarCompras` (filtros LIKE escapados, paginação). Ver `docs/decisoes/008`.
- Filtros compartilhados: `FiltrosComprasRequest` (base) e `App\Consultas\FiltrarCompras`
  (colunas sempre qualificadas com `compras.`), usados pela listagem e pelos indicadores.
  A `busca` só procura no CPF quando o termo parece um CPF (`FiltrarCompras::digitosDeCpf`).
- Integração WooCommerce: webhook `POST /api/integracoes/woocommerce/pedidos` (assinatura HMAC,
  middleware `ValidarAssinaturaWooCommerce`) -> job `ImportarPedidoWooCommerce` ->
  `Integracoes\WooCommerce\ConversorPedido` (formato de `POST /api/compras`) -> mesmas regras de
  `RegistrarCompraRequest` (métodos estáticos `normalizar`, `validarRegrasDeNegocio`, `criarDados`)
  -> `RegistrarCompra`. Ver `docs/decisoes/012`.
- `App\Consultas\CalcularIndicadores`: agregações em SQL (ROUND 2 casas) com cache versionado,
  invalidado pelo listener síncrono `InvalidarCacheIndicadores`. Ver `docs/decisoes/009`.
- `App\Consultas\TotaisAgrupados`: consultas por cliente e por produto, usadas pelo ranking de
  `CalcularIndicadores` (com limite) e pelas listas completas paginadas
  `GET /api/indicadores/clientes` e `/produtos` (`TotaisController`, `TotaisRequest`).
- `App\Consultas\ConsultarClientesInativos` (`GET /api/indicadores/clientes-inativos`): faixas
  exclusivas de `App\Enums\FaixaInatividade`, sem filtro de período e sem cache. Ver `docs/decisoes/013`.
- Assistente de IA (`POST /api/assistente/perguntas`): `App\Assistente\AssistenteVendas` ->
  `ProvedorAssistente` (hoje `Gemini\ProvedorGemini`, REST `generateContent`; escolhido por
  `ASSISTENTE_PROVEDOR`) -> ferramentas de leitura em `FerramentasVendas`, que reaproveitam as
  consultas do painel. A IA nunca recebe SQL, CPF nem e-mail. Chave em `GEMINI_API_KEY`
  (`backend/.env`, nunca no Git). Testes usam `Http::fake`. Ver `docs/decisoes/014`.
- `App\Suporte\Cpf` e `App\Suporte\Dinheiro` (contas em centavos; o valor é lido como texto,
  casa a casa, e nenhuma conta usa float).
- Fuso `America/Sao_Paulo`; datas recebidas são convertidas antes de gravar.
- Documentação da API (Scramble, `/docs/api`) é gerada do código: docblock do método do
  controller = título (1ª linha) + descrição; comentários com `@example` acima das regras de
  validação = descrição/exemplo dos campos; `@unauthenticated` em rotas públicas;
  `#[Group]` e `#[Response]` para grupos e respostas extras. Manter tudo em português.
- Após alterar Jobs/Listeners/Mailables: `docker compose restart fila`.
- Após reiniciar o `api`, reiniciar também o `nginx` (ele guarda o IP antigo do PHP-FPM: 502).
- Após trocar de branch (git checkout) com o ambiente rodando: `docker compose restart frontend`
  (o Vite pode reiniciar no meio da troca e perder o proxy `/api`).

## Arquitetura do frontend

- `src/api/`: tipos da API, `buscarJson` e hooks do React Query (`useIndicadores`, `useCompras`).
- `src/filtros/`: filtros ficam na URL (`useFiltros`); `filtrosParaApi` converte o período
  em datas. Painel e listagem usam os mesmos filtros.
- `src/formatacao.ts`: toda formatação pt-BR; desconto negativo só aqui.
- Abas: Painel, Compras, Clientes e Assistente (`paginas/`); a aba Assistente não mostra a `BarraFiltros`. Na aba Clientes a `BarraFiltros` usa
  `apenasClientes` (só Estado e Busca).
- Gráficos: uma cor (`--serie-1`; desconto empilhado em `--serie-desconto`; faixas de clientes
  sem comprar em `--status-*`, sempre com rótulo escrito), visão em tabela em todo gráfico, tooltip acessível por
  teclado. Tokens de cor em `src/index.css` (claro/escuro). Ver `docs/decisoes/011`.
- `frontend/public/.htaccess`: roteamento do React na hospedagem Apache (vai para `dist/` no build; a URL da API entra por `VITE_URL_API`).
- Documentação para o avaliador: `README.md` (visão geral, mapa do desafio, arquitetura), `docs/apresentacao.md` (roteiro) e `docs/imagens/` (capturas; refazer se a interface mudar).
- Testes com Vitest + Testing Library em `src/**/*.test.ts(x)`, simulando o `fetch`
  (`src/testes/renderizar.tsx`).

## Comandos

Nunca rodar PHP/Composer/Node direto no host: tudo via container.

```sh
docker compose up -d --build                 # sobe o ambiente
docker compose exec api php artisan test     # testes do backend
docker compose exec api php artisan migrate  # migrations
docker compose exec api php artisan migrate:fresh --seed  # recria banco com dados de demonstração
docker compose exec api composer require x   # dependências PHP
docker compose exec frontend npm install x   # dependências JS
docker compose exec api vendor/bin/pint --test                        # estilo (Pint)
docker compose exec api vendor/bin/phpstan analyse --memory-limit=1G  # Larastan (nível 6)
docker compose exec frontend npm test        # testes do frontend (Vitest)
docker compose exec frontend sh -c "npx tsc -b && npm run lint"  # tipos e lint
docker compose logs -f fila                  # acompanha o worker da fila
docker compose exec api php artisan api:gerar-token <sistema>  # token para POST /api/compras
docker compose restart fila                  # obrigatório após alterar Jobs
docker compose --profile woocommerce up -d   # loja WooCommerce de demonstração (porta 8081)
docker compose --profile woocommerce run --rm woocommerce-cli criar-pedido [CUPOM]  # pedido de teste
docker compose --profile e2e run --rm e2e    # testes de ponta a ponta (Playwright), com o ambiente no ar; com a loja, inclui a jornada completa (capturas em e2e/capturas)
```

## Integração contínua

`.github/workflows/integracao-continua.yml` (todo push; resultado aparece no PR): backend com Pint, Larastan
e testes no MySQL 8.4; frontend com build, oxlint e Vitest; ponta a ponta (sobe o Compose e roda o
Playwright da pasta `e2e/`, que cria o próprio token e apaga o que gravou). Rode o mesmo
localmente antes de abrir PR. Ver `docs/decisoes/015` e `016`.

## Arquitetura do ambiente

| Serviço    | Função                                            | Porta host |
|------------|---------------------------------------------------|------------|
| `api`      | PHP-FPM; prepara app (composer, .env, migrations) | —          |
| `fila`     | `queue:work` consumindo o RabbitMQ                | —          |
| `nginx`    | Servidor web da API                               | 8000       |
| `frontend` | Vite dev server; proxy `/api` -> nginx            | 5173       |
| `mysql`    | Banco de dados                                    | 3307       |
| `rabbitmq` | Broker + painel                                   | 15672      |
| `mailpit`  | Caixa de e-mails de teste                         | 8025       |
| `e2e` (perfil) | Playwright: testes de ponta a ponta da pasta `e2e/` contra `frontend` e `nginx` | — |
| `woocommerce` (perfil) | Loja WordPress + WooCommerce; `woocommerce-cli` configura, `woocommerce-agendador` entrega webhooks | 8081 |

- Testes usam o banco MySQL `arctron_teste` (RefreshDatabase) e fila `sync`
  (ver `backend/phpunit.xml`). O banco é criado por `docker/mysql/criar-banco-testes.sh`.
- `backend/vendor` e `frontend/node_modules` ficam nos volumes `vendor_backend` e `node_modules_frontend` (desempenho no Docker Desktop); o entrypoint
  reinstala quando o hash do `composer.lock` muda. Ver `docs/decisoes/010`.
- `docker/php/entrypoint.sh` adapta permissões: no Windows/Mac roda como root;
  no Linux alinha o `www-data` ao UID do dono dos arquivos.
