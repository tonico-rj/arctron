<?php

namespace App\Assistente;

use RuntimeException;

/**
 * O assistente não pode responder agora (sem chave, limite do provedor, falha
 * de rede). A mensagem é exibida ao usuário, então fica em português.
 */
class AssistenteIndisponivel extends RuntimeException {}
