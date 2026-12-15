<?php

namespace App\Assistente;

use App\Consultas\CalcularIndicadores;
use App\Consultas\ConsultarClientesInativos;
use App\Consultas\ConsultarCompras;
use App\Consultas\FiltrosCompras;
use App\Enums\FaixaInatividade;
use App\Enums\OrigemCompra;
use App\Enums\Uf;
use App\Models\Compra;
use App\Models\ItemCompra;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Funções que o modelo de linguagem pode chamar para responder sobre as vendas.
 *
 * O modelo nunca escreve SQL: ele só escolhe uma destas consultas e os filtros,
 * que são validados aqui e executados pelas mesmas classes do painel. Os
 * resultados não incluem CPF nem e-mail dos clientes, porque vão para um
 * provedor externo (ver docs/decisoes/014).
 */
class FerramentasVendas
{
    private const LIMITE_MAXIMO = 20;

    public function __construct(
        private CalcularIndicadores $calcularIndicadores,
        private ConsultarCompras $consultarCompras,
        private ConsultarClientesInativos $consultarClientesInativos,
    ) {}

    /**
     * Definições no formato neutro (JSON Schema); cada provedor as converte.
     *
     * @return list<array{nome: string, descricao: string, parametros: array<string, mixed>}>
     */
    public function definicoes(): array
    {
        $periodo = [
            'data_inicio' => ['type' => 'string', 'description' => 'Primeiro dia do período, no formato AAAA-MM-DD (inclusive).'],
            'data_fim' => ['type' => 'string', 'description' => 'Último dia do período, no formato AAAA-MM-DD (inclusive).'],
        ];
        $uf = ['type' => 'string', 'enum' => array_column(Uf::cases(), 'value'), 'description' => 'Sigla do estado do cliente.'];
        $origem = ['type' => 'string', 'enum' => array_column(OrigemCompra::cases(), 'value'), 'description' => 'Sistema de origem da compra: api ou woocommerce (loja virtual).'];
        $limite = ['type' => 'integer', 'description' => 'Quantidade máxima de linhas na lista (1 a '.self::LIMITE_MAXIMO.').'];

        return [
            [
                'nome' => 'consultar_indicadores',
                'descricao' => 'Totais e médias de compras, descontos e produtos; rankings de clientes (ordenado por valor pago) e de produtos (ordenado por valor vendido, não por quantidade); vendas por estado e por mês. Use para perguntas sobre faturamento, ticket médio, descontos, melhores clientes ou produtos e evolução no tempo. Os rankings trazem só as primeiras linhas (limite): para comparar quantidades use limite 20.',
                'parametros' => [
                    'type' => 'object',
                    'properties' => $periodo + ['uf' => $uf, 'origem' => $origem, 'limite' => $limite],
                ],
            ],
            [
                'nome' => 'buscar_compras',
                'descricao' => 'Lista compras individuais com cliente, produtos e valores. Use para perguntas sobre compras específicas, maiores ou mais recentes compras, ou compras de um cliente.',
                'parametros' => [
                    'type' => 'object',
                    'properties' => $periodo + [
                        'busca' => ['type' => 'string', 'description' => 'Texto procurado no código da compra e no nome, e-mail ou CPF do cliente.'],
                        'uf' => $uf,
                        'origem' => $origem,
                        'valor_minimo' => ['type' => 'number', 'description' => 'Valor bruto mínimo da compra, em reais.'],
                        'valor_maximo' => ['type' => 'number', 'description' => 'Valor bruto máximo da compra, em reais.'],
                        'ordenar_por' => ['type' => 'string', 'enum' => FiltrosCompras::CAMPOS_ORDENACAO, 'description' => 'Campo de ordenação (padrão: data_compra). valor_final é o valor pago.'],
                        'direcao' => ['type' => 'string', 'enum' => ['asc', 'desc'], 'description' => 'Direção da ordenação (padrão: desc).'],
                        'limite' => $limite,
                    ],
                ],
            ],
            [
                'nome' => 'clientes_sem_comprar',
                'descricao' => 'Clientes agrupados pelos dias desde a última compra (faixas: ate_30, de_31_a_60, de_61_a_90, mais_de_90), contados até hoje, com a lista de quem está há mais tempo sem comprar. Use para perguntas sobre clientes inativos, retenção ou reativação.',
                'parametros' => [
                    'type' => 'object',
                    'properties' => [
                        'faixa' => ['type' => 'string', 'enum' => array_column(FaixaInatividade::cases(), 'value'), 'description' => 'Lista só os clientes desta faixa.'],
                        'busca' => ['type' => 'string', 'description' => 'Nome, e-mail ou CPF do cliente.'],
                        'uf' => $uf,
                        'origem' => $origem,
                        'limite' => $limite,
                    ],
                ],
            ],
        ];
    }

    /**
     * Executa uma ferramenta. Argumentos inválidos voltam como {erro} para o
     * modelo corrigir a chamada, em vez de interromper a conversa.
     *
     * @param  array<string, mixed>  $argumentos
     * @return array<string, mixed>
     */
    public function executar(string $nome, array $argumentos): array
    {
        return match ($nome) {
            'consultar_indicadores' => $this->validarE($argumentos, $this->regrasCompras(), fn (array $a) => [
                'indicadores' => $this->calcularIndicadores->executar($this->filtros($a), $this->limite($a)),
            ]),
            'buscar_compras' => $this->validarE($argumentos, $this->regrasCompras() + [
                'busca' => ['nullable', 'string', 'max:150'],
                'valor_minimo' => ['nullable', 'numeric', 'min:0'],
                'valor_maximo' => ['nullable', 'numeric', 'min:0', 'gte:valor_minimo'],
                'ordenar_por' => ['nullable', Rule::in(FiltrosCompras::CAMPOS_ORDENACAO)],
                'direcao' => ['nullable', Rule::in(['asc', 'desc'])],
            ], fn (array $a) => $this->buscarCompras($a)),
            'clientes_sem_comprar' => $this->validarE($argumentos, [
                'faixa' => ['nullable', Rule::enum(FaixaInatividade::class)],
                'busca' => ['nullable', 'string', 'max:150'],
                'uf' => ['nullable', Rule::enum(Uf::class)],
                'origem' => ['nullable', Rule::enum(OrigemCompra::class)],
                'limite' => ['nullable', 'integer', 'min:1', 'max:'.self::LIMITE_MAXIMO],
            ], fn (array $a) => $this->clientesSemComprar($a)),
            default => ['erro' => "Ferramenta desconhecida: {$nome}."],
        };
    }

    /**
     * @param  array<string, mixed>  $argumentos
     * @param  array<string, mixed>  $regras
     * @param  callable(array<string, mixed>): array<string, mixed>  $executar
     * @return array<string, mixed>
     */
    private function validarE(array $argumentos, array $regras, callable $executar): array
    {
        if (isset($argumentos['uf']) && is_string($argumentos['uf'])) {
            $argumentos['uf'] = strtoupper(trim($argumentos['uf']));
        }

        $validador = Validator::make($argumentos, $regras);
        if ($validador->fails()) {
            return ['erro' => 'Argumentos inválidos: '.implode(' ', $validador->errors()->all())];
        }

        return $executar($validador->validated());
    }

    /**
     * @return array<string, mixed>
     */
    private function regrasCompras(): array
    {
        return [
            'data_inicio' => ['nullable', 'date_format:Y-m-d'],
            'data_fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
            'uf' => ['nullable', Rule::enum(Uf::class)],
            'origem' => ['nullable', Rule::enum(OrigemCompra::class)],
            'limite' => ['nullable', 'integer', 'min:1', 'max:'.self::LIMITE_MAXIMO],
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     */
    private function filtros(array $a): FiltrosCompras
    {
        $busca = trim((string) ($a['busca'] ?? ''));

        return new FiltrosCompras(
            busca: $busca !== '' ? $busca : null,
            uf: $a['uf'] ?? null,
            origem: isset($a['origem']) ? OrigemCompra::from($a['origem']) : null,
            dataInicio: isset($a['data_inicio']) ? CarbonImmutable::parse($a['data_inicio'])->startOfDay() : null,
            dataFim: isset($a['data_fim']) ? CarbonImmutable::parse($a['data_fim'])->startOfDay() : null,
            valorMinimo: isset($a['valor_minimo']) ? (string) $a['valor_minimo'] : null,
            valorMaximo: isset($a['valor_maximo']) ? (string) $a['valor_maximo'] : null,
            ordenarPor: $a['ordenar_por'] ?? 'data_compra',
            direcao: $a['direcao'] ?? 'desc',
            porPagina: $this->limite($a),
        );
    }

    /**
     * @param  array<string, mixed>  $a
     */
    private function limite(array $a): int
    {
        return (int) ($a['limite'] ?? 10);
    }

    /**
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    private function buscarCompras(array $a): array
    {
        $pagina = $this->consultarCompras->executar($this->filtros($a));

        return [
            'total_encontrado' => $pagina->total(),
            'exibidas' => count($pagina->items()),
            'compras' => array_map(fn (Compra $compra) => [
                'codigo_referencia' => $compra->codigo_referencia,
                'data_compra' => $compra->data_compra->format('Y-m-d H:i'),
                'origem' => $compra->origem,
                'cliente' => [
                    'nome' => $compra->cliente->nome,
                    'cidade' => $compra->cliente->cidade,
                    'uf' => $compra->cliente->uf,
                ],
                'valor_total' => $compra->valor_total,
                'valor_desconto' => $compra->valor_desconto,
                'valor_final' => $compra->valor_final,
                'produtos' => $compra->itens->map(fn (ItemCompra $item) => [
                    'nome' => $item->produto->nome,
                    'quantidade' => $item->quantidade,
                    'valor_unitario' => $item->valor_unitario,
                ])->all(),
            ], $pagina->items()),
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    private function clientesSemComprar(array $a): array
    {
        $resultado = $this->consultarClientesInativos->executar(
            busca: isset($a['busca']) && trim($a['busca']) !== '' ? trim($a['busca']) : null,
            uf: $a['uf'] ?? null,
            origem: isset($a['origem']) ? OrigemCompra::from($a['origem']) : null,
            faixa: isset($a['faixa']) ? FaixaInatividade::from($a['faixa']) : null,
            porPagina: $this->limite($a),
        );
        $clientes = $resultado['clientes'];

        return [
            'referencia' => $resultado['referencia'],
            'faixas' => $resultado['faixas'],
            'total_clientes_listaveis' => $clientes->total(),
            'clientes' => array_map(fn (object $linha) => [
                'nome' => $linha->nome,
                'cidade' => $linha->cidade,
                'uf' => $linha->uf,
                'ultima_compra' => CarbonImmutable::parse($linha->ultima_compra)->toDateString(),
                'dias_sem_comprar' => (int) $linha->dias_sem_comprar,
                'faixa' => $linha->faixa,
                'quantidade_compras' => (int) $linha->quantidade_compras,
                'soma_valor_final' => $linha->soma_valor_final,
            ], $clientes->items()),
        ];
    }
}
