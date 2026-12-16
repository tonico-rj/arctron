interface Props {
  sugestoes: readonly string[]
  aoEscolher: (pergunta: string) => void
  desabilitado: boolean
}

/** Perguntas prontas, exibidas enquanto a conversa está vazia. */
export function SugestoesPerguntas({ sugestoes, aoEscolher, desabilitado }: Props) {
  return (
    <div className="assistente__sugestoes">
      <p className="texto-secundario">Experimente perguntar:</p>
      <ul>
        {sugestoes.map((sugestao) => (
          <li key={sugestao}>
            <button type="button" onClick={() => aoEscolher(sugestao)} disabled={desabilitado}>
              {sugestao}
            </button>
          </li>
        ))}
      </ul>
    </div>
  )
}
