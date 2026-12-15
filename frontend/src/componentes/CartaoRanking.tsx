import { useState } from 'react'
import { CartaoGrafico } from './CartaoGrafico'
import { RankingBarras, type ItemRanking } from './RankingBarras'

/** Linhas exibidas antes de "Mostrar todos" */
export const LINHAS_RESUMIDAS = 5

interface Props {
  titulo: string
  subtitulo: string
  itens: ItemRanking[]
  /** Cabeçalho da primeira coluna da tabela (ex.: "Cliente") */
  cabecalho: string
  /** Nome da medida (ex.: "Valor pago") */
  medida: string
}

/**
 * Ranking em barras ou tabela. Mostra os maiores primeiro e expande sob
 * demanda; a escolha vale para as duas visões, então alternar entre gráfico
 * e tabela não muda quantas linhas aparecem.
 */
export function CartaoRanking({ titulo, subtitulo, itens, cabecalho, medida }: Props) {
  const [expandido, setExpandido] = useState(false)
  const visiveis = expandido ? itens : itens.slice(0, LINHAS_RESUMIDAS)
  const ocultos = itens.length - LINHAS_RESUMIDAS

  return (
    <CartaoGrafico
      titulo={titulo}
      subtitulo={`${subtitulo} · ${expandido ? `${itens.length} maiores` : `${visiveis.length} maiores`}`}
      vazio={itens.length === 0}
      tabela={<TabelaRanking itens={visiveis} cabecalho={cabecalho} medida={medida} />}
      rodape={
        ocultos > 0 && (
          <button type="button" className="botao-texto" aria-expanded={expandido} onClick={() => setExpandido(!expandido)}>
            {expandido ? `Mostrar só os ${LINHAS_RESUMIDAS} maiores` : `Mostrar todos (${itens.length})`}
          </button>
        )
      }
    >
      <RankingBarras itens={visiveis} medida={medida.toLowerCase()} />
    </CartaoGrafico>
  )
}

function TabelaRanking(props: { itens: ItemRanking[]; cabecalho: string; medida: string }) {
  const colunasExtras = props.itens[0]?.detalhes?.map(([rotulo]) => rotulo) ?? []

  return (
    <table className="tabela-simples">
      <thead>
        <tr>
          <th>{props.cabecalho}</th>
          <th className="numero">{props.medida}</th>
          {colunasExtras.map((coluna) => (
            <th key={coluna} className="numero">
              {coluna}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {props.itens.map((item) => (
          <tr key={item.chave}>
            <td>
              {item.rotulo}
              {item.complemento && <div className="texto-secundario">{item.complemento}</div>}
            </td>
            <td className="numero">{item.valorFormatado}</td>
            {item.detalhes?.map(([rotulo, valor]) => (
              <td key={rotulo} className="numero">
                {valor}
              </td>
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  )
}
