<?php

namespace App\Http\Requests;

use App\Dados\DadosCliente;
use App\Dados\DadosCompra;
use App\Dados\DadosItemCompra;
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
        $cliente = $this->input('cliente');

        if (is_array($cliente)) {
            if (isset($cliente['cpf']) && is_string($cliente['cpf'])) {
                $cliente['cpf'] = Cpf::somenteDigitos($cliente['cpf']);
            }
            if (isset($cliente['uf']) && is_string($cliente['uf'])) {
                $cliente['uf'] = Str::upper(trim($cliente['uf']));
            }
            $this->merge(['cliente' => $cliente]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $valor = ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'];

        return [
            'codigo_referencia' => ['required', 'string', 'max:100'],
            'valor_total' => $valor,
            'valor_desconto' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'lte:valor_total'],
            'data_compra' => ['required', 'date'],
            'observacoes' => ['nullable', 'string', 'max:2000'],

            'cliente' => ['required', 'array'],
            'cliente.nome' => ['required', 'string', 'max:150'],
            'cliente.email' => ['required', 'email', 'max:150'],
            'cliente.cpf' => ['required', 'string', new CpfValido],
            'cliente.cidade' => ['nullable', 'string', 'max:100'],
            'cliente.uf' => ['nullable', Rule::enum(Uf::class)],

            'produtos' => ['required', 'array', 'min:1'],
            'produtos.*.nome' => ['required', 'string', 'max:150'],
            'produtos.*.quantidade' => ['required', 'integer', 'min:1'],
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
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validarProdutosRepetidos($validator);
                $this->validarSomaDosProdutos($validator);
            },
        ];
    }

    /**
     * O mesmo produto pode aparecer mais de uma vez (as quantidades serão
     * somadas), mas sempre com o mesmo valor unitário.
     */
    private function validarProdutosRepetidos(Validator $validator): void
    {
        $precosPorProduto = [];

        foreach ($this->input('produtos') as $indice => $produto) {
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

    private function validarSomaDosProdutos(Validator $validator): void
    {
        $somaCentavos = collect($this->input('produtos'))->sum(
            fn (array $produto) => (int) $produto['quantidade'] * Dinheiro::paraCentavos($produto['valor_unitario'])
        );

        if ($somaCentavos !== Dinheiro::paraCentavos($this->input('valor_total'))) {
            $validator->errors()->add(
                'valor_total',
                sprintf(
                    'O valor total (%s) deve ser igual à soma dos produtos (%s).',
                    Dinheiro::formatar($this->input('valor_total')),
                    Dinheiro::formatar($somaCentavos / 100),
                ),
            );
        }
    }

    /**
     * Converte a requisição validada para o formato usado pela ação de registro.
     */
    public function paraDados(): DadosCompra
    {
        $dados = $this->validated();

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
