import type { FormEvent, KeyboardEvent } from 'react'

export const TAMANHO_MAXIMO_PERGUNTA = 500
const TAMANHO_MINIMO_PERGUNTA = 3

interface Props {
  texto: string
  aoMudar: (texto: string) => void
  aoEnviar: (texto: string) => void
  /** Assistente sem chave configurada: a caixa de texto fica bloqueada */
  desabilitado: boolean
  /** Uma pergunta está em andamento: não envia outra */
  enviando: boolean
}

/** Caixa de texto da pergunta, com contador de caracteres. Enter envia; Shift+Enter quebra a linha. */
export function FormularioPergunta({ texto, aoMudar, aoEnviar, desabilitado, enviando }: Props) {
  function aoSubmeter(evento: FormEvent) {
    evento.preventDefault()
    aoEnviar(texto)
  }

  function aoTeclar(evento: KeyboardEvent<HTMLTextAreaElement>) {
    if (evento.key === 'Enter' && !evento.shiftKey) {
      evento.preventDefault()
      aoEnviar(texto)
    }
  }

  return (
    <form className="assistente__formulario" onSubmit={aoSubmeter}>
      <label htmlFor="pergunta" className="visualmente-oculto">
        Sua pergunta
      </label>
      <textarea
        id="pergunta"
        value={texto}
        onChange={(e) => aoMudar(e.target.value)}
        onKeyDown={aoTeclar}
        maxLength={TAMANHO_MAXIMO_PERGUNTA}
        rows={2}
        placeholder="Ex.: Qual o ticket médio de dezembro?"
        disabled={desabilitado}
      />
      <div className="assistente__acoes">
        <span className="texto-secundario">
          {texto.length}/{TAMANHO_MAXIMO_PERGUNTA}
        </span>
        <button
          type="submit"
          className="botao assistente__enviar"
          disabled={desabilitado || enviando || texto.trim().length < TAMANHO_MINIMO_PERGUNTA}
        >
          Enviar
        </button>
      </div>
    </form>
  )
}
