import type { OrdenacaoCompras } from '../api/consultas'
import type { Compra } from '../api/tipos'
import { formatarCpf, formatarDataHora, formatarDesconto, formatarMoeda, temDesconto } from '../formatacao'
import { CabecalhoOrdenavel } from './CabecalhoOrdenavel'
import './TabelaCompras.css'

type CampoOrdenacao = OrdenacaoCompras['ordenar_por']

interface Props {
  compras: Compra[]
  ordenacao: OrdenacaoCompras
  aoOrdenar: (campo: CampoOrdenacao) => void
  aoAbrirCompra: (id: number) => void
}

/** Tabela da listagem de compras, com colunas ordenáveis e o código que abre o detalhe. */
export function TabelaCompras({ compras, ordenacao, aoOrdenar, aoAbrirCompra }: Props) {
  const cabecalho = (campo: CampoOrdenacao, rotulo: string, numerico = false) => (
    <CabecalhoOrdenavel
      rotulo={rotulo}
      ativo={ordenacao.ordenar_por === campo}
      direcao={ordenacao.direcao}
      aoOrdenar={() => aoOrdenar(campo)}
      numerico={numerico}
    />
  )

  return (
    <div className="tabela-compras__rolagem">
      <table className="tabela-compras">
        <thead>
          <tr>
            {cabecalho('data_compra', 'Data')}
            {cabecalho('codigo_referencia', 'Código')}
            <th>Cliente</th>
            <th>UF</th>
            <th>Origem</th>
            {cabecalho('valor_total', 'Valor total', true)}
            <th className="numero">Desconto</th>
            {cabecalho('valor_final', 'Valor pago', true)}
          </tr>
        </thead>
        <tbody>
          {compras.map((compra) => (
            <tr key={compra.id}>
              <td className="numero-esquerda">{formatarDataHora(compra.data_compra)}</td>
              <td>
                {/* O botão abre o detalhe: acessível por teclado */}
                <button type="button" className="link-compra" onClick={() => aoAbrirCompra(compra.id)}>
                  {compra.codigo_referencia}
                </button>
              </td>
              <td>
                <div>{compra.cliente.nome}</div>
                <div className="texto-secundario">{formatarCpf(compra.cliente.cpf)}</div>
              </td>
              <td>{compra.cliente.uf ?? '—'}</td>
              <td>{compra.origem === 'woocommerce' ? 'WooCommerce' : 'API'}</td>
              <td className="numero">{formatarMoeda(compra.valor_total)}</td>
              <td className={`numero${temDesconto(compra.valor_desconto) ? ' desconto' : ''}`}>
                {formatarDesconto(compra.valor_desconto)}
              </td>
              <td className="numero">
                <strong>{formatarMoeda(compra.valor_final)}</strong>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
