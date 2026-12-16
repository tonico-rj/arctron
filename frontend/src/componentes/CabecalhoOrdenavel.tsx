export type Direcao = 'asc' | 'desc'

interface Props {
  rotulo: string
  /** A coluna está ordenando a tabela agora */
  ativo: boolean
  direcao: Direcao
  aoOrdenar: () => void
  numerico?: boolean
}

/**
 * Cabeçalho de coluna que ordena a tabela ao ser clicado. O botão dentro do
 * <th> deixa a ordenação acessível por teclado, e aria-sort informa a leitores
 * de tela qual coluna ordena e em que direção.
 */
export function CabecalhoOrdenavel({ rotulo, ativo, direcao, aoOrdenar, numerico = false }: Props) {
  const seta = ativo ? (direcao === 'asc' ? '↑' : '↓') : ''

  return (
    <th
      className={numerico ? 'numero' : undefined}
      aria-sort={ativo ? (direcao === 'asc' ? 'ascending' : 'descending') : 'none'}
    >
      <button type="button" className="cabecalho-ordenavel" onClick={aoOrdenar}>
        {rotulo} <span aria-hidden="true">{seta}</span>
      </button>
    </th>
  )
}
