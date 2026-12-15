<?php

namespace Tests\Unit;

use App\Integracoes\WooCommerce\ConversorPedido;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ConversorPedidoTest extends TestCase
{
    private function pedido(array $alteracoes = []): array
    {
        $pedido = json_decode(file_get_contents(__DIR__.'/../Fixtures/pedido-woocommerce.json'), true);

        return array_replace_recursive($pedido, $alteracoes);
    }

    #[Test]
    public function converte_o_pedido_para_o_formato_da_api(): void
    {
        $entrada = (new ConversorPedido)->paraEntrada($this->pedido());

        $this->assertSame([
            'codigo_referencia' => 'WC-727',
            'valor_total' => '300.00',
            'valor_desconto' => '15.00',
            'data_compra' => '2026-12-15T13:30:00Z',
            'observacoes' => 'Entregar na portaria',
            'cliente' => [
                'nome' => 'Maria Souza',
                'email' => 'maria.souza@exemplo.com',
                'cpf' => '529.982.247-25',
                'cidade' => 'Niterói',
                'uf' => 'RJ',
            ],
            'produtos' => [
                ['nome' => 'Camiseta Básica Azul', 'quantidade' => 2, 'valor_unitario' => '50.00'],
                ['nome' => 'Boné Aba Curva Preto', 'quantidade' => 1, 'valor_unitario' => '200.00'],
            ],
        ], $entrada);
    }

    #[Test]
    public function frete_nao_entra_no_valor_da_compra(): void
    {
        // total do pedido (305) = produtos (300) - desconto (15) + frete (20)
        $entrada = (new ConversorPedido)->paraEntrada($this->pedido());

        $this->assertSame('300.00', $entrada['valor_total']);
    }

    #[Test]
    public function busca_o_cpf_nos_metadados_quando_nao_vem_no_endereco(): void
    {
        $pedido = $this->pedido(['billing' => ['cpf' => '']]);
        $pedido['meta_data'] = [['id' => 1, 'key' => '_wc_other/arctron/cpf', 'value' => '11144477735']];

        $this->assertSame('11144477735', (new ConversorPedido)->paraEntrada($pedido)['cliente']['cpf']);
    }

    #[Test]
    public function cliente_fora_do_brasil_fica_sem_uf(): void
    {
        $entrada = (new ConversorPedido)->paraEntrada($this->pedido(['billing' => ['country' => 'US', 'state' => 'CA']]));

        $this->assertNull($entrada['cliente']['uf']);
    }

    #[Test]
    public function soma_dos_produtos_bate_mesmo_com_preco_arredondado(): void
    {
        // 3 unidades por R$ 100,00 => R$ 33,33 cada; o total acompanha os itens
        $pedido = $this->pedido();
        $pedido['line_items'] = [['name' => 'Caneca', 'quantity' => 3, 'subtotal' => '100.00']];

        $entrada = (new ConversorPedido)->paraEntrada($pedido);

        $this->assertSame('33.33', $entrada['produtos'][0]['valor_unitario']);
        $this->assertSame('99.99', $entrada['valor_total']);
    }

    #[Test]
    public function so_pedidos_pagos_viram_compra(): void
    {
        $conversor = new ConversorPedido;

        $this->assertTrue($conversor->pago(['status' => 'processing']));
        $this->assertTrue($conversor->pago(['status' => 'completed']));
        $this->assertFalse($conversor->pago(['status' => 'pending']));
        $this->assertFalse($conversor->pago(['status' => 'cancelled']));
    }
}
