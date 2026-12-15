<?php

namespace App\Http\Requests;

use App\Consultas\FiltrosCompras;
use App\Enums\OrigemCompra;
use App\Enums\Uf;
use App\Suporte\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Filtros de compras compartilhados pela listagem e pelos indicadores,
 * garantindo que os dois mostrem o mesmo recorte de dados.
 */
abstract class FiltrosComprasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->query('uf'))) {
            $this->merge(['uf' => Str::upper(trim($this->query('uf')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Os comentários abaixo (descrição e @example) aparecem na documentação da API
        return [
            /**
             * Texto procurado ao mesmo tempo no código, nome, e-mail e CPF do cliente.
             *
             * @example maria
             */
            'busca' => ['nullable', 'string', 'max:150'],
            /** Contém o texto. */
            'codigo_referencia' => ['nullable', 'string', 'max:100'],
            /** Contém o texto. */
            'cliente_nome' => ['nullable', 'string', 'max:150'],
            /** Contém o texto. */
            'cliente_email' => ['nullable', 'string', 'max:150'],
            /** Com ou sem pontuação; aceita parte do CPF. */
            'cliente_cpf' => ['nullable', 'string', 'max:14'],
            /** Estado do cliente. */
            'uf' => ['nullable', Rule::enum(Uf::class)],
            /** Sistema de origem da compra. */
            'origem' => ['nullable', Rule::enum(OrigemCompra::class)],
            /**
             * A partir deste dia (inclusive).
             *
             * @example 2026-12-01
             */
            'data_inicio' => ['nullable', 'date_format:Y-m-d'],
            /**
             * Até este dia (inclusive).
             *
             * @example 2026-12-31
             */
            'data_fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
            /** Valor total (bruto) maior ou igual. */
            'valor_minimo' => ['nullable', 'numeric', 'min:0'],
            /** Valor total (bruto) menor ou igual. */
            'valor_maximo' => ['nullable', 'numeric', 'min:0', 'gte:valor_minimo'],
        ];
    }

    public function paraFiltros(): FiltrosCompras
    {
        $dados = $this->validated();
        $cpf = isset($dados['cliente_cpf']) ? Cpf::somenteDigitos($dados['cliente_cpf']) : '';

        return new FiltrosCompras(
            busca: $this->textoOuNulo($dados['busca'] ?? null),
            codigoReferencia: $this->textoOuNulo($dados['codigo_referencia'] ?? null),
            clienteNome: $this->textoOuNulo($dados['cliente_nome'] ?? null),
            clienteEmail: $this->textoOuNulo($dados['cliente_email'] ?? null),
            clienteCpf: $cpf !== '' ? $cpf : null,
            uf: $dados['uf'] ?? null,
            origem: isset($dados['origem']) ? OrigemCompra::from($dados['origem']) : null,
            dataInicio: isset($dados['data_inicio']) ? Carbon::parse($dados['data_inicio'])->startOfDay() : null,
            dataFim: isset($dados['data_fim']) ? Carbon::parse($dados['data_fim'])->startOfDay() : null,
            valorMinimo: isset($dados['valor_minimo']) ? (string) $dados['valor_minimo'] : null,
            valorMaximo: isset($dados['valor_maximo']) ? (string) $dados['valor_maximo'] : null,
            ordenarPor: $dados['ordenar_por'] ?? 'data_compra',
            direcao: $dados['direcao'] ?? 'desc',
            porPagina: (int) ($dados['por_pagina'] ?? 15),
        );
    }

    private function textoOuNulo(?string $texto): ?string
    {
        $texto = trim((string) $texto);

        return $texto === '' ? null : $texto;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'codigo_referencia' => 'código de referência',
            'cliente_nome' => 'nome do cliente',
            'cliente_email' => 'e-mail do cliente',
            'cliente_cpf' => 'CPF do cliente',
            'data_inicio' => 'data inicial',
            'data_fim' => 'data final',
            'valor_minimo' => 'valor mínimo',
            'valor_maximo' => 'valor máximo',
        ];
    }
}
