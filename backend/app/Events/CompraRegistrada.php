<?php

namespace App\Events;

use App\Models\Compra;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Uma nova compra foi registrada (não é disparado para envios duplicados).
 *
 * ShouldDispatchAfterCommit: se a transação que gravou a compra falhar, o
 * evento é descartado. Sem isso o cliente poderia receber e-mail de uma
 * compra que não existe.
 */
class CompraRegistrada implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Compra $compra) {}
}
