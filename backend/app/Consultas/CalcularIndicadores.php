<?php

namespace App\Consultas;

use App\Models\Compra;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Indicadores agregados das compras (item 3 do enunciado), sempre calculados
 * pelo banco (SUM/AVG em DECIMAL): nunca somamos valores em float no PHP.
 *
 * Todos os indicadores respeitam os mesmos filtros da listagem.
 */
class CalcularIndicadores
{
    /** Chave cujo valor muda a cada compra nova, invalidando o cache */
    public const CHAVE_VERSAO_CACHE = 'indicadores:versao';

    private const MINUTOS_CACHE = 10;

    public function __construct(private FiltrarCompras $filtrarCompras) {}

    /**
     * @return array<string, mixed>
     */
    public function executar(FiltrosCompras $filtros, int $limite = 10): array
    {
        // A versão entra na chave: quando uma compra é registrada a versão muda
        // e todos os caches antigos deixam de ser usados (ver InvalidarCacheIndicadores)
        $versao = Cache::get(self::CHAVE_VERSAO_CACHE, 'inicial');
        $chave = 'indicadores:'.$versao.':'.md5(serialize([$filtros, $limite]));

        return Cache::remember($chave, now()->addMinutes(self::MINUTOS_CACHE), fn () => $this->calcular($filtros, $limite));
    }

    public static function invalidarCache(): void
    {
        Cache::forever(self::CHAVE_VERSAO_CACHE, (string) Str::uuid());
    }

    /**
     * @return array<string, mixed>
     */
    private function calcular(FiltrosCompras $filtros, int $limite): array
    {
        $compras = Compra::query();
        $this->filtrarCompras->aplicar($compras, $filtros);

        return [
            'compras' => $this->resumoCompras($compras),
            'produtos' => $this->resumoProdutos($compras),
            'por_cliente' => $this->porCliente($compras, $limite),
            'por_produto' => $this->porProduto($compras, $limite),
            'por_uf' => $this->porUf($compras),
            'por_mes' => $this->porMes($compras),
        ];
    }

    /**
     * @param  Builder<Compra>  $compras
     * @return array<string, mixed>
     */
    private function resumoCompras(Builder $compras): array
    {
        $linha = (clone $compras)->toBase()->selectRaw('
            COUNT(*) AS quantidade,
            COUNT(DISTINCT compras.cliente_id) AS quantidade_clientes,
            SUM(compras.valor_desconto > 0) AS quantidade_com_desconto,
            SUM(compras.valor_total) AS soma_valor_total,
            ROUND(AVG(compras.valor_total), 2) AS media_valor_total,
            SUM(compras.valor_desconto) AS soma_valor_desconto,
            ROUND(AVG(compras.valor_desconto), 2) AS media_valor_desconto,
            ROUND(SUM(compras.valor_desconto) * 100 / NULLIF(SUM(compras.valor_total), 0), 2) AS percentual_desconto,
            SUM(compras.valor_final) AS soma_valor_final,
            ROUND(AVG(compras.valor_final), 2) AS media_valor_final,
            ROUND(SUM(compras.valor_final) / NULLIF(COUNT(DISTINCT compras.cliente_id), 0), 2) AS media_valor_final_por_cliente
        ')->first();

        return [
            'quantidade' => (int) $linha->quantidade,
            'quantidade_clientes' => (int) $linha->quantidade_clientes,
            'quantidade_com_desconto' => (int) $linha->quantidade_com_desconto,
            'soma_valor_total' => $this->dinheiro($linha->soma_valor_total),
            'media_valor_total' => $this->dinheiro($linha->media_valor_total),
            'soma_valor_desconto' => $this->dinheiro($linha->soma_valor_desconto),
            'media_valor_desconto' => $this->dinheiro($linha->media_valor_desconto),
            // Desconto sobre o valor bruto, em % (ex.: "4.02")
            'percentual_desconto' => $linha->percentual_desconto ?? '0.00',
            'soma_valor_final' => $this->dinheiro($linha->soma_valor_final),
            'media_valor_final' => $this->dinheiro($linha->media_valor_final),
            'media_valor_final_por_cliente' => $this->dinheiro($linha->media_valor_final_por_cliente),
        ];
    }

    /**
     * Valores de produtos vêm dos itens (preço praticado × quantidade), sem
     * o desconto, que é concedido na compra como um todo.
     *
     * @param  Builder<Compra>  $compras
     * @return array<string, mixed>
     */
    private function resumoProdutos(Builder $compras): array
    {
        $linha = $this->itensDasCompras($compras)->selectRaw('
            COUNT(DISTINCT itens_compra.produto_id) AS quantidade_produtos_distintos,
            SUM(itens_compra.quantidade) AS quantidade_vendida,
            SUM(itens_compra.valor_total) AS soma_valor_total,
            ROUND(SUM(itens_compra.valor_total) / NULLIF(SUM(itens_compra.quantidade), 0), 2) AS valor_medio_unitario
        ')->first();

        return [
            'quantidade_produtos_distintos' => (int) $linha->quantidade_produtos_distintos,
            'quantidade_vendida' => (int) $linha->quantidade_vendida,
            'soma_valor_total' => $this->dinheiro($linha->soma_valor_total),
            'valor_medio_unitario' => $this->dinheiro($linha->valor_medio_unitario),
        ];
    }

    /**
     * Clientes que mais compraram (pelo valor pago).
     *
     * @param  Builder<Compra>  $compras
     * @return list<array<string, mixed>>
     */
    private function porCliente(Builder $compras, int $limite): array
    {
        return (clone $compras)->toBase()
            ->join('clientes', 'clientes.id', '=', 'compras.cliente_id')
            ->groupBy('clientes.id', 'clientes.nome', 'clientes.cidade', 'clientes.uf')
            ->selectRaw('
                clientes.id, clientes.nome, clientes.cidade, clientes.uf,
                COUNT(*) AS quantidade_compras,
                SUM(compras.valor_total) AS soma_valor_total,
                SUM(compras.valor_desconto) AS soma_valor_desconto,
                SUM(compras.valor_final) AS soma_valor_final,
                ROUND(AVG(compras.valor_final), 2) AS media_valor_final
            ')
            ->orderByDesc('soma_valor_final')
            ->orderBy('clientes.id')
            ->limit($limite)
            ->get()
            ->map(fn (object $linha) => [
                'cliente' => [
                    'id' => (int) $linha->id,
                    'nome' => $linha->nome,
                    'cidade' => $linha->cidade,
                    'uf' => $linha->uf,
                ],
                'quantidade_compras' => (int) $linha->quantidade_compras,
                'soma_valor_total' => $this->dinheiro($linha->soma_valor_total),
                'soma_valor_desconto' => $this->dinheiro($linha->soma_valor_desconto),
                'soma_valor_final' => $this->dinheiro($linha->soma_valor_final),
                'media_valor_final' => $this->dinheiro($linha->media_valor_final),
            ])
            ->all();
    }

    /**
     * Produtos mais vendidos (pelo valor).
     *
     * @param  Builder<Compra>  $compras
     * @return list<array<string, mixed>>
     */
    private function porProduto(Builder $compras, int $limite): array
    {
        return $this->itensDasCompras($compras)
            ->join('produtos', 'produtos.id', '=', 'itens_compra.produto_id')
            ->groupBy('produtos.id', 'produtos.nome')
            ->selectRaw('
                produtos.id, produtos.nome,
                COUNT(*) AS quantidade_compras,
                SUM(itens_compra.quantidade) AS quantidade_vendida,
                SUM(itens_compra.valor_total) AS soma_valor_total,
                ROUND(AVG(itens_compra.valor_total), 2) AS media_valor_por_compra,
                ROUND(SUM(itens_compra.valor_total) / SUM(itens_compra.quantidade), 2) AS valor_medio_unitario
            ')
            ->orderByDesc('soma_valor_total')
            ->orderBy('produtos.id')
            ->limit($limite)
            ->get()
            ->map(fn (object $linha) => [
                'produto' => ['id' => (int) $linha->id, 'nome' => $linha->nome],
                // Um produto aparece uma vez por compra (índice único), então
                // o número de linhas é o número de compras que o incluíram
                'quantidade_compras' => (int) $linha->quantidade_compras,
                'quantidade_vendida' => (int) $linha->quantidade_vendida,
                'soma_valor_total' => $this->dinheiro($linha->soma_valor_total),
                'media_valor_por_compra' => $this->dinheiro($linha->media_valor_por_compra),
                'valor_medio_unitario' => $this->dinheiro($linha->valor_medio_unitario),
            ])
            ->all();
    }

    /**
     * Vendas por estado do cliente. uf nula = cliente sem localização.
     *
     * @param  Builder<Compra>  $compras
     * @return list<array<string, mixed>>
     */
    private function porUf(Builder $compras): array
    {
        return (clone $compras)->toBase()
            ->join('clientes', 'clientes.id', '=', 'compras.cliente_id')
            ->groupBy('clientes.uf')
            ->selectRaw('clientes.uf, COUNT(*) AS quantidade_compras, SUM(compras.valor_final) AS soma_valor_final')
            ->orderByDesc('soma_valor_final')
            ->get()
            ->map(fn (object $linha) => [
                'uf' => $linha->uf,
                'quantidade_compras' => (int) $linha->quantidade_compras,
                'soma_valor_final' => $this->dinheiro($linha->soma_valor_final),
            ])
            ->all();
    }

    /**
     * Evolução mensal, do mês mais antigo para o mais recente.
     *
     * @param  Builder<Compra>  $compras
     * @return list<array<string, mixed>>
     */
    private function porMes(Builder $compras): array
    {
        return (clone $compras)->toBase()
            ->selectRaw("
                DATE_FORMAT(compras.data_compra, '%Y-%m') AS mes,
                COUNT(*) AS quantidade_compras,
                SUM(compras.valor_total) AS soma_valor_total,
                SUM(compras.valor_desconto) AS soma_valor_desconto,
                SUM(compras.valor_final) AS soma_valor_final
            ")
            ->groupBy('mes')
            ->orderBy('mes')
            ->get()
            ->map(fn (object $linha) => [
                'mes' => $linha->mes,
                'quantidade_compras' => (int) $linha->quantidade_compras,
                'soma_valor_total' => $this->dinheiro($linha->soma_valor_total),
                'soma_valor_desconto' => $this->dinheiro($linha->soma_valor_desconto),
                'soma_valor_final' => $this->dinheiro($linha->soma_valor_final),
            ])
            ->all();
    }

    /**
     * Itens que pertencem às compras filtradas.
     *
     * @param  Builder<Compra>  $compras
     */
    private function itensDasCompras(Builder $compras): QueryBuilder
    {
        return DB::table('itens_compra')
            ->whereIn('itens_compra.compra_id', (clone $compras)->select('compras.id'));
    }

    /**
     * O MySQL já devolve DECIMAL com 2 casas (somas de DECIMAL(12,2) e médias
     * com ROUND(..., 2)). Sem compras no filtro, SUM/AVG retornam NULL.
     */
    private function dinheiro(?string $valor): string
    {
        return $valor ?? '0.00';
    }
}
