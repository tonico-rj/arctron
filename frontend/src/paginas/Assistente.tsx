import { useEffect, useRef, useState, type FormEvent, type KeyboardEvent } from 'react'
import { usePerguntarAssistente, useSituacaoAssistente } from '../api/assistente'
import type { MensagemAssistente, RespostaAssistente } from '../api/tipos'
import { TextoFormatado } from '../componentes/TextoFormatado'
import './Assistente.css'
import { SUGESTOES } from './sugestoesAssistente'

const TAMANHO_MAXIMO = 500
/** Mensagens anteriores enviadas como contexto (a API aceita até 20) */
const MENSAGENS_DE_CONTEXTO = 10
const CHAVE_SESSAO = 'arctron:conversa-assistente'

const NOMES_FERRAMENTAS: Record<string, string> = {
  consultar_indicadores: 'indicadores',
  buscar_compras: 'busca de compras',
  clientes_sem_comprar: 'clientes sem comprar',
}

interface Mensagem extends MensagemAssistente {
  ferramentas?: RespostaAssistente['ferramentas_usadas']
}

/** Conversa guardada na aba do navegador: trocar de aba no painel não a apaga */
function conversaSalva(): Mensagem[] {
  try {
    return JSON.parse(sessionStorage.getItem(CHAVE_SESSAO) ?? '[]')
  } catch {
    return []
  }
}

/** Aba do assistente de IA: perguntas em português sobre as vendas */
export function Assistente() {
  const situacao = useSituacaoAssistente()
  const perguntar = usePerguntarAssistente()
  const [mensagens, setMensagens] = useState<Mensagem[]>(conversaSalva)
  const [texto, setTexto] = useState('')
  const fimDaConversa = useRef<HTMLDivElement>(null)

  useEffect(() => {
    sessionStorage.setItem(CHAVE_SESSAO, JSON.stringify(mensagens))
    fimDaConversa.current?.scrollIntoView?.({ block: 'end', behavior: 'smooth' })
  }, [mensagens, perguntar.isPending])

  const configurado = situacao.data?.configurado ?? false

  function enviar(pergunta: string) {
    pergunta = pergunta.trim()
    if (pergunta === '' || perguntar.isPending) return

    const historico = mensagens.slice(-MENSAGENS_DE_CONTEXTO).map(({ papel, texto }) => ({ papel, texto }))
    setMensagens((atuais) => [...atuais, { papel: 'usuario', texto: pergunta }])
    setTexto('')
    perguntar.mutate(
      { pergunta, historico },
      {
        onSuccess: (resposta) =>
          setMensagens((atuais) => [
            ...atuais,
            { papel: 'assistente', texto: resposta.resposta, ferramentas: resposta.ferramentas_usadas },
          ]),
        // Em caso de erro a pergunta sai da conversa e volta para a caixa de texto
        onError: () => {
          setMensagens((atuais) => atuais.slice(0, -1))
          setTexto(pergunta)
        },
      },
    )
  }

  function aoEnviar(evento: FormEvent) {
    evento.preventDefault()
    enviar(texto)
  }

  // Enter envia; Shift+Enter quebra a linha
  function aoTeclar(evento: KeyboardEvent<HTMLTextAreaElement>) {
    if (evento.key === 'Enter' && !evento.shiftKey) {
      evento.preventDefault()
      enviar(texto)
    }
  }

  function novaConversa() {
    perguntar.reset()
    setMensagens([])
  }

  return (
    <section className="assistente cartao-grafico" aria-labelledby="titulo-assistente">
      <div className="cartao-grafico__cabecalho">
        <div>
          <h2 id="titulo-assistente" className="cartao-grafico__titulo">
            Assistente de vendas
          </h2>
          <p className="cartao-grafico__subtitulo">
            Pergunte em português sobre compras, clientes e produtos. A IA só consulta os dados do painel, sem acesso
            direto ao banco{situacao.data ? ` · ${situacao.data.modelo}` : ''}.
          </p>
        </div>
        {mensagens.length > 0 && (
          <button type="button" className="botao" onClick={novaConversa} disabled={perguntar.isPending}>
            Nova conversa
          </button>
        )}
      </div>

      {situacao.data && !configurado && (
        <p className="assistente__aviso" role="status">
          O assistente não está configurado. Crie uma chave gratuita em aistudio.google.com e informe-a em{' '}
          <code>GEMINI_API_KEY</code> no arquivo <code>backend/.env</code>.
        </p>
      )}

      <div className="assistente__conversa" aria-live="polite">
        {mensagens.length === 0 && (
          <div className="assistente__sugestoes">
            <p className="texto-secundario">Experimente perguntar:</p>
            <ul>
              {SUGESTOES.map((sugestao) => (
                <li key={sugestao}>
                  <button type="button" onClick={() => enviar(sugestao)} disabled={!configurado || perguntar.isPending}>
                    {sugestao}
                  </button>
                </li>
              ))}
            </ul>
          </div>
        )}

        {mensagens.map((mensagem, i) => (
          <article key={i} className={`assistente__mensagem assistente__mensagem--${mensagem.papel}`}>
            <h3 className="visualmente-oculto">{mensagem.papel === 'usuario' ? 'Você' : 'Assistente'}</h3>
            {mensagem.papel === 'usuario' ? <p>{mensagem.texto}</p> : <TextoFormatado texto={mensagem.texto} />}
            {mensagem.ferramentas && mensagem.ferramentas.length > 0 && (
              <p className="assistente__fontes">
                Consultou:{' '}
                {[...new Set(mensagem.ferramentas.map((f) => NOMES_FERRAMENTAS[f.nome] ?? f.nome))].join(', ')}
              </p>
            )}
          </article>
        ))}

        {perguntar.isPending && (
          <p className="assistente__mensagem assistente__mensagem--assistente assistente__pensando">
            Consultando os dados…
          </p>
        )}
        <div ref={fimDaConversa} />
      </div>

      {perguntar.isError && (
        <p className="assistente__erro" role="alert">
          {perguntar.error.message}
        </p>
      )}

      <form className="assistente__formulario" onSubmit={aoEnviar}>
        <label htmlFor="pergunta" className="visualmente-oculto">
          Sua pergunta
        </label>
        <textarea
          id="pergunta"
          value={texto}
          onChange={(e) => setTexto(e.target.value)}
          onKeyDown={aoTeclar}
          maxLength={TAMANHO_MAXIMO}
          rows={2}
          placeholder="Ex.: Qual o ticket médio de dezembro?"
          disabled={!configurado}
        />
        <div className="assistente__acoes">
          <span className="texto-secundario">
            {texto.length}/{TAMANHO_MAXIMO}
          </span>
          <button type="submit" className="botao assistente__enviar" disabled={!configurado || perguntar.isPending || texto.trim().length < 3}>
            Enviar
          </button>
        </div>
      </form>
    </section>
  )
}
