#!/bin/sh
# Prepara a aplicação Laravel ao subir o container.
set -e

# --- Permissões -------------------------------------------------------------
# O código vem de uma pasta do host montada no container. Quem é o "dono"
# dessa pasta muda conforme o sistema:
#  - Windows/Mac (Docker Desktop): aparece como root (UID 0). O dono real dos
#    arquivos no host não é afetado, então os comandos podem rodar como root.
#  - Linux: aparece com o UID do usuário da máquina (ex.: 1000). Para não
#    criar arquivos com dono "root" no host, o www-data passa a ter esse UID
#    e os comandos rodam como www-data.
UID_DONO=$(stat -c %u .)
GID_DONO=$(stat -c %g .)
EXECUTAR_COMO=""

if [ "$UID_DONO" != "0" ]; then
    groupmod -o -g "$GID_DONO" www-data
    usermod -o -u "$UID_DONO" -g "$GID_DONO" www-data
    EXECUTAR_COMO="gosu www-data"
else
    # Docker Desktop: comandos via "docker compose exec" rodam como root e
    # criam arquivos (logs, cache de views) que o www-data não conseguiria
    # alterar depois. Como no Windows/Mac o dono dentro do container não
    # afeta o host, o PHP-FPM também roda como root (somente desenvolvimento).
    sed -i 's/^user = .*/user = root/; s/^group = .*/group = root/' /usr/local/etc/php-fpm.d/www.conf
    FPM_COMO_ROOT="-R"
fi

# Pastas em que o Laravel grava (logs, cache, sessões) precisam ser
# graváveis pelos processos do PHP-FPM, que rodam como www-data.
liberar_escrita() {
    mkdir -p storage/logs bootstrap/cache
    chmod -R a+rwX storage bootstrap/cache
}

# --- Preparação (somente no container "api") --------------------------------
# O worker da fila espera a api ficar saudável (healthcheck no docker-compose),
# evitando que dois containers rodem composer/migrations ao mesmo tempo.
if [ "${PREPARAR_APLICACAO:-0}" = "1" ]; then
    rm -f /tmp/pronto

    # Instala as dependências quando:
    #  - é a primeira execução (volume vendor/ vazio), ou
    #  - o composer.lock mudou desde a última instalação (ex.: git pull que
    #    trouxe um pacote novo). O hash da última instalação fica no volume.
    HASH_LOCK=$(md5sum composer.lock | cut -d' ' -f1)
    ARQUIVO_HASH=vendor/.hash-composer-lock

    if [ ! -f vendor/autoload.php ] || [ "$(cat "$ARQUIVO_HASH" 2>/dev/null)" != "$HASH_LOCK" ]; then
        # Volume recém-criado pertence ao root; no Linux o composer roda como www-data
        if [ "$UID_DONO" != "0" ]; then
            chown -R www-data:www-data vendor
        fi
        echo "[preparacao] Instalando dependências do Composer..."
        $EXECUTAR_COMO composer install --no-interaction --prefer-dist
        echo "$HASH_LOCK" > "$ARQUIVO_HASH"
    fi

    if [ ! -f .env ]; then
        echo "[preparacao] Criando .env a partir do .env.example..."
        $EXECUTAR_COMO cp .env.example .env
    fi

    if ! grep -q '^APP_KEY=base64:' .env; then
        echo "[preparacao] Gerando APP_KEY..."
        $EXECUTAR_COMO php artisan key:generate --force
    fi

    liberar_escrita
    echo "[preparacao] Executando migrations..."
    $EXECUTAR_COMO php artisan migrate --force
    # De novo: arquivos de log criados acima também precisam ser graváveis
    liberar_escrita

    # Marcador lido pelo healthcheck: indica que a aplicação está pronta
    touch /tmp/pronto
    echo "[preparacao] Aplicação pronta."
fi

# O PHP-FPM precisa iniciar como root; ele próprio troca para o usuário
# configurado no pool (-R autoriza o pool a rodar como root no Docker Desktop).
if [ "$1" = "php-fpm" ]; then
    exec "$@" ${FPM_COMO_ROOT:-}
fi

exec $EXECUTAR_COMO "$@"
