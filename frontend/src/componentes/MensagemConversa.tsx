import type { MensagemAssistente, RespostaAssistente } from '../api/tipos'
import { TextoFormatado } from './TextoFormatado'

/** Nome legível de cada consulta que a IA pode fazer */
const NOMES_FERRAMENTAS: Record<string, string> = {
  consultar_indicadores: 'indicadores',
  buscar_compras: 'busca de compras',
  clientes_sem_comprar: 'clientes sem comprar',
}

export interface Mensagem extends MensagemAssistente {
  ferramentas?: RespostaAssistente['ferramentas_usadas']
}

/**
 * Uma mensagem da conversa com o assistente. A pergunta é texto puro; a
 * resposta da IA passa pelo TextoFormatado, que nunca interpreta HTML.
 */
export function MensagemConversa({ mensagem }: { mensagem: Mensagem }) {
  const consultas = [...new Set((mensagem.ferramentas ?? []).map((f) => NOMES_FERRAMENTAS[f.nome] ?? f.nome))]

  return (
    <article className={`assistente__mensagem assistente__mensagem--${mensagem.papel}`}>
      <h3 className="visualmente-oculto">{mensagem.papel === 'usuario' ? 'Você' : 'Assistente'}</h3>
      {mensagem.papel === 'usuario' ? <p>{mensagem.texto}</p> : <TextoFormatado texto={mensagem.texto} />}
      {consultas.length > 0 && <p className="assistente__fontes">Consultou: {consultas.join(', ')}</p>}
    </article>
  )
}
