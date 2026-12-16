import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { useCompras, type OrdenacaoCompras } from '../api/consultas'
import { DetalheCompra } from '../componentes/DetalheCompra'
import { EstadoCarregamento } from '../componentes/EstadoCarregamento'
import { Paginacao } from '../componentes/Paginacao'
import { TabelaCompras } from '../componentes/TabelaCompras'
import { useFiltros } from '../filtros/useFiltros'
import { formatarInteiro } from '../formatacao'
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
        <TabelaCompras
          compras={compras}
          ordenacao={ordenacao}
          aoOrdenar={ordenarPor}
          aoAbrirCompra={setCompraAberta}
        />
      )}

      <Paginacao
        pagina={meta.current_page}
        totalPaginas={meta.last_page}
        aoMudar={(nova) => atualizarUrl({ pagina: String(nova) })}
        rotulo="Paginação das compras"
      />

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
