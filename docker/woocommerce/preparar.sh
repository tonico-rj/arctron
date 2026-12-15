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

# A tradução é instalada antes de ativar o WooCommerce: as páginas da loja
# (Loja, Carrinho, Finalizar compra...) são criadas na ativação, no idioma do site.
echo "==> Traduzindo o WordPress para português"
wp language core is-installed pt_BR || wp language core install pt_BR
wp site switch-language pt_BR
# Tema com tradução para português (o tema padrão mais novo ainda não tem)
wp theme activate twentytwentyfive --quiet
wp language theme install twentytwentyfive pt_BR

if ! wp plugin is-installed woocommerce; then
  echo "==> Instalando o WooCommerce"
  wp plugin install woocommerce
fi
wp language plugin install woocommerce pt_BR
wp plugin is-active woocommerce || wp plugin activate woocommerce

echo "==> Páginas e textos em português"
wp eval-file /scripts/paginas.php

# Conteúdo de exemplo do WordPress ("Olá, mundo!", "Página exemplo")
for endereco in hello-world sample-page ola-mundo pagina-exemplo; do
  id=$(wp post list --post_type=post,page --name="$endereco" --field=ID)
  if [ -n "$id" ]; then
    wp post delete "$id" --force --quiet
  fi
done

# A vitrine de produtos é a página inicial
wp option update show_on_front page --quiet
wp option update page_on_front "$(wp option get woocommerce_shop_page_id)" --quiet
wp option update blogdescription 'Roupas, calçados e acessórios' --quiet
wp rewrite flush --hard --quiet

echo "==> Configurando a loja (Brasil, Real, pagamento na entrega)"
wp option update woocommerce_default_country 'BR:RJ'
wp option update woocommerce_currency 'BRL'
wp option update woocommerce_price_thousand_sep '.'
wp option update woocommerce_price_decimal_sep ','
wp option update woocommerce_coming_soon 'no'
# Cadastro de clientes: em "Minha conta" e ao finalizar a compra. O próprio
# cliente escolhe a senha; o usuário é gerado a partir do e-mail.
wp option update woocommerce_enable_myaccount_registration 'yes'
wp option update woocommerce_enable_signup_and_login_from_checkout 'yes'
wp option update woocommerce_enable_guest_checkout 'yes'
wp option update woocommerce_registration_generate_password 'no'
wp option update woocommerce_registration_generate_username 'yes'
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

# Frete grátis liberado só por cupom (FRETEGRATIS)
total=$(wp wc shipping_zone_method list 0 --user=admin --format=json | grep -c '"method_id":"free_shipping"' || true)
if [ "$total" = "0" ]; then
  echo "==> Criando o frete grátis por cupom"
  wp wc shipping_zone_method create 0 --method_id=free_shipping --enabled=true \
    --settings='{"title":"Frete grátis","requires":"coupon"}' --user=admin >/dev/null
fi

echo "==> Produtos (descrição, categoria e imagem)"
wp eval-file /scripts/produtos.php

echo "==> Clientes de demonstração (senha arctron123)"
wp eval-file /scripts/clientes.php

echo "==> Cupons de demonstração"
wp eval-file /scripts/cupons.php

total=$(wp wc webhook list --user=admin --format=count)
if [ "$total" = "0" ]; then
  echo "==> Criando os webhooks de pedido"
  for evento in order.created order.updated; do
    wp wc webhook create --name="API Arctron ($evento)" --topic="$evento" --status=active \
      --delivery_url="$WEBHOOK_URL" --secret="$WOOCOMMERCE_SEGREDO_WEBHOOK" --user=admin --porcelain >/dev/null
  done
fi

echo "==> Loja pronta em $LOJA_URL (admin / admin)"
