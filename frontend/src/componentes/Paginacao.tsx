import './Paginacao.css'

interface Props {
  pagina: number
  totalPaginas: number
  aoMudar: (pagina: number) => void
  /** Nome acessível da navegação (ex.: "Paginação das compras") */
  rotulo: string
}

/** Botões "Anterior" e "Próxima" com a página atual. Some quando há uma página só. */
export function Paginacao({ pagina, totalPaginas, aoMudar, rotulo }: Props) {
  if (totalPaginas <= 1) return null

  return (
    <nav className="paginacao" aria-label={rotulo}>
      <button type="button" className="botao" disabled={pagina <= 1} onClick={() => aoMudar(pagina - 1)}>
        Anterior
      </button>
      <span>
        Página {pagina} de {totalPaginas}
      </span>
      <button type="button" className="botao" disabled={pagina >= totalPaginas} onClick={() => aoMudar(pagina + 1)}>
        Próxima
      </button>
    </nav>
  )
}
