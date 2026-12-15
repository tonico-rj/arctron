import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { useCompras, type OrdenacaoCompras } from '../api/consultas'
import { DetalheCompra } from '../componentes/DetalheCompra'
import { EstadoCarregamento } from '../componentes/EstadoCarregamento'
import { useFiltros } from '../filtros/useFiltros'
import { formatarCpf, formatarDataHora, formatarDesconto, formatarInteiro, formatarMoeda, temDesconto } from '../formatacao'
import './Compras.css'

type CampoOrdenacao = OrdenacaoCompras['ordenar_por']

const ORDENACAO_PADRAO: OrdenacaoCompras = { ordenar_por: 'data_compra', direcao: 'desc' }
const CAMPOS_ORDENAVEIS: CampoOrdenacao[] = ['data_compra', 'valor_total', 'valor_final', 'codigo_referencia']

export function Compras() {
  const { filtros } = useFiltros()
  const [parametros, setParametros] = useSearchParams()
  const [compraAberta, setCompraAberta] = useState<number | null>(null)

  // Ordenação e página também ficam na URL (recarregar mantém a mesma visão)
  const ordenacao = lerOrdenacao(parametros)
  const pagina = Math.max(1, Number(parametros.get('pagina')) || 1)
  const consulta = useCompras(filtros, ordenacao, pagina)

  function atualizarUrl(mudancas: Record<string, string | null>) {
    setParametros((atuais) => {
      const novos = new URLSearchParams(atuais)
      for (const [chave, valor] of Object.entries(mudancas)) {
        if (valor === null) novos.delete(chave)
        else novos.set(chave, valor)
      }
      return novos
    })
  }

  function ordenarPor(campo: CampoOrdenacao) {
    // Clicar na coluna já ordenada inverte a direção
    const direcao = ordenacao.ordenar_por === campo && ordenacao.direcao === 'desc' ? 'asc' : 'desc'
    atualizarUrl({ ordenar_por: campo, direcao, pagina: null })
  }

  if (!consulta.data) {
    return <EstadoCarregamento erro={consulta.error} aoTentarNovamente={() => consulta.refetch()} />
  }

  const { data: compras, meta } = consulta.data

  const cabecalhoOrdenavel = (campo: CampoOrdenacao, rotulo: string, numerico = false) => {
    const ativo = ordenacao.ordenar_por === campo
    const seta = ativo ? (ordenacao.direcao === 'asc' ? '↑' : '↓') : ''
    return (
      <th
        className={numerico ? 'numero' : undefined}
        aria-sort={ativo ? (ordenacao.direcao === 'asc' ? 'ascending' : 'descending') : 'none'}
      >
        <button type="button" className="cabecalho-ordenavel" onClick={() => ordenarPor(campo)}>
          {rotulo} <span aria-hidden="true">{seta}</span>
        </button>
      </th>
    )
  }

  return (
    <section className={`compras${consulta.isPlaceholderData ? ' atualizando' : ''}`} aria-busy={consulta.isFetching}>
      <header className="compras__cabecalho">
        <h2>Compras</h2>
        <span className="texto-secundario">
          {meta.total === 0
            ? 'Nenhuma compra encontrada'
            : `${formatarInteiro(meta.from ?? 0)}–${formatarInteiro(meta.to ?? 0)} de ${formatarInteiro(meta.total)}`}
        </span>
      </header>

      {meta.total === 0 ? (
        <p className="compras__vazio">Nenhuma compra corresponde aos filtros selecionados.</p>
      ) : (
        <div className="compras__rolagem">
          <table className="tabela-compras">
            <thead>
              <tr>
                {cabecalhoOrdenavel('data_compra', 'Data')}
                {cabecalhoOrdenavel('codigo_referencia', 'Código')}
                <th>Cliente</th>
                <th>UF</th>
                <th>Origem</th>
                {cabecalhoOrdenavel('valor_total', 'Valor total', true)}
                <th className="numero">Desconto</th>
                {cabecalhoOrdenavel('valor_final', 'Valor pago', true)}
              </tr>
            </thead>
            <tbody>
              {compras.map((compra) => (
                <tr key={compra.id}>
                  <td className="numero-esquerda">{formatarDataHora(compra.data_compra)}</td>
                  <td>
                    {/* O botão abre o detalhe: acessível por teclado */}
                    <button type="button" className="link-compra" onClick={() => setCompraAberta(compra.id)}>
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
      )}

      {meta.last_page > 1 && (
        <nav className="paginacao" aria-label="Paginação">
          <button
            type="button"
            className="botao"
            disabled={pagina <= 1}
            onClick={() => atualizarUrl({ pagina: String(pagina - 1) })}
          >
            Anterior
          </button>
          <span>
            Página {meta.current_page} de {meta.last_page}
          </span>
          <button
            type="button"
            className="botao"
            disabled={pagina >= meta.last_page}
            onClick={() => atualizarUrl({ pagina: String(pagina + 1) })}
          >
            Próxima
          </button>
        </nav>
      )}

      <DetalheCompra id={compraAberta} aoFechar={() => setCompraAberta(null)} />
    </section>
  )
}

function lerOrdenacao(parametros: URLSearchParams): OrdenacaoCompras {
  const campo = parametros.get('ordenar_por') as CampoOrdenacao | null
  const direcao = parametros.get('direcao')
  return {
    ordenar_por: campo && CAMPOS_ORDENAVEIS.includes(campo) ? campo : ORDENACAO_PADRAO.ordenar_por,
    direcao: direcao === 'asc' || direcao === 'desc' ? direcao : ORDENACAO_PADRAO.direcao,
  }
}
