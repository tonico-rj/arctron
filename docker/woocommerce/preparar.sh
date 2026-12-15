#!/bin/sh
# Prepara a loja WooCommerce de demonstração (executado uma vez pelo
# serviço woocommerce-cli). Pode rodar de novo: cada passo verifica se já foi feito.
set -eu

echo "==> Criando o banco da loja (se necessário)"
until php /scripts/criar-banco.php; do
  echo "    aguardando o MySQL..."
  sleep 3
done

echo "==> Aguardando os arquivos do WordPress"
until [ -f /var/www/html/wp-config.php ]; do sleep 2; done

if ! wp core is-installed 2>/dev/null; then
  echo "==> Instalando o WordPress"
  wp core install --url="$LOJA_URL" --title="Loja Arctron" \
    --admin_user=admin --admin_password=admin --admin_email=admin@loja.arctron.local --skip-email
  wp rewrite structure '/%postname%/' --hard
fi

if ! wp plugin is-active woocommerce 2>/dev/null; then
  echo "==> Instalando o WooCommerce"
  wp plugin install woocommerce --activate
fi

echo "==> Traduzindo a loja para português"
wp language core is-installed pt_BR || wp language core install pt_BR
wp site switch-language pt_BR
wp language plugin install woocommerce pt_BR

echo "==> Configurando a loja (Brasil, Real, pagamento na entrega)"
wp option update woocommerce_default_country 'BR:RJ'
wp option update woocommerce_currency 'BRL'
wp option update woocommerce_price_thousand_sep '.'
wp option update woocommerce_price_decimal_sep ','
wp option update woocommerce_coming_soon 'no'
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
wp option update woocommerce_cod_settings \
  '{"enabled":"yes","title":"Pagamento na entrega","description":"Pague ao receber.","instructions":"","enable_for_methods":[],"enable_for_virtual":"yes"}' \
  --format=json

total=$(wp wc shipping_zone_method list 0 --user=admin --format=count)
if [ "$total" = "0" ]; then
  echo "==> Criando o frete fixo"
  wp wc shipping_zone_method create 0 --method_id=flat_rate --enabled=true \
    --settings='{"title":"Frete fixo","cost":"20"}' --user=admin >/dev/null
fi

total=$(wp wc product list --user=admin --format=count)
if [ "$total" = "0" ]; then
  echo "==> Criando produtos"
  while IFS='|' read -r nome preco; do
    wp wc product create --name="$nome" --regular_price="$preco" --status=publish --user=admin --porcelain >/dev/null
  done <<'PRODUTOS'
Camiseta Básica Azul|59.90
Moletom Canguru Cinza|189.90
Boné Aba Curva Preto|79.90
Tênis Esportivo Branco|349.90
Mochila Executiva Preta|229.90
Garrafa Térmica Inox|99.90
PRODUTOS
fi

total=$(wp wc shop_coupon list --user=admin --format=count)
if [ "$total" = "0" ]; then
  echo "==> Criando o cupom ARCTRON10 (10% de desconto)"
  wp wc shop_coupon create --code=arctron10 --discount_type=percent --amount=10 --user=admin --porcelain >/dev/null
fi

total=$(wp wc webhook list --user=admin --format=count)
if [ "$total" = "0" ]; then
  echo "==> Criando os webhooks de pedido"
  for evento in order.created order.updated; do
    wp wc webhook create --name="API Arctron ($evento)" --topic="$evento" --status=active \
      --delivery_url="$WEBHOOK_URL" --secret="$WOOCOMMERCE_SEGREDO_WEBHOOK" --user=admin --porcelain >/dev/null
  done
fi

echo "==> Loja pronta em $LOJA_URL (admin / admin)"
