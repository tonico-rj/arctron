# 006 — Autenticação por token no envio de compras

## Contexto

Sem autenticação, qualquer pessoa com acesso à URL poderia injetar compras
falsas e distorcer os relatórios.

## Decisão

- `POST /api/compras` exige token (Laravel Sanctum), enviado no cabeçalho
  `Authorization: Bearer <token>`.
- Cada sistema integrado recebe um usuário técnico e um token próprio:
  `php artisan api:gerar-token woocommerce`. Assim o acesso de um sistema pode
  ser revogado sem afetar os demais.
- Limite de 120 envios por minuto por token (`throttle:ingestao`).
- As consultas (`GET`), usadas pelo dashboard, ficam abertas nesta fase.

## Consequências

- O token só é exibido uma vez, ao ser gerado (o banco guarda apenas o hash).
- Abrir as consultas simplifica a avaliação do desafio. Em produção real, o
  dashboard também exigiria login.
