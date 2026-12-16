# Roteiro de apresentação (cerca de 15 minutos)

Passo a passo para demonstrar o projeto à equipe, na ordem em que a conversa
costuma fluir: primeiro o que o usuário vê, depois o que acontece por baixo e,
por fim, as decisões. Todos os comandos rodam na pasta do projeto.

## Checklist antes de apresentar

**Na véspera** (a primeira subida baixa imagens e leva alguns minutos)

- [ ] Docker Desktop aberto e rodando; Git instalado; portas 5173, 8000, 3307, 8025, 15672 e 8081 livres.
- [ ] Ambiente completo **com a loja**. O `docker compose up` comum **não** sobe a loja:
      ```sh
      docker compose up -d --build
      docker compose --profile woocommerce up -d
      docker compose logs -f woocommerce-cli      # espere "Loja pronta" e saia com Ctrl+C
      ```
- [ ] Chave `GEMINI_API_KEY` no `backend/.env` e uma pergunta de teste na aba Assistente
      (confirma que o plano gratuito está respondendo).
- [ ] Ensaio automático da jornada (loja, Clientes, Compras e assistente), com as telas
      salvas em `e2e/capturas`:
      ```sh
      docker compose --profile e2e run --rm e2e     # esperado: 4 passed
      ```

**Uns 15 minutos antes**

- [ ] Tudo no ar:
      ```sh
      docker compose --profile woocommerce ps    # tudo "Up"; api, mysql e rabbitmq "healthy"
      ```
- [ ] Dados de demonstração limpos (apaga também as compras de teste):
      ```sh
      docker compose exec api php artisan migrate:fresh --seed
      ```
- [ ] Token para o Swagger (copie o valor exibido):
      ```sh
      docker compose exec api php artisan api:gerar-token apresentacao
      ```
- [ ] Abas abertas no navegador:

| Aba | Endereço |
|-----|----------|
| Painel | http://localhost:5173 |
| Documentação da API | http://localhost:8000/docs/api |
| Loja | http://localhost:8081/minha-conta |
| E-mails | http://localhost:8025 |
| RabbitMQ | http://localhost:15672 (`arctron` / `secret`) |

Como obter a chave do Gemini: [README](../README.md#assistente-de-ia). Detalhes de cada
passo da instalação: [instalação passo a passo](instalacao-passo-a-passo.md).

## 1. O que o usuário vê (4 min)

1. **Painel** (http://localhost:5173): valor pago em destaque, descontos em vermelho
   (no banco são sempre positivos; o sinal negativo é só de exibição), evolução
   mensal, rankings, mapa de vendas por estado. Clique em "Tabela" num gráfico:
   todo gráfico tem a visão em tabela.
2. **Filtros:** escolha um período e um estado. Mostre que o endereço da página
   mudou: os filtros ficam na URL, então o link compartilha o mesmo recorte.
3. **Compras:** ordene por uma coluna, busque por parte de um nome ou CPF e abra o
   detalhe de uma compra.
4. **Clientes:** faixas de dias sem comprar, cada uma com cor **e** texto (não
   depende só da cor), e a lista de quem está há mais tempo parado.

## 2. Uma compra entrando pela API (3 min)

1. Em http://localhost:8000/docs/api, abra **Registrar uma compra** > **Try it**, cole
   o token e troque o `codigo_referencia` do exemplo para `APRESENTACAO-1`.
   Resposta **201**.
2. Envie de novo, sem mudar nada: resposta **200** com `"duplicada": true`. É o
   requisito "o segundo envio é ignorado", e é também o que protege contra os
   reenvios de webhook ([decisão 005](decisoes/005-registro-idempotente.md)).
3. Mude o `valor_total` para um número que não bate com a soma dos produtos:
   **422** com a mensagem em português.
4. Abra o Mailpit: chegou o e-mail "Compra APRESENTACAO-1 confirmada".
5. Volte ao painel e atualize: a compra já aparece e os totais mudaram (o cache dos
   indicadores é invalidado a cada compra, [decisão 009](decisoes/009-indicadores.md)).

## 3. A fila de mensagens (2 min)

O e-mail não é enviado dentro da requisição: ele vai para a fila. Para provar:

```sh
docker compose stop fila          # desliga o worker
```

Registre uma compra nova (código `APRESENTACAO-2`): a API continua respondendo
**201** na hora. Espere uns 5 segundos e abra o RabbitMQ (Queues > `default`): há
**1 mensagem esperando**, e o Mailpit não recebeu nada. Então:

```sh
docker compose start fila         # liga o worker
```

Em segundos a fila zera e o e-mail chega. O código nunca fala com o RabbitMQ
diretamente: na hospedagem compartilhada o mesmo código roda com
`QUEUE_CONNECTION=database` e um cron ([decisão 001](decisoes/001-fila-configuravel.md)).

## 4. Integração com o WooCommerce (3 min)

1. Na loja (http://localhost:8081/minha-conta), entre com `ana.ribeiro@exemplo.com`
   e a senha `arctron123`. O checkout já vem preenchido com CPF e endereço.
2. Adicione um **Tênis** ao carrinho, aplique o cupom `CALCADOS15` (15% só nos
   calçados) e finalize.
3. Em alguns segundos a compra aparece no painel como `WC-<número>`, origem
   WooCommerce, com o desconto em vermelho. O webhook é validado pela assinatura
   HMAC e processado na fila ([decisão 012](decisoes/012-integracao-woocommerce.md)).
4. Se sobrar tempo, mostre os outros cupons: `FRETEGRATIS` (o frete não entra no
   valor da compra, então o desconto na API é zero) e `BLACKFRIDAY` (vencido: a loja
   recusa).

Para gerar pedidos sem passar pelo navegador:

```sh
docker compose --profile woocommerce run --rm woocommerce-cli criar-pedido
```

## 5. Assistente de IA (2 min)

Na aba **Assistente**, clique nas perguntas prontas e depois faça uma de
continuação, como "E no mês passado?". Pontos para comentar:

- A IA **não escreve SQL**: ela só escolhe entre três consultas de leitura, as
  mesmas do painel, e o Laravel valida os argumentos. Abaixo de cada resposta
  aparece quais consultas foram usadas.
- CPF e e-mail dos clientes não são enviados ao provedor.
- Os números vêm de agregações feitas no MySQL, não de contas feitas pelo modelo
  ([decisão 014](decisoes/014-assistente-ia.md)).
- O provedor é trocável por uma linha do `.env`.

## 6. Por baixo do capô (1 min)

```sh
docker compose exec api php artisan test      # testes do backend, no MySQL
docker compose exec frontend npm test         # testes do frontend
```

Mostre também a aba **Actions** do repositório (CI verde), o índice de
[decisões de arquitetura](decisoes/README.md) e o diagrama do README.

## Perguntas que podem surgir

| Pergunta | Resposta curta |
|----------|----------------|
| Por que Laravel e MySQL, se a Arctron usa Symfony e PostgreSQL? | O enunciado aceitava os dois frameworks e qualquer banco. Escolhi o MySQL porque o projeto também roda na hospedagem compartilhada, onde ele é gratuito ([001](decisoes/001-fila-configuravel.md), [004](decisoes/004-testes-em-mysql.md)). |
| Como evita compras duplicadas? | Índice único no código de referência e registro idempotente: o reenvio devolve a compra original (200), sem erro ([005](decisoes/005-registro-idempotente.md)). |
| Por que `DECIMAL` e colunas geradas? | Dinheiro nunca em `float`. O valor final e o total do item são calculados pelo próprio MySQL, então não há como ficarem inconsistentes, e `CHECK` impede valores negativos ([002](decisoes/002-valores-monetarios.md)). |
| Por que a cidade fica no cliente? | Basta para o escopo. O custo é que, se o cliente mudar de cidade, as compras antigas mudam junto; o ideal seria guardar o endereço na compra ([003](decisoes/003-localizacao-do-cliente.md)). |
| As consultas estão abertas. Isso é seguro? | É uma decisão consciente para a demonstração: só o envio de compras e o webhook exigem credencial. Num produto real, o painel teria login ([006](decisoes/006-autenticacao-por-token.md)). |
| Como o webhook é protegido? | Assinatura HMAC-SHA256 do WooCommerce conferida com um segredo compartilhado ([012](decisoes/012-integracao-woocommerce.md)). |
| Como a IA é impedida de abusar dos dados? | Só ferramentas de leitura validadas, sem dados pessoais no retorno, limite de perguntas por minuto e de rodadas por pergunta ([014](decisoes/014-assistente-ia.md)). |
| O que você faria com mais tempo? | Login no painel, cache em Redis, uma segunda loja com segredo próprio e o deploy automatizado a partir do CI. |
