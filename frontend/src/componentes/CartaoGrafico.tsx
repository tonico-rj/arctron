import { useState, type ReactNode } from 'react'
import './CartaoGrafico.css'

interface Props {
  titulo: string
  subtitulo?: string
  /** O gráfico */
  children: ReactNode
  /** A mesma informação em tabela: alternativa acessível ao gráfico */
  tabela: ReactNode
  vazio?: boolean
  /** Conteúdo abaixo do gráfico/tabela (ex.: botão "Mostrar todos") */
  rodape?: ReactNode
}

/**
 * Cartão com título e alternância entre gráfico e tabela. Todo valor exibido
 * no gráfico também pode ser lido na tabela, sem depender de cor ou de hover.
 */
export function CartaoGrafico({ titulo, subtitulo, children, tabela, vazio = false, rodape }: Props) {
  const [verTabela, setVerTabela] = useState(false)

  return (
    <section className="cartao-grafico">
      <header className="cartao-grafico__cabecalho">
        <div>
          <h2 className="cartao-grafico__titulo">{titulo}</h2>
          {subtitulo && <p className="cartao-grafico__subtitulo">{subtitulo}</p>}
        </div>
        {!vazio && (
          <div className="alternador" role="group" aria-label={`Exibição de ${titulo}`}>
            <button type="button" aria-pressed={!verTabela} onClick={() => setVerTabela(false)}>
              Gráfico
            </button>
            <button type="button" aria-pressed={verTabela} onClick={() => setVerTabela(true)}>
              Tabela
            </button>
          </div>
        )}
      </header>

      {vazio ? (
        <p className="cartao-grafico__vazio">Nenhuma compra no filtro selecionado.</p>
      ) : verTabela ? (
        <div className="cartao-grafico__tabela">{tabela}</div>
      ) : (
        children
      )}

      {!vazio && rodape}
    </section>
  )
}
