# 012 — Integração com o WooCommerce

## Contexto

O desafio pede integração com um ERP ou e-commerce. O WooCommerce é o
e-commerce mais usado no Brasil, roda em Docker e notifica outros sistemas
por **webhooks**: a cada pedido criado ou alterado, envia o pedido em JSON
para uma URL configurada.

## Decisão

- **Webhook, não consulta periódica.** A loja avisa a API
  (`POST /api/integracoes/woocommerce/pedidos`) nos eventos `order.created` e
  `order.updated`. Não há atraso de sincronização nem consultas repetidas.
- **Autenticação pela assinatura HMAC** que o WooCommerce envia em
  `X-WC-Webhook-Signature`: `base64(HMAC-SHA256(corpo, segredo))`. A
  comparação é feita em tempo constante (`hash_equals`). O "ping" sem
  assinatura que a loja envia ao criar o webhook recebe 200, sem executar nada.
- **Processamento na fila.** O webhook responde 202 na hora e o job
  `ImportarPedidoWooCommerce` faz o trabalho. Falhas temporárias são tentadas
  de novo (3 vezes); pedidos com dados inválidos (sem CPF, por exemplo) falham
  direto e ficam em `failed_jobs` e no log, porque tentar de novo não resolve.
- **Mesmas regras da API.** O pedido é convertido para o formato de
  `POST /api/compras` (`ConversorPedido`) e validado com as mesmas regras
  (CPF, UF, soma dos produtos), depois registrado pela mesma ação
  `RegistrarCompra`. Não existe um segundo caminho de gravação.
- **Só pedidos pagos** (`processing` ou `completed`) viram compra. Pedidos
  pendentes são ignorados; quando forem pagos, o evento `order.updated` chega.
- **Idempotência pelo código `WC-<número do pedido>`.** A loja envia vários
  eventos para o mesmo pedido; só o primeiro pago é registrado.

**Conversão dos valores**

| Compra (API)      | Pedido (WooCommerce)                                   |
|-------------------|--------------------------------------------------------|
| `valor_unitario`  | `subtotal / quantity` do item (preço antes de cupons)  |
| `valor_total`     | soma dos itens convertidos                             |
| `valor_desconto`  | `discount_total` (cupons)                              |
| `data_compra`     | `date_created_gmt` (UTC, convertida para Brasília)     |
| cliente           | `billing` (nome, e-mail, cidade, UF)                   |
| CPF               | `billing.cpf` (plugin Brazilian Market) ou metadado    |

O **frete não entra** no valor da compra: o modelo de dados não tem frete e o
desafio trata do valor dos produtos e dos descontos. Por isso o total do
pedido na loja é o valor pago na API mais o frete.

## Loja de demonstração

O `docker-compose.yml` tem uma loja completa no perfil `woocommerce`
(opcional, para não pesar no ambiente padrão): WordPress + WooCommerce em
português, produtos, frete fixo, cupons de demonstração (`docker/woocommerce/cupons.php`:
percentual, valor fixo com mínimo, por categoria, frete grátis e vencido), pagamento na entrega,
campo CPF no checkout e os dois webhooks já apontando para a API. Tudo é
configurado por script (`docker/woocommerce/preparar.sh`), sem passos manuais.

Para a loja parecer real, ela usa o tema Twenty Twenty-Five com tradução pt_BR,
páginas e endereços em português (`/loja`, `/produto`, `/categoria`,
`/finalizar-compra`) e produtos com descrição, categoria e imagem
(`docker/woocommerce/produtos.php`). As imagens são ilustrações próprias em SVG
(`docker/woocommerce/imagens/fontes`), convertidas para PNG por
`imagens/gerar.mjs`. Assim o repositório não depende de fotos de terceiros nem
de licenças de banco de imagens. Os scripts são idempotentes: rodar o
`woocommerce-cli` de novo atualiza uma loja existente.

Seis contas de clientes de demonstração (`docker/woocommerce/clientes.php`, senha
`arctron123`) já têm CPF e endereço; o gerador de pedidos usa os mesmos clientes
e liga o pedido à conta. O cadastro de novos clientes fica liberado em "Minha conta" e na finalização da compra
(o cliente escolhe a senha). O medidor de força de senha do WooCommerce foi
desligado: ao perder o foco ele muda de altura e desloca o botão "Cadastre-se",
fazendo o primeiro clique falhar. A API não depende da conta na loja; o cliente
continua identificado pelo CPF.

O WooCommerce entrega webhooks pelo seu agendador de tarefas, que depende do
WP-Cron (disparado por visitas à loja). O serviço `woocommerce-agendador`
executa essas tarefas a cada 5 segundos, como um cron do sistema em produção.

## Consequências

- A loja precisa alcançar a API pela rede; em produção, a URL do webhook é a
  URL pública da API, com HTTPS.
- O segredo do webhook fica em `WOOCOMMERCE_SEGREDO_WEBHOOK` (`backend/.env`)
  e precisa ser o mesmo configurado na loja.
- Pedidos estornados ou cancelados depois de pagos não alteram a compra já
  registrada (fora do escopo do desafio).
