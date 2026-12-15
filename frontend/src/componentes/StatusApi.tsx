import { useSaude } from '../api/saude'

const NOMES: Record<string, string> = { banco: 'Banco de dados', fila: 'Fila de mensagens' }

/**
 * Indicador discreto no cabeçalho. Usa ícone + texto (nunca só a cor)
 * para comunicar o estado.
 */
export function StatusApi() {
  const { data, error, isPending } = useSaude()

  if (isPending) return <span className="status-api texto-secundario">Verificando API…</span>

  const falhas = data ? Object.entries(data.servicos).filter(([, servico]) => !servico.ok) : []
  const ok = !error && data?.status === 'ok'
  const detalhe = error
    ? 'A API não respondeu'
    : falhas.map(([nome, servico]) => `${NOMES[nome] ?? nome}: ${servico.mensagem}`).join('; ')

  return (
    <span className={`status-api ${ok ? 'status-api--ok' : 'status-api--falha'}`} title={detalhe || undefined} role="status">
      <span aria-hidden="true">{ok ? '✓' : '⚠'}</span> {ok ? 'API conectada' : 'API com problemas'}
    </span>
  )
}
