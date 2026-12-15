/** Primeiro carregamento ou erro ao buscar dados */
export function EstadoCarregamento(props: { erro: Error | null; aoTentarNovamente: () => void }) {
  if (props.erro) {
    return (
      <div className="estado-carregamento" role="alert">
        <p>Não foi possível carregar os dados: {props.erro.message}</p>
        <button type="button" className="botao" onClick={props.aoTentarNovamente}>
          Tentar novamente
        </button>
      </div>
    )
  }

  return (
    <div className="estado-carregamento" role="status">
      Carregando…
    </div>
  )
}
