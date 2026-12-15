#!/bin/sh
# Executado pelo MySQL apenas na criação do volume (primeira subida).
# Cria o banco usado pelos testes automatizados, separado do banco de
# desenvolvimento: os testes recriam as tabelas e nunca apagam seus dados.
#
# Ambiente que já existia antes deste script? Rode manualmente:
#   docker compose exec mysql sh /docker-entrypoint-initdb.d/criar-banco-testes.sh

mysql -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_teste\`;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_teste\`.* TO '${MYSQL_USER}'@'%';
SQL
