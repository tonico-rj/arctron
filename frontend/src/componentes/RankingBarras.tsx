import { useState } from 'react'
import './RankingBarras.css'

export interface ItemRanking {
  chave: string
  rotulo: string
  /** Rótulo secundário exibido abaixo do nome (ex.: cidade) */
  complemento?: string
  valor: number
  valorFormatado: string
  /** Linhas extras exibidas no tooltip: [rótulo, valor] */
  detalhes?: [string, string][]
}

interface Props {
  itens: ItemRanking[]
  /** Nome da medida, usado na descrição acessível (ex.: "valor pago") */
  medida: string
}

/**
 * Barras horizontais ordenadas, uma cor só: o comprimento já comunica a
 * grandeza, então colorir cada barra de um jeito só atrapalharia a leitura.
 * Cada linha mostra o valor na ponta; detalhes aparecem ao passar o mouse
 * ou focar com o teclado (e também na visão em tabela).
 */
export function RankingBarras({ itens, medida }: Props) {
  const [ativo, setAtivo] = useState<string | null>(null)
  const maximo = Math.max(...itens.map((item) => item.valor), 0)

  return (
    <ol className="ranking" aria-label={`Ranking por ${medida}`}>
      {itens.map((item) => {
        const largura = maximo > 0 ? (item.valor / maximo) * 100 : 0
        const aberto = ativo === item.chave

        return (
          <li
            key={item.chave}
            className={`ranking__linha${aberto ? ' ranking__linha--ativa' : ''}`}
            tabIndex={0}
            aria-label={`${item.rotulo}: ${item.valorFormatado}${item.detalhes?.map(([r, v]) => `, ${r} ${v}`).join('') ?? ''}`}
            onPointerEnter={() => setAtivo(item.chave)}
            onPointerLeave={() => setAtivo(null)}
            onFocus={() => setAtivo(item.chave)}
            onBlur={() => setAtivo(null)}
          >
            <div className="ranking__nome" title={item.rotulo}>
              <span className="ranking__rotulo">{item.rotulo}</span>
              {item.complemento && <span className="ranking__complemento">{item.complemento}</span>}
            </div>
            <div className="ranking__trilho">
              <div className="ranking__barra" style={{ width: `${largura}%` }} data-testid="barra" />
              <span className="ranking__valor">{item.valorFormatado}</span>
            </div>

            {aberto && item.detalhes && (
              <div className="ranking__dica" role="tooltip">
                <strong>{item.valorFormatado}</strong>
                <span className="ranking__dica-nome">{item.rotulo}</span>
                {item.detalhes.map(([rotulo, valor]) => (
                  <span key={rotulo}>
                    <span className="texto-secundario">{rotulo}: </span>
                    {valor}
                  </span>
                ))}
              </div>
            )}
          </li>
        )
      })}
    </ol>
  )
}
