@php
    use App\Suporte\Dinheiro;
@endphp
<x-mail::message>
# Olá, {{ $compra->cliente->nome }}!

Recebemos sua compra **{{ $compra->codigo_referencia }}**, realizada em
{{ $compra->data_compra->format('d/m/Y \à\s H:i') }}.

<x-mail::table>
| Produto | Qtd. | Valor unitário | Total |
|:--------|:----:|---------------:|------:|
@foreach ($compra->itens as $item)
| {{ $item->produto->nome }} | {{ $item->quantidade }} | {{ Dinheiro::formatar($item->valor_unitario) }} | {{ Dinheiro::formatar($item->valor_total) }} |
@endforeach
| | | **Subtotal** | {{ Dinheiro::formatar($compra->valor_total) }} |
@if (Dinheiro::paraCentavos($compra->valor_desconto) > 0)
| | | **Desconto** | <span style="color: #c62828;">-{{ Dinheiro::formatar($compra->valor_desconto) }}</span> |
@endif
| | | **Total pago** | **{{ Dinheiro::formatar($compra->valor_final) }}** |
</x-mail::table>

@if ($compra->observacoes)
**Observações:** {{ $compra->observacoes }}
@endif

Obrigado pela preferência,<br>
{{ config('app.name') }}
</x-mail::message>
