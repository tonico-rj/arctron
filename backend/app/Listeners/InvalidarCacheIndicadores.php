<?php

namespace App\Listeners;

use App\Consultas\CalcularIndicadores;
use App\Events\CompraRegistrada;

/**
 * Compra nova muda os indicadores: invalida o cache na hora.
 *
 * Síncrono de propósito (sem ShouldQueue): o dashboard deve refletir a compra
 * já na próxima consulta, sem depender do worker da fila.
 */
class InvalidarCacheIndicadores
{
    public function handle(CompraRegistrada $evento): void
    {
        CalcularIndicadores::invalidarCache();
    }
}
