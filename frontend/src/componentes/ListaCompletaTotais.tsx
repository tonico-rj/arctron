import { useEffect, useRef, useState } from 'react'
import { useTotais, type TipoTotais } from '../api/consultas'
import type { TotalCliente, TotalProduto } from '../api/tipos'
import { useFiltros } from '../filtros/useFiltros'
import { formatarInteiro } from '../formatacao'
import { itemCliente, itemProduto } from '../paginas/rankings'
import { TabelaRanking } from './CartaoRanking'
import { Paginacao } from './Paginacao'
import './ListaCompletaTotais.css'

const TEXTOS = {
  clientes: { titulo: 'Todos os clientes', cabecalho: 'Cliente', medida: 'Valor pago', ordem: 'pelo valor pago' },
  produtos: { titulo: 'Todos os produtos', cabecalho: 'Produto', medida: 'Valor vendido', ordem: 'pelo valor vendido' },
} as const

/**
 * Lista completa e paginada dos totais por cliente ou por produto, em uma
 * janela modal (<dialog> nativo). Usa os mesmos filtros do painel.
 */
export function ListaCompletaTotais({ tipo, aoFechar }: { tipo: TipoTotais | null; aoFechar: () => void }) {
  const janela = useRef<HTMLDialogElement>(null)
  const { filtros } = useFiltros()
  const [pagina, setPagina] = useState(1)
  const consulta = useTotais(tipo ?? 'clientes', filtros, pagina, tipo !== null)

  useEffect(() => {
    const elemento = janela.current
    if (!elemento) return
    if (tipo !== null && !elemento.open) elemento.showModal?.()
    if (tipo === null && elemento.open) elemento.close?.()
  }, [tipo])

  function fechar() {
    setPagina(1)
    aoFechar()
  }

  const textos = TEXTOS[tipo ?? 'clientes']
  const resposta = consulta.data
  // O hook atende aos dois tipos; a URL consultada define o formato das linhas
  const itens = !resposta
    ? []
    : tipo === 'produtos'
      ? (resposta.data as TotalProduto[]).map(itemProduto)
      : (resposta.data as TotalCliente[]).map(itemCliente)
  const posicaoInicial = resposta ? (resposta.meta.current_page - 1) * resposta.meta.per_page + 1 : 1

  return (
    <dialog ref={janela} className="lista-totais" onClose={fechar} aria-labelledby="lista-totais-titulo">
      <header className="lista-totais__cabecalho">
        <div>
          <h2 id="lista-totais-titulo">{textos.titulo}</h2>
          {resposta && (
            <p className="texto-secundario">
              {formatarInteiro(resposta.meta.total)} no filtro selecionado, {textos.ordem}
            </p>
          )}
        </div>
        <button type="button" className="botao botao--discreto" onClick={fechar} aria-label="Fechar">
          ✕
        </button>
      </header>

      {tipo !== null && (
        <>
          {consulta.error && <p role="alert">Não foi possível carregar a lista: {consulta.error.message}</p>}
          {!resposta && !consulta.error && <p role="status">Carregando…</p>}

          {resposta && resposta.meta.total === 0 && <p>Nenhuma compra no filtro selecionado.</p>}

          {itens.length > 0 && (
            <div className={`lista-totais__tabela${consulta.isPlaceholderData ? ' atualizando' : ''}`}>
              <TabelaRanking
                itens={itens}
                cabecalho={textos.cabecalho}
                medida={textos.medida}
                posicaoInicial={posicaoInicial}
              />
            </div>
          )}

          {resposta && (
            <Paginacao
              pagina={resposta.meta.current_page}
              totalPaginas={resposta.meta.last_page}
              aoMudar={setPagina}
              rotulo={`Paginação de ${textos.titulo.toLowerCase()}`}
            />
          )}
        </>
      )}
    </dialog>
  )
}
