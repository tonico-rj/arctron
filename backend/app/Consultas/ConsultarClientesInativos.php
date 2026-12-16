<?php

namespace App\Consultas;

use App\Enums\FaixaInatividade;
use App\Enums\OrigemCompra;
use App\Models\Compra;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Clientes agrupados pelos dias desde a última compra, contados até hoje.
 *
 * O filtro de período do painel não se aplica: a última compra é sempre a mais
 * recente de todas, senão quem comprou fora do período pareceria inativo.
 * Ver docs/decisoes/013.
 */
class ConsultarClientesInativos
{
    public function __construct(private FiltrarCompras $filtrarCompras) {}

    /**
     * @return array{referencia: string, faixas: list<array<string, mixed>>, clientes: LengthAwarePaginator<int, object>}
     */
    public function executar(?string $busca, ?string $uf, ?OrigemCompra $origem, ?FaixaInatividade $faixa, int $porPagina): array
    {
        $hoje = CarbonImmutable::now()->toDateString();
        $clientes = $this->clientesComFaixa($busca, $uf, $origem, $hoje);

        return [
            'referencia' => $hoje,
            'faixas' => $this->resumoPorFaixa($clientes),
            'clientes' => DB::query()->fromSub($clientes, 'clientes_faixa')
                ->when($faixa, fn (Builder $q, FaixaInatividade $f) => $q->where('faixa', $f->value))
                ->orderByDesc('dias_sem_comprar')
                ->orderByDesc('soma_valor_final')
                ->orderBy('id')
                ->paginate($porPagina),
        ];
    }

    /**
     * Uma linha por cliente: última compra, dias sem comprar e faixa.
     */
    private function clientesComFaixa(?string $busca, ?string $uf, ?OrigemCompra $origem, string $hoje): Builder
    {
        $compras = Compra::query();
        $this->filtrarCompras->aplicar($compras, new FiltrosCompras(uf: $uf, origem: $origem));

        // DATEDIFF ignora a hora; GREATEST evita dias negativos para compras com data futura
        $porCliente = $compras->toBase()
            ->join('clientes', 'clientes.id', '=', 'compras.cliente_id')
            // A busca filtra clientes (não compras): a última compra continua sendo a mais recente
            ->when($busca, fn (Builder $q, string $texto) => $q->where(fn (Builder $cliente) => $cliente
                ->whereLike('clientes.nome', FiltrarCompras::contendo($texto))
                ->orWhereLike('clientes.email', FiltrarCompras::contendo($texto))
                ->when(
                    FiltrarCompras::digitosDeCpf($texto),
                    fn (Builder $c, string $digitos) => $c->orWhereLike('clientes.cpf', FiltrarCompras::contendo($digitos)),
                )
            ))
            ->groupBy('clientes.id', 'clientes.nome', 'clientes.email', 'clientes.cidade', 'clientes.uf')
            ->selectRaw('
                clientes.id, clientes.nome, clientes.email, clientes.cidade, clientes.uf,
                MAX(compras.data_compra) AS ultima_compra,
                GREATEST(DATEDIFF(?, MAX(compras.data_compra)), 0) AS dias_sem_comprar,
                COUNT(*) AS quantidade_compras,
                SUM(compras.valor_final) AS soma_valor_final
            ', [$hoje]);

        return DB::query()->fromSub($porCliente, 'por_cliente')
            ->select('por_cliente.*')
            ->selectRaw(FaixaInatividade::expressaoSql('dias_sem_comprar').' AS faixa');
    }

    /**
     * Todas as faixas, na ordem, mesmo as vazias (o gráfico sempre mostra as quatro).
     *
     * @return list<array<string, mixed>>
     */
    private function resumoPorFaixa(Builder $clientes): array
    {
        $totais = DB::query()->fromSub($clientes, 'clientes_faixa')
            ->groupBy('faixa')
            ->selectRaw('faixa, COUNT(*) AS quantidade_clientes, SUM(soma_valor_final) AS soma_valor_final')
            ->get()
            ->keyBy('faixa');

        return array_map(fn (FaixaInatividade $faixa) => [
            'faixa' => $faixa->value,
            'rotulo' => $faixa->rotulo(),
            'quantidade_clientes' => (int) ($totais[$faixa->value]->quantidade_clientes ?? 0),
            'soma_valor_final' => $totais[$faixa->value]->soma_valor_final ?? '0.00',
        ], FaixaInatividade::cases());
    }
}
