# 005 — Registro de compras idempotente

## Contexto

O enunciado determina que o segundo envio de uma compra com o mesmo código de
referência seja ignorado. Integrações por webhook (como o WooCommerce)
**reenviam** a notificação quando recebem uma resposta de erro.

## Decisão

- `POST /api/compras` é idempotente pelo `codigo_referencia`:
  - **201 Created**: compra nova.
  - **200 OK** com `"duplicada": true`: o código já existia; nada é alterado
    e a compra original é devolvida.
- A garantia final é o índice único no banco. Se duas requisições iguais
  chegarem ao mesmo tempo, a segunda viola o índice e é tratada como duplicada
  (ver `App\Acoes\RegistrarCompra`).
- O evento `CompraRegistrada` (que envia o e-mail) só é disparado para compras
  novas e só depois do commit da transação (`ShouldDispatchAfterCommit`).

## Alternativa considerada

**409 Conflict**: semanticamente comunica "já existe", mas é tratado como erro
pelos webhooks, que repetiriam o envio e poderiam até desativar a integração.

## Consequências

- Reenvios são seguros: nenhum dado é duplicado e o cliente não recebe dois e-mails.
- Um reenvio com dados **diferentes** também é ignorado (prevalece o primeiro).
  Correções de compras, se necessárias, exigiriam um endpoint próprio.
