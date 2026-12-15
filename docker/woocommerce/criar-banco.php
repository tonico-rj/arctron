<?php

// Cria o banco da loja no MySQL do projeto. Em PHP (e não com o cliente
// mysql da imagem) porque o cliente MariaDB não autentica no MySQL 8.4.
$conexao = @new mysqli('mysql', 'root', getenv('DB_ROOT_PASSWORD') ?: 'root');

if ($conexao->connect_errno) {
    exit(1);
}

$banco = getenv('WORDPRESS_DB_NAME') ?: 'woocommerce';
$usuario = $conexao->real_escape_string(getenv('WORDPRESS_DB_USER') ?: 'arctron');

$conexao->query("CREATE DATABASE IF NOT EXISTS `$banco` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conexao->query("GRANT ALL PRIVILEGES ON `$banco`.* TO '$usuario'@'%'");
