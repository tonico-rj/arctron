#!/bin/sh
# Cria um pedido de teste na loja (ver criar-pedido.php).
# Uso: docker compose --profile woocommerce run --rm woocommerce-cli criar-pedido
set -eu
exec wp eval-file /scripts/criar-pedido.php
