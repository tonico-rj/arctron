import { useEffect, useRef, useState } from 'react'
import { usePerguntarAssistente, useSituacaoAssistente } from '../api/assistente'
import { FormularioPergunta } from '../componentes/FormularioPergunta'
import { MensagemConversa, type Mensagem } from '../componentes/MensagemConversa'
import { SugestoesPerguntas } from '../componentes/SugestoesPerguntas'
import './Assistente.css'
import { SUGESTOES } from './sugestoesAssistente'

/** Mensagens anteriores enviadas como contexto (a API aceita até 20) */
const MENSAGENS_DE_CONTEXTO = 10
const CHAVE_SESSAO = 'arctron:conversa-assistente'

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
          <SugestoesPerguntas sugestoes={SUGESTOES} aoEscolher={enviar} desabilitado={!configurado || perguntar.isPending} />
        )}

        {mensagens.map((mensagem, i) => (
          <MensagemConversa key={i} mensagem={mensagem} />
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

      <FormularioPergunta
        texto={texto}
        aoMudar={setTexto}
        aoEnviar={enviar}
        desabilitado={!configurado}
        enviando={perguntar.isPending}
      />
    </section>
  )
}
