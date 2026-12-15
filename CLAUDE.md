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
7. **Fila configurável:** o código nunca depende do RabbitMQ diretamente. Produção
   (Hostinger compartilhada) usa `QUEUE_CONNECTION=database` + cron.

## Comandos

Nunca rodar PHP/Composer/Node direto no host: tudo via container.

```sh
docker compose up -d --build                 # sobe o ambiente
docker compose exec api php artisan test     # testes do backend
docker compose exec api php artisan migrate  # migrations
docker compose exec api composer require x   # dependências PHP
docker compose exec frontend npm install x   # dependências JS
docker compose logs -f fila                  # acompanha o worker da fila
docker compose restart fila                  # obrigatório após alterar Jobs
```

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

- Testes usam SQLite em memória e fila `sync` (ver `backend/phpunit.xml`).
- `docker/php/entrypoint.sh` adapta permissões: no Windows/Mac roda como root;
  no Linux alinha o `www-data` ao UID do dono dos arquivos.
