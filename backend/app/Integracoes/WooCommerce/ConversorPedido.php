<?php

namespace App\Integracoes\WooCommerce;

use App\Suporte\Dinheiro;

/**
 * Converte um pedido do WooCommerce (formato da REST API v3, o mesmo enviado
 * pelos webhooks) para a entrada de POST /api/compras. Assim o pedido passa
 * exatamente pelas mesmas validações de uma compra enviada pela API.
 *
 * @see https://woocommerce.github.io/woocommerce-rest-api-docs/#order-properties
 */
class ConversorPedido
{
    /** Status de pedidos pagos: os demais (pendente, cancelado...) não viram compra */
    public const STATUS_PAGOS = ['processing', 'completed'];

    /** Onde o CPF pode estar: plugin "Brazilian Market" ou campo do checkout da loja */
    private const CHAVES_CPF = ['billing_cpf', '_billing_cpf', '_wc_other/arctron/cpf'];

    /**
     * @param  array<string, mixed>  $pedido
     */
    public function pago(array $pedido): bool
    {
        return in_array($pedido['status'] ?? null, self::STATUS_PAGOS, true);
    }

    /**
     * @param  array<string, mixed>  $pedido
     * @return array<string, mixed>
     */
    public function paraEntrada(array $pedido): array
    {
        $cobranca = $pedido['billing'] ?? [];
        $produtos = array_map($this->converterItem(...), $pedido['line_items'] ?? []);

        // O valor total é recalculado a partir dos itens convertidos, para a
        // soma sempre bater mesmo se o preço unitário precisou de arredondamento.
        $totalCentavos = array_sum(array_map(
            fn (array $produto) => $produto['quantidade'] * Dinheiro::paraCentavos($produto['valor_unitario']),
            $produtos,
        ));
        $descontoCentavos = min(Dinheiro::paraCentavos($pedido['discount_total'] ?? 0), $totalCentavos);

        return [
            'codigo_referencia' => 'WC-'.($pedido['number'] ?? $pedido['id'] ?? ''),
            'valor_total' => Dinheiro::deCentavos($totalCentavos),
            'valor_desconto' => Dinheiro::deCentavos($descontoCentavos),
            'data_compra' => $this->dataCompra($pedido),
            'observacoes' => $this->textoOuNulo($pedido['customer_note'] ?? null),
            'cliente' => [
                'nome' => trim(($cobranca['first_name'] ?? '').' '.($cobranca['last_name'] ?? '')),
                'email' => $cobranca['email'] ?? null,
                'cpf' => $this->cpf($pedido),
                'cidade' => $this->textoOuNulo($cobranca['city'] ?? null),
                // Fora do Brasil o "estado" não é uma UF
                'uf' => ($cobranca['country'] ?? 'BR') === 'BR' ? $this->textoOuNulo($cobranca['state'] ?? null) : null,
            ],
            'produtos' => $produtos,
        ];
    }

    /**
     * O preço unitário vem de "subtotal" (antes dos cupons), pois o desconto
     * do pedido inteiro já é informado em discount_total.
     *
     * @param  array<string, mixed>  $item
     * @return array{nome: mixed, quantidade: int, valor_unitario: string}
     */
    private function converterItem(array $item): array
    {
        $quantidade = max(1, (int) ($item['quantity'] ?? 1));
        $subtotalCentavos = Dinheiro::paraCentavos($item['subtotal'] ?? 0);

        return [
            'nome' => $item['name'] ?? null,
            'quantidade' => $quantidade,
            'valor_unitario' => Dinheiro::deCentavos(intdiv($subtotalCentavos + intdiv($quantidade, 2), $quantidade)),
        ];
    }

    /**
     * date_created_gmt vem sem fuso ("2026-12-15T13:30:00") e está em UTC.
     *
     * @param  array<string, mixed>  $pedido
     */
    private function dataCompra(array $pedido): ?string
    {
        if (! empty($pedido['date_created_gmt'])) {
            return $pedido['date_created_gmt'].'Z';
        }

        return $pedido['date_created'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $pedido
     */
    private function cpf(array $pedido): ?string
    {
        if (! empty($pedido['billing']['cpf'])) {
            return $pedido['billing']['cpf'];
        }

        foreach ($pedido['meta_data'] ?? [] as $meta) {
            if (in_array($meta['key'] ?? null, self::CHAVES_CPF, true) && ! empty($meta['value'])) {
                return (string) $meta['value'];
            }
        }

        return null;
    }

    private function textoOuNulo(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
