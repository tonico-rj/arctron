<?php

namespace App\Consultas;

use App\Enums\OrigemCompra;
use DateTimeInterface;

/**
 * Filtros da listagem de compras, já validados. Nulo = filtro não aplicado.
 */
final readonly class FiltrosCompras
{
    public const CAMPOS_ORDENACAO = ['data_compra', 'valor_total', 'valor_final', 'codigo_referencia'];

    public function __construct(
        /** Texto livre: procura em código, nome, e-mail e CPF do cliente */
        public ?string $busca = null,
        public ?string $codigoReferencia = null,
        public ?string $clienteNome = null,
        public ?string $clienteEmail = null,
        /** Somente dígitos; aceita CPF parcial */
        public ?string $clienteCpf = null,
        public ?string $uf = null,
        public ?OrigemCompra $origem = null,
        /** Início do dia inicial (inclusivo) */
        public ?DateTimeInterface $dataInicio = null,
        /** Início do dia final; o dia inteiro é incluído */
        public ?DateTimeInterface $dataFim = null,
        /** Faixa aplicada sobre valor_total ("Valor" do enunciado) */
        public ?string $valorMinimo = null,
        public ?string $valorMaximo = null,
        public string $ordenarPor = 'data_compra',
        public string $direcao = 'desc',
        public int $porPagina = 15,
    ) {}
}
