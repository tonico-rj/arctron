<?php

namespace App\Http\Requests;

use App\Dados\DadosCliente;
use App\Dados\DadosCompra;
use App\Dados\DadosItemCompra;
use App\Enums\OrigemCompra;
use App\Enums\Uf;
use App\Rules\CpfValido;
use App\Suporte\Cpf;
use App\Suporte\Dinheiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrarCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A autenticação (token) é feita pelo middleware auth:sanctum na rota
        return true;
    }

    /**
     * Normaliza a entrada antes de validar, para aceitar formatos comuns.
     */
    protected function prepareForValidation(): void
    {
        $this->replace(self::normalizar($this->all()));
    }

    /**
     * CPF só com dígitos e UF maiúscula. Pública e estática para ser usada
     * também pelas integrações, que validam com as mesmas regras.
     *
     * @param  array<string, mixed>  $entrada
     * @return array<string, mixed>
     */
    public static function normalizar(array $entrada): array
    {
        $cliente = $entrada['cliente'] ?? null;

        if (is_array($cliente)) {
            if (isset($cliente['cpf']) && is_string($cliente['cpf'])) {
                $cliente['cpf'] = Cpf::somenteDigitos($cliente['cpf']);
            }
            if (isset($cliente['uf']) && is_string($cliente['uf'])) {
                $cliente['uf'] = Str::upper(trim($cliente['uf']));
            }
            $entrada['cliente'] = $cliente;
        }

        return $entrada;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $valor = ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'];

        // Os comentários abaixo (descrição e @example) aparecem na documentação da API
        return [
            /**
             * Código único da compra no sistema de origem. Reenvios com o mesmo código são ignorados.
             *
             * @example PED-1001
             */
            'codigo_referencia' => ['required', 'string', 'max:100'],
            /**
             * Valor bruto: deve ser igual à soma dos produtos (quantidade × valor unitário).
             *
             * @example 250.00
             */
            'valor_total' => $valor,
            /**
             * Desconto concedido (positivo, até o valor total). Padrão: 0.
             *
             * @example 20.00
             */
            'valor_desconto' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'lte:valor_total'],
            /**
             * Data e hora da compra, preferencialmente em ISO 8601 com fuso.
             *
             * @example 2026-12-15T10:30:00-03:00
             */
            'data_compra' => ['required', 'date'],
            /**
             * @example Produto enviado para o cliente por SEDEX
             */
            'observacoes' => ['nullable', 'string', 'max:2000'],

            'cliente' => ['required', 'array'],
            /** @example Maria Silva */
            'cliente.nome' => ['required', 'string', 'max:150'],
            /** @example maria@email.com */
            'cliente.email' => ['required', 'email', 'max:150'],
            /**
             * CPF válido, com ou sem pontuação. Identifica o cliente: compras do mesmo CPF usam o mesmo cadastro.
             *
             * @example 529.982.247-25
             */
            'cliente.cpf' => ['required', 'string', new CpfValido],
            /**
             * Opcional.
             *
             * @example Niterói
             */
            'cliente.cidade' => ['nullable', 'string', 'max:100'],
            /**
             * Opcional. Sigla do estado.
             *
             * @example RJ
             */
            'cliente.uf' => ['nullable', Rule::enum(Uf::class)],

            'produtos' => ['required', 'array', 'min:1'],
            /** @example Camiseta Básica Azul */
            'produtos.*.nome' => ['required', 'string', 'max:150'],
            /** @example 2 */
            'produtos.*.quantidade' => ['required', 'integer', 'min:1'],
            /** @example 50.00 */
            'produtos.*.valor_unitario' => $valor,
        ];
    }

    /**
     * Regras de negócio que envolvem mais de um campo.
     * Só rodam se as regras básicas acima passaram.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => self::validarRegrasDeNegocio($validator),
        ];
    }

    public static function validarRegrasDeNegocio(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $dados = $validator->getData();
        self::validarProdutosRepetidos($validator, $dados['produtos']);
        self::validarSomaDosProdutos($validator, $dados['produtos'], $dados['valor_total']);
    }

    /**
     * O mesmo produto pode aparecer mais de uma vez (as quantidades serão
     * somadas), mas sempre com o mesmo valor unitário.
     */
    /**
     * @param  array<int, array<string, mixed>>  $produtos
     */
    private static function validarProdutosRepetidos(Validator $validator, array $produtos): void
    {
        $precosPorProduto = [];

        foreach ($produtos as $indice => $produto) {
            $chave = DadosItemCompra::chaveProduto($produto['nome']);
            $preco = Dinheiro::paraCentavos($produto['valor_unitario']);

            if (isset($precosPorProduto[$chave]) && $precosPorProduto[$chave] !== $preco) {
                $validator->errors()->add(
                    "produtos.{$indice}.valor_unitario",
                    "O produto \"{$produto['nome']}\" aparece mais de uma vez com valores unitários diferentes.",
                );
            }

            $precosPorProduto[$chave] ??= $preco;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $produtos
     */
    private static function validarSomaDosProdutos(Validator $validator, array $produtos, mixed $valorTotal): void
    {
        $somaCentavos = collect($produtos)->sum(
            fn (array $produto) => (int) $produto['quantidade'] * Dinheiro::paraCentavos($produto['valor_unitario'])
        );

        if ($somaCentavos !== Dinheiro::paraCentavos($valorTotal)) {
            $validator->errors()->add(
                'valor_total',
                sprintf(
                    'O valor total (%s) deve ser igual à soma dos produtos (%s).',
                    Dinheiro::formatar($valorTotal),
                    Dinheiro::formatarCentavos($somaCentavos),
                ),
            );
        }
    }

    /**
     * Converte a requisição validada para o formato usado pela ação de registro.
     */
    public function paraDados(): DadosCompra
    {
        return self::criarDados($this->validated());
    }

    /**
     * @param  array<string, mixed>  $dados  dados já validados
     */
    public static function criarDados(array $dados, OrigemCompra $origem = OrigemCompra::Api): DadosCompra
    {
        return new DadosCompra(
            codigoReferencia: trim($dados['codigo_referencia']),
            valorTotalCentavos: Dinheiro::paraCentavos($dados['valor_total']),
            valorDescontoCentavos: Dinheiro::paraCentavos($dados['valor_desconto'] ?? 0),
            // Converte para o fuso da aplicação: o MySQL (DATETIME) não guarda
            // fuso, então "10:30-03:00" e "13:30Z" precisam virar o mesmo horário.
            dataCompra: Carbon::parse($dados['data_compra'])->setTimezone(config('app.timezone')),
            cliente: new DadosCliente(
                nome: trim($dados['cliente']['nome']),
                email: Str::lower(trim($dados['cliente']['email'])),
                cpf: $dados['cliente']['cpf'],
                cidade: isset($dados['cliente']['cidade']) ? trim($dados['cliente']['cidade']) : null,
                uf: $dados['cliente']['uf'] ?? null,
            ),
            itens: array_map(
                fn (array $produto) => new DadosItemCompra(
                    nomeProduto: trim($produto['nome']),
                    quantidade: (int) $produto['quantidade'],
                    valorUnitarioCentavos: Dinheiro::paraCentavos($produto['valor_unitario']),
                ),
                $dados['produtos'],
            ),
            observacoes: $dados['observacoes'] ?? null,
            origem: $origem,
        );
    }

    /**
     * Nomes amigáveis dos campos nas mensagens de erro.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'codigo_referencia' => 'código de referência',
            'valor_total' => 'valor total',
            'valor_desconto' => 'valor do desconto',
            'data_compra' => 'data da compra',
            'observacoes' => 'observações',
            'cliente.nome' => 'nome do cliente',
            'cliente.email' => 'e-mail do cliente',
            'cliente.cpf' => 'CPF do cliente',
            'cliente.cidade' => 'cidade do cliente',
            'cliente.uf' => 'UF do cliente',
            'produtos' => 'produtos',
            'produtos.*.nome' => 'nome do produto',
            'produtos.*.quantidade' => 'quantidade do produto',
            'produtos.*.valor_unitario' => 'valor unitário do produto',
        ];
    }
}
