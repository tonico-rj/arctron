# Arctron — Dashboard de Compras

[![Integração contínua](https://github.com/tonico-rj/arctron/actions/workflows/integracao-continua.yml/badge.svg)](https://github.com/tonico-rj/arctron/actions/workflows/integracao-continua.yml)

Solução para o [Desafio Fullstack Arctron](docs/desafio.md): uma API em Laravel que
registra e consulta compras e calcula métricas, um dashboard em React, fila de
mensagens com RabbitMQ, integração com uma loja WooCommerce e um assistente de IA
que responde perguntas sobre as vendas.

![Painel de compras](docs/imagens/painel.png)

## Antes de rodar: checklist

**Instalar (uma vez)**

- [ ] **Docker Desktop** (Windows ou Mac) ou Docker Engine com Compose v2 (Linux), **aberto e rodando**.
- [ ] **Git**, para clonar o repositório.
- [ ] Cerca de **4 GB livres** para as imagens (mais 2,6 GB se for rodar os testes de ponta a ponta).
- [ ] Portas livres: **5173, 8000, 3307, 8025, 15672** e, para a loja, **8081**.

Não é preciso instalar PHP, Composer, Node nem MySQL: tudo roda nos containers.

**Subir (na pasta do projeto)**

- [ ] `docker compose up -d --build`: API, painel, banco, fila e caixa de e-mails.
- [ ] `docker compose --profile woocommerce up -d`: **a loja WooCommerce é um passo à parte.**
      Sem ele, http://localhost:8081 não abre e não há como mostrar pedidos da loja virando
      compras. Na primeira vez leva 1 a 2 minutos; espere aparecer "Loja pronta" em
      `docker compose logs -f woocommerce-cli`.
- [ ] `docker compose exec api php artisan migrate:fresh --seed`: 50 compras de exemplo.
- [ ] *(opcional)* `GEMINI_API_KEY` no `backend/.env`, para a aba Assistente
      ([como obter](#assistente-de-ia)). Sem a chave, o resto funciona normalmente.

**Conferir**

- [ ] `docker compose --profile woocommerce ps`: tudo `Up`; `api`, `mysql` e `rabbitmq` como `healthy`.
- [ ] http://localhost:5173 (painel), http://localhost:8081 (loja) e http://localhost:8025 (e-mails) abrem.

Passo a passo detalhado, com o resultado esperado de cada etapa:
[docs/instalacao-passo-a-passo.md](docs/instalacao-passo-a-passo.md).

## Para o avaliador: 5 minutos

1. **Subir o ambiente** seguindo o [checklist acima](#antes-de-rodar-checklist)
   (só precisa de Docker; a primeira vez leva alguns minutos):
   ```sh
   docker compose up -d --build
   docker compose --profile woocommerce up -d                 # loja: passo à parte
   docker compose exec api php artisan migrate:fresh --seed   # 50 compras de exemplo
   ```
2. **Abrir o painel** em http://localhost:5173: indicadores, mapa por estado, rankings com
   a lista completa, listagem de compras com filtros, clientes sem comprar e o assistente de IA.
3. **Registrar uma compra pelo Swagger** em http://localhost:8000/docs/api. O token sai de
   `docker compose exec api php artisan api:gerar-token avaliacao`; envie duas vezes o mesmo
   código para ver o `201` e depois o `200` com `"duplicada": true`. O e-mail de confirmação
   chega pela fila em http://localhost:8025.
4. **Ver como cada diferencial foi atendido**, com o link para o código, em
   [docs/diferenciais.md](docs/diferenciais.md). O que cada um dos testes verifica está em
   [docs/testes.md](docs/testes.md).
5. **Ler as duas decisões centrais:** [dinheiro](docs/decisoes/002-valores-monetarios.md)
   (`DECIMAL`, valores sempre positivos e colunas geradas pelo banco) e
   [registro idempotente](docs/decisoes/005-registro-idempotente.md) (o reenvio não duplica,
   nem quando duas requisições iguais chegam juntas).

**Destaques**

- **Compras idempotentes:** o reenvio do mesmo código de referência é ignorado
  (200, sem erro), o que também protege contra os reenvios de webhook.
- **Dinheiro sem surpresas:** `DECIMAL`, valores sempre positivos (`CHECK`) e valores
  derivados calculados pelo próprio banco.
- **Fila configurável:** RabbitMQ no Docker; `database` + cron na hospedagem
  compartilhada, sem mudar código.
- **Indicadores em SQL**, com cache invalidado a cada compra registrada.
- **WooCommerce:** webhook com assinatura HMAC e uma loja de demonstração pronta
  (produtos, clientes e cupons).
- **Assistente de IA** que nunca escreve SQL: só chama consultas de leitura prontas.
- **Documentação da API (OpenAPI/Swagger) gerada do código**, 16 decisões de
  arquitetura registradas e integração contínua no GitHub Actions.

Para demonstrar o projeto, veja o [roteiro de apresentação](docs/apresentacao.md).

## O que o desafio pediu e onde está

| Pedido do enunciado | Onde está |
|---------------------|-----------|
| Processar compras (código, desconto, valor, data, produtos, cliente, observações) | [`POST /api/compras`](#registrar-uma-compra--post-apicompras): validação em português, CPF válido, soma dos produtos conferida |
| Segundo envio com o mesmo código é ignorado | Registro idempotente: `200` com `"duplicada": true` ([decisão 005](docs/decisoes/005-registro-idempotente.md)) |
| Consultar compras filtrando por código, cliente, data e valor | [`GET /api/compras`](#consultar-compras--get-apicompras), com busca, ordenação e paginação |
| Dados agregados (quantidades, totais e médias; por cliente e por produto) | [`GET /api/indicadores`](#indicadores--get-apiindicadores), com as listas completas em [`/indicadores/clientes` e `/indicadores/produtos`](#totais-por-cliente-e-por-produto--get-apiindicadoresclientes-e-produtos) |
| Frontend com dashboard e listagem com os mesmos filtros | Abas **Painel** e **Compras** ([Painel (frontend)](#painel-frontend)) |
| Integração com um e-commerce | [WooCommerce](#integração-com-o-woocommerce): o pedido pago vira compra por webhook |
| Laravel ou Symfony, banco à escolha, React | Laravel 13, MySQL 8.4 e React 19 |
| README com instruções de execução e testes | Este arquivo: [Como rodar](#como-rodar) e [Testes e integração contínua](#testes-e-integração-contínua) |
| Diferenciais: testes, Docker, documentação, código limpo, GitHub, broker | Testes automatizados no CI, `docker compose up`, Swagger e decisões em `docs/`, RabbitMQ. Item a item, com o código: [docs/diferenciais.md](docs/diferenciais.md) |

Os nomes do domínio estão em português, por convenção do projeto: `compras`,
`produtos` e `clientes` são as `purchases`, `products` e `customers` do enunciado.

## Arquitetura

```mermaid
flowchart LR
    loja["Loja WooCommerce"] -->|"webhook assinado (HMAC)"| webhook["Webhook"]
    externo["Sistemas externos"] -->|"POST /api/compras (token)"| registrar["RegistrarCompra<br/>(idempotente, em transação)"]
    webhook -->|"job na fila"| conversor["ConversorPedido"]
    conversor --> registrar
    registrar --> mysql[("MySQL")]
    registrar -->|"evento CompraRegistrada"| fila[["Fila: RabbitMQ<br/>ou tabela jobs"]]
    fila --> email["E-mail de confirmação"]
    mysql --> consultas["Consultas e indicadores<br/>(agregações em SQL)"]
    consultas --> api["API REST + Swagger"]
    api --> painel["Painel React"]
    api --> assistente["Assistente de IA (Gemini)"]
    assistente -->|"3 ferramentas de leitura"| consultas
```

- **Escrita:** `FormRequest` (valida e normaliza) -> objeto `Dados` imutável (valores
  em centavos) -> ação `RegistrarCompra` (regra de negócio, em transação) -> evento ->
  *listener* na fila -> e-mail. A integração com o WooCommerce só converte o pedido
  para o formato da API e reaproveita as mesmas regras.
- **Leitura:** os mesmos filtros alimentam a listagem, os indicadores e o assistente,
  então os números sempre batem entre as telas. As somas e médias são feitas em SQL,
  nunca em `float` no PHP.
- **Frontend:** React Query para os dados, filtros na URL e um único módulo de
  formatação em pt-BR.
- As decisões, com contexto e consequências, estão em
  [docs/decisoes](docs/decisoes/README.md).

## Tecnologias

| Camada         | Tecnologia                                                      |
|----------------|-----------------------------------------------------------------|
| Backend        | Laravel 13 (PHP 8.4), Sanctum (token), Scramble (OpenAPI)       |
| Frontend       | React 19, Vite, TypeScript, React Query, Recharts               |
| Banco de dados | MySQL 8.4                                                       |
| Fila           | RabbitMQ 4 (desenvolvimento) ou tabela `jobs` (hospedagem)      |
| E-commerce     | WooCommerce (loja de demonstração opcional)                     |
| IA             | Gemini (plano gratuito), isolado atrás de uma interface         |
| Qualidade      | PHPUnit, Vitest, Pint, Larastan, oxlint, GitHub Actions         |
| E-mail (dev)   | Mailpit                                                         |
| Ambiente       | Docker + Docker Compose                                         |

## Como rodar

### Pré-requisitos

- [Docker](https://docs.docker.com/get-docker/) com Docker Compose v2
- Git

Não é preciso ter PHP, Composer, Node ou MySQL instalados na máquina.

### Passo a passo

```sh
# 1. Clonar o repositório
git clone https://github.com/tonico-rj/arctron.git
cd arctron

# 2. Subir o ambiente (na primeira vez demora alguns minutos:
#    baixa imagens, instala dependências e roda as migrations)
docker compose up -d --build

# 3. Acompanhar até tudo ficar pronto (Ctrl+C para sair)
docker compose ps
```

Quando todos os serviços estiverem `Up` (e `api`, `mysql` e `rabbitmq` como
`healthy`), acesse:

| Serviço                    | Endereço                         | Acesso            |
|----------------------------|----------------------------------|-------------------|
| Frontend (dashboard)       | http://localhost:5173            | —                 |
| API                        | http://localhost:8000/api/saude  | —                 |
| Documentação da API        | http://localhost:8000/docs/api   | —                 |
| Painel do RabbitMQ         | http://localhost:15672           | arctron / secret  |
| Caixa de e-mails (Mailpit) | http://localhost:8025            | —                 |
| MySQL (cliente externo)    | localhost:3307                   | arctron / secret  |

> Portas ocupadas? Copie `.env.example` para `.env` na raiz e altere as portas.

> **Quer um roteiro mais detalhado?** O guia [docs/instalacao-passo-a-passo.md](docs/instalacao-passo-a-passo.md)
> acompanha cada etapa com o resultado esperado: dados de demonstração, testes
> automáticos, compra de ponta a ponta (API, fila e e-mail), loja WooCommerce e
> assistente de IA. Serve também para testar a instalação numa pasta nova, ao lado de
> outra cópia já rodando.

### Dados de demonstração

Para popular o banco com clientes, produtos e 50 compras de exemplo:

```sh
docker compose exec api php artisan migrate:fresh --seed
```

> ⚠️ `migrate:fresh` apaga todas as tabelas antes de recriá-las.

## Painel (frontend)

Em http://localhost:5173:

- **Painel:** totais em destaque (valor pago, compras, descontos, clientes e
  produtos vendidos), evolução mensal do valor pago, rankings de clientes e
  produtos (cada um com o botão **Tabela** e a **lista completa** paginada) e um mapa do Brasil com o valor pago
  por estado, ao lado da tabela de totais por UF.
- **Compras:** listagem com ordenação por coluna, paginação e detalhe da compra
  (clique no código).
- **Filtros** (período, estado, busca e "Mais filtros": código, nome, e-mail,
  CPF e faixa de valor) valem para o Painel e para as Compras (na aba Clientes só
  Estado e Busca) e ficam na URL: recarregar ou compartilhar o link mantém o
  mesmo recorte.
- **Clientes:** clientes por faixa de dias sem comprar, com busca e estado.
- **Assistente:** perguntas em português sobre as vendas, respondidas por IA
  (Gemini) com os dados do sistema. Veja [Assistente de IA](#assistente-de-ia).
- Descontos aparecem negativos e em vermelho; no banco eles são sempre positivos.

| Compras | Clientes sem comprar |
|---------|----------------------|
| ![Listagem de compras](docs/imagens/compras.png) | ![Clientes sem comprar](docs/imagens/clientes.png) |

Decisões de visualização em [docs/decisoes/011](docs/decisoes/011-painel-frontend.md).

**Componentes.** A casca (`App`) renderiza o topo, a barra de filtros e a página da aba;
cada página compõe componentes menores:

```
App ─ StatusApi · BarraFiltros · rotas
      ├── Painel     ─ CartoesIndicadores · CartaoGrafico · CartaoRanking ×2 · VendasPorEstado
      │                · ListaCompletaTotais
      ├── Compras    ─ TabelaCompras · Paginacao · DetalheCompra
      ├── Clientes   ─ ClientesInativos · Paginacao
      └── Assistente ─ SugestoesPerguntas · MensagemConversa · FormularioPergunta
```

A árvore de arquivos completa, os hooks e os pontos que ainda podem virar componentes
estão em [frontend/estrutura.md](frontend/estrutura.md).

## Assistente de IA

A aba **Assistente** responde perguntas como "Quanto vendemos este mês?" ou
"Quais clientes estão há mais de 90 dias sem comprar?". A IA não acessa o
banco: ela só chama três consultas prontas (indicadores, busca de compras e
clientes sem comprar), com os mesmos filtros e cálculos do painel, e cada
resposta mostra quais consultas usou.

![Assistente de vendas](docs/imagens/assistente.png)

Para ativar (gratuito):

1. Crie uma chave em https://aistudio.google.com (**Get API key**).
2. Informe-a em `backend/.env` (nunca no código nem no Git):
   ```
   GEMINI_API_KEY=sua-chave
   ```
3. Atualize a aba Assistente. Não é preciso reiniciar os containers.

Sem a chave, a aba avisa que o assistente não está configurado e o restante do
sistema funciona normalmente. No plano gratuito o Google pode usar as perguntas
para melhorar seus produtos; os resultados enviados não incluem CPF nem e-mail.
Detalhes em [docs/decisoes/014](docs/decisoes/014-assistente-ia.md).

## Integração com o WooCommerce

Os pedidos pagos de uma loja WooCommerce viram compras automaticamente, por
webhook. O projeto inclui uma loja de demonstração já configurada. Ela **não sobe com o
`docker compose up` comum**: é preciso ligá-la com o perfil `woocommerce`, e ela é
necessária para demonstrar a integração (veja o [checklist](#antes-de-rodar-checklist)):

```sh
docker compose --profile woocommerce up -d
```

Na primeira vez leva alguns minutos (instala WordPress e WooCommerce em português,
produtos com imagens e webhooks). Acompanhe com `docker compose logs -f woocommerce-cli` até aparecer
"Loja pronta".

| Endereço | Uso |
|----------|-----|
| http://localhost:8081 | Loja: adicione produtos ao carrinho e finalize (informe um CPF válido; cupons abaixo) |
| http://localhost:8081/minha-conta | Cadastro e login de clientes (também dá para criar a conta ao finalizar a compra) |
| http://localhost:8081/wp-admin | Painel da loja (`admin` / `admin`); webhooks em WooCommerce > Configurações > Avançado > Webhooks |

Contas de clientes de demonstração, todas com a senha `arctron123`. Elas já têm
CPF e endereço, então o checkout vem preenchido:

| E-mail | Cliente | Cidade |
|--------|---------|--------|
| `ana.ribeiro@exemplo.com` | Ana Ribeiro | Niterói/RJ |
| `bruno.carvalho@exemplo.com` | Bruno Carvalho | Campinas/SP |
| `carla.mendes@exemplo.com` | Carla Mendes | Belo Horizonte/MG |
| `diego.farias@exemplo.com` | Diego Farias | Salvador/BA |
| `elisa.prado@exemplo.com` | Elisa Prado | Curitiba/PR |
| `fabio.nunes@exemplo.com` | Fábio Nunes | Recife/PE |

Cupons de demonstração:

| Cupom | Regra |
|-------|-------|
| `ARCTRON10` | 10% de desconto no carrinho |
| `BEMVINDO20` | R$ 20 de desconto em compras a partir de R$ 100, uma vez por cliente |
| `CALCADOS15` | 15% de desconto só nos produtos da categoria Calçados |
| `FRETEGRATIS` | Frete grátis (na API o desconto fica zero, porque o frete não entra no valor da compra) |
| `BLACKFRIDAY` | 30%, vencido em 30/11/2026: a loja recusa |

Para criar um pedido de teste sem passar pelo navegador (o cupom é opcional;
sem ele, metade dos pedidos usa o `ARCTRON10`):

```sh
docker compose --profile woocommerce run --rm woocommerce-cli criar-pedido
docker compose --profile woocommerce run --rm woocommerce-cli criar-pedido BEMVINDO20
```

Em alguns segundos a compra aparece no painel com o código `WC-<número do
pedido>` e origem WooCommerce, e o cliente recebe o e-mail de confirmação
(Mailpit). O frete não entra no valor da compra. Detalhes e regras de conversão
em [docs/decisoes/012](docs/decisoes/012-integracao-woocommerce.md).

## API

### Documentação interativa (Swagger / OpenAPI)

Com o ambiente rodando, acesse **http://localhost:8000/docs/api**: todos os
endpoints, campos, exemplos e respostas, com o botão **Try it** para testar
direto do navegador. Para o envio de compras, informe o token no campo
**Token** (gere um com o comando abaixo).

A especificação OpenAPI em JSON fica em http://localhost:8000/docs/api.json
e pode ser importada no Postman ou Insomnia. A documentação é gerada a
partir do código (rotas, validações e respostas) pelo
[Scramble](https://scramble.dedoc.co), então nunca fica desatualizada.

### Registrar uma compra — `POST /api/compras`

Exige token. Gere um para o sistema que vai enviar as compras:

```sh
docker compose exec api php artisan api:gerar-token meu-sistema
```

Envie a compra (exemplo completo em [docs/exemplos/compra.json](docs/exemplos/compra.json)):

```sh
curl -X POST http://localhost:8000/api/compras \
  -H "Authorization: Bearer SEU_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  --data-binary @docs/exemplos/compra.json
```

> **Windows (PowerShell):** use `curl.exe` (o `curl` do PowerShell é outro comando)
> e escreva tudo em uma linha, sem as barras `\`.

| Resposta | Quando |
|----------|--------|
| `201`    | Compra registrada. Um e-mail de confirmação é enviado ao cliente pela fila (veja em http://localhost:8025) |
| `200`    | Código de referência já registrado: envio ignorado, devolve a compra original com `"duplicada": true` |
| `400`    | Corpo não é um JSON válido |
| `401`    | Token ausente ou inválido |
| `422`    | Dados inválidos (mensagens em português por campo) |

Regras principais: CPF válido (com ou sem pontuação); soma dos produtos
(quantidade × valor unitário) igual a `valor_total`; desconto entre 0 e o total;
`cidade` e `uf` opcionais. Datas com fuso (ISO 8601) são convertidas para o
horário de Brasília.

### Consultar compras — `GET /api/compras`

Não exige token. Todos os filtros são opcionais e podem ser combinados:

| Parâmetro           | Exemplo        | Descrição |
|---------------------|----------------|-----------|
| `busca`             | `maria`        | Procura em código, nome, e-mail e CPF do cliente |
| `codigo_referencia` | `PED-10`       | Contém o texto |
| `cliente_nome`      | `silva`        | Contém o texto (sem diferenciar maiúsculas) |
| `cliente_email`     | `@empresa.com` | Contém o texto |
| `cliente_cpf`       | `529.982`      | Com ou sem pontuação; aceita parte do CPF |
| `uf`                | `RJ`           | Estado do cliente |
| `origem`            | `api`          | `api` ou `woocommerce` |
| `data_inicio`       | `2026-12-01`   | A partir deste dia (formato `AAAA-MM-DD`) |
| `data_fim`          | `2026-12-31`   | Até este dia, inclusive |
| `valor_minimo`      | `100`          | `valor_total` maior ou igual |
| `valor_maximo`      | `500.50`       | `valor_total` menor ou igual |
| `ordenar_por`       | `valor_total`  | `data_compra` (padrão), `valor_total`, `valor_final` ou `codigo_referencia` |
| `direcao`           | `asc`          | `desc` (padrão) ou `asc` |
| `por_pagina`        | `30`           | 1 a 100 (padrão 15) |
| `page`              | `2`            | Página |

Exemplos:

```
http://localhost:8000/api/compras?cliente_nome=silva&data_inicio=2026-12-01
http://localhost:8000/api/compras?valor_minimo=1000&ordenar_por=valor_total&direcao=desc
```

A resposta traz `data` (compras), `links` (próxima/anterior, mantendo os
filtros) e `meta` (total, página atual, última página).

### Consultar uma compra — `GET /api/compras/{id}`

Retorna a compra com cliente e produtos, ou `404` se não existir.

### Indicadores — `GET /api/indicadores`

Dados agregados das compras. Aceita **todos os filtros** da listagem (período,
cliente, UF, valor...), mais `limite` (1 a 50, padrão 10) para os rankings.

```
http://localhost:8000/api/indicadores
http://localhost:8000/api/indicadores?data_inicio=2026-12-01&data_fim=2026-12-31&limite=5
```

| Bloco         | Conteúdo |
|---------------|----------|
| `compras`     | quantidade; soma e média do valor total, do desconto e do valor final; percentual de desconto; média por cliente |
| `produtos`    | produtos distintos, unidades vendidas, valor total e preço médio unitário |
| `por_cliente` | ranking de clientes pelo valor pago (com o total de descontos) |
| `por_produto` | ranking de produtos pelo valor vendido |
| `por_uf`      | vendas por estado (`uf: null` = cliente sem localização) |
| `por_mes`     | evolução mensal |

Resultados ficam em cache por até 10 minutos e são atualizados a cada compra
registrada pela API. Fórmulas em [docs/decisoes/009](docs/decisoes/009-indicadores.md).

### Totais por cliente e por produto — `GET /api/indicadores/clientes` e `/produtos`

A lista **completa** e paginada dos rankings de `por_cliente` e `por_produto` (que trazem só
os maiores): todos os clientes ou produtos das compras filtradas, com os mesmos números.
Aceita **todos os filtros** da listagem, mais `por_pagina` (1 a 100, padrão 15) e `page`.

```
http://localhost:8000/api/indicadores/clientes
http://localhost:8000/api/indicadores/produtos?uf=RJ&por_pagina=50
```

No painel, o botão **Ver lista completa** de cada ranking abre essa lista numa janela.

### Clientes sem comprar — `GET /api/indicadores/clientes-inativos`

Quantos clientes estão em cada faixa de dias desde a última compra (até 30,
31 a 60, 61 a 90 e mais de 90 dias, contados até hoje) e a lista paginada dos
clientes, de quem está há mais tempo sem comprar. O **período não se aplica**
(a última compra é sempre a mais recente); aceita `busca` (nome, e-mail ou
CPF do cliente), `uf`, `origem`, `faixa`
(`ate_30`, `de_31_a_60`, `de_61_a_90`, `mais_de_90`), `por_pagina` e `page`.

```
http://localhost:8000/api/indicadores/clientes-inativos
http://localhost:8000/api/indicadores/clientes-inativos?faixa=mais_de_90&uf=BA
```

No frontend, esse estudo fica na aba **Clientes**. Regras em
[docs/decisoes/013](docs/decisoes/013-clientes-sem-comprar.md).

### Assistente — `POST /api/assistente/perguntas`

```json
{
  "pergunta": "E no mês passado?",
  "historico": [
    { "papel": "usuario", "texto": "Quanto vendemos este mês?" },
    { "papel": "assistente", "texto": "De 01/12/2026 a 15/12/2026 o valor pago foi R$ 10.928,78." }
  ]
}
```

Resposta: `{ "data": { "resposta": "...", "ferramentas_usadas": [{ "nome", "argumentos" }] } }`.
`503` quando o assistente não está configurado ou o provedor está indisponível;
limite de 10 perguntas por minuto. `GET /api/assistente` informa se há chave
configurada e o modelo em uso.

### Verificando o ambiente

```sh
# Status de banco e fila (também exibido na tela do frontend)
curl http://localhost:8000/api/saude

# Envia um e-mail pela fila: confira em http://localhost:8025
docker compose exec api php artisan ambiente:testar-fila

# Testes automatizados (usam o banco separado arctron_teste)
docker compose exec api php artisan test
```

> **Ambiente criado antes do banco de testes existir?** Crie-o uma vez com:
> `docker compose exec mysql sh /docker-entrypoint-initdb.d/criar-banco-testes.sh`

### Comandos úteis

```sh
docker compose logs -f api fila     # logs da API e do worker
docker compose restart fila         # reinicia o worker (após alterar Jobs)
docker compose exec api php artisan test      # testes do backend
docker compose exec frontend npm test         # testes do frontend
docker compose exec frontend npm run lint     # análise estática do frontend
docker compose down                 # para o ambiente
docker compose down -v              # para e APAGA os dados (banco e fila)
```

> **Autocompletar no editor:** as bibliotecas (`backend/vendor` e
> `frontend/node_modules`) ficam em volumes do Docker, por desempenho
> ([decisão 010](docs/decisoes/010-vendor-em-volume.md)). Para o VS Code
> enxergá-las, copie-as para o host:
> `docker compose cp api:/var/www/html/vendor backend/` e
> `docker compose cp frontend:/app/node_modules frontend/`

> **Linux:** para criar arquivos com `artisan make:*` sem ficarem com dono root,
> use `docker compose exec -u www-data api php artisan ...`.

## Testes e integração contínua

O backend tem testes de feature (API, regras do banco, integração, assistente com o
Gemini simulado) e unitários, que rodam num MySQL separado (`arctron_teste`); o
frontend usa Vitest com Testing Library. Na revisão final são 186 testes no
backend e 62 no frontend, mais 4 de ponta a ponta com o Playwright: três registram
uma compra pela API e a conferem no painel, no navegador, e um faz a jornada completa
(venda na loja, Clientes, Compras e assistente de IA), salvando as telas. O que cada um verifica
está em [docs/testes.md](docs/testes.md).

A cada push (o resultado aparece no pull request), o GitHub Actions roda
([workflow](.github/workflows/integracao-continua.yml)):

| Backend | Frontend | Ponta a ponta |
|---|---|---|
| Pint (estilo) | build com TypeScript | sobe o ambiente com o Docker Compose |
| Larastan (análise estática, nível 6) | oxlint | testes com o Playwright |
| testes no MySQL 8.4 | testes com Vitest | |

Para rodar o mesmo localmente:

```sh
docker compose exec api vendor/bin/pint --test
docker compose exec api vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec api php artisan test
docker compose exec frontend sh -c "npm run build && npm run lint && npm test"
docker compose --profile e2e run --rm e2e
```

### Testes de ponta a ponta e jornada completa

Os testes de ponta a ponta rodam com o ambiente no ar. A jornada completa (venda na
loja, Clientes, Compras e assistente) só roda com a **loja WooCommerce no ar**; sem ela,
é pulada com um aviso. O passo do assistente precisa da chave do Gemini em `backend/.env`.

```sh
docker compose up -d
docker compose --profile woocommerce up -d     # na 1ª vez, espere "Loja pronta" em docker compose logs -f woocommerce-cli
docker compose --profile e2e run --rm e2e      # esperado: 4 passed (3 passed, 1 skipped sem a loja)
```

O fim da execução mostra como abrir o resultado:

- **Relatório HTML:** `start e2e\relatorio\index.html` no Windows (`open` no macOS,
  `xdg-open` no Linux), com cada passo e as telas anexadas.
- **Telas da jornada:** a pasta `e2e/capturas`, de `01-loja-checkout.png` a `05-assistente.png`.

A primeira execução baixa a imagem do Playwright (cerca de 2,6 GB). Os testes apagam no
fim as compras que registraram. Detalhes em
[docs/testes.md](docs/testes.md#ponta-a-ponta-4-testes).

## Limitações conhecidas e próximos passos

- As consultas e o painel são abertos (só o envio de compras e o webhook exigem
  credencial, [decisão 006](docs/decisoes/006-autenticacao-por-token.md)). Num produto
  real, o painel teria login e as consultas seriam restritas.
- O webhook usa um único segredo, ou seja, uma loja por instalação.
- O cache dos indicadores fica no banco; com mais volume, Redis.
- O assistente usa o plano gratuito do Gemini, sujeito a limites e a períodos de
  alta demanda; a conversa é guardada só no navegador.

## Problemas comuns

| Sintoma | Solução |
|---------|---------|
| Tela do frontend mostra "API Indisponível" (404), mas http://localhost:8000/api/saude funciona | O Vite pode perder o proxy ao trocar de branch com o ambiente rodando: `docker compose restart frontend` |
| Alterações em Jobs, Listeners ou e-mails não surtem efeito | O worker mantém o código em memória: `docker compose restart fila` |
| Erro de classe não encontrada após `git pull` | As dependências são reinstaladas ao reiniciar a API: `docker compose restart api fila` |
| Pedido da loja não virou compra | Só pedidos pagos (processando/concluído) com CPF válido são importados; veja `docker compose logs fila` e `backend/storage/logs/laravel.log` |
| Cadastro ou login na loja não funciona, ou a página volta sem criar a conta | Se outra loja já esteve aberta em `localhost:8081` no mesmo navegador, o cookie antigo atrapalha: use uma janela anônima |
| Porta já em uso ao subir o ambiente | Copie `.env.example` para `.env` na raiz e altere as portas |

## Estrutura

```
backend/        API Laravel
  app/Acoes/        regras de negócio (RegistrarCompra)
  app/Assistente/   IA: provedor Gemini e ferramentas de leitura
  app/Consultas/    filtros, listagem, indicadores e clientes sem comprar (SQL)
  app/Dados/        objetos imutáveis de transferência (valores em centavos)
  app/Integracoes/  WooCommerce (conversor de pedidos)
  app/Http/         controllers, requests e resources
frontend/       Dashboard React (src/api, src/filtros, src/paginas, src/componentes)
e2e/            testes de ponta a ponta (Playwright)
docker/         Dockerfile e configurações (PHP, nginx, MySQL, loja WooCommerce)
docs/           enunciado, decisões de arquitetura, roteiro de apresentação e imagens
.github/        workflow de integração contínua
```

## Modelo de dados

```
clientes 1───N compras 1───N itens_compra N───1 produtos
```

| Tabela         | Destaques                                                          |
|----------------|--------------------------------------------------------------------|
| `clientes`     | CPF único; cidade e UF opcionais                                   |
| `produtos`     | nome único                                                         |
| `compras`      | código de referência único (impede duplicidade); `valor_final` calculado pelo banco |
| `itens_compra` | preço praticado na compra; `valor_total` calculado pelo banco      |

Todos os valores são positivos, garantidos por `CHECK` constraints no banco.
O diagrama entidade-relacionamento e as regras do banco estão em
[docs/modelo-de-dados.md](docs/modelo-de-dados.md).
Detalhes e justificativas em [docs/decisoes](docs/decisoes/README.md).

## Decisões de arquitetura

Cada decisão registra o contexto, o que foi escolhido e o que se perde com a
escolha. O [índice completo](docs/decisoes/README.md) tem as 16; as que mais
explicam o desenho:

| Tema | Decisão |
|------|---------|
| Dinheiro | [002](docs/decisoes/002-valores-monetarios.md): `DECIMAL`, valores positivos e colunas geradas pelo banco |
| Duplicidade | [005](docs/decisoes/005-registro-idempotente.md): registro idempotente |
| Fila | [001](docs/decisoes/001-fila-configuravel.md): RabbitMQ no Docker, `database` na hospedagem |
| Integração | [012](docs/decisoes/012-integracao-woocommerce.md): webhook assinado e conversão do pedido |
| IA | [014](docs/decisoes/014-assistente-ia.md): ferramentas de leitura, sem SQL livre |
