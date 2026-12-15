# 001 — Fila configurável por ambiente

## Contexto

O desafio valoriza o uso de brokers de mensagens (RabbitMQ, Kafka). O projeto
também será publicado em uma hospedagem compartilhada, que não permite rodar
RabbitMQ nem manter um worker em execução contínua.

## Decisão

- Os Jobs usam apenas a API de filas do Laravel, sem depender do broker.
- O driver é escolhido pela variável `QUEUE_CONNECTION`:
  - **Docker (desenvolvimento/avaliação):** `rabbitmq`, com um container
    dedicado ao worker (`queue:work`).
  - **Hospedagem compartilhada:** `database` (fila em tabela do MySQL),
    processada por um cron a cada minuto.

## Consequências

- Trocar de broker é uma mudança de configuração, não de código.
- Na hospedagem compartilhada as mensagens podem levar até ~1 minuto para
  serem processadas, o que é aceitável para e-mails.
- O RabbitMQ depende de um pacote da comunidade
  (`vladimir-yuldashev/laravel-queue-rabbitmq`), não de suporte nativo.
