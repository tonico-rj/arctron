import { useEffect, useState } from 'react'
import { buscarSaude, type RespostaSaude } from './servicos/saude'
import './App.css'

const NOMES_SERVICOS: Record<string, string> = {
  banco: 'Banco de dados (MySQL)',
  fila: 'Fila de mensagens (RabbitMQ)',
}

function App() {
  const [saude, setSaude] = useState<RespostaSaude | null>(null)
  const [erro, setErro] = useState<string | null>(null)
  const [carregando, setCarregando] = useState(true)
  // Incrementar este número dispara uma nova verificação (ver useEffect)
  const [tentativa, setTentativa] = useState(0)

  function verificar() {
    setCarregando(true)
    setTentativa((atual) => atual + 1)
  }

  useEffect(() => {
    // Ignora respostas de verificações antigas, caso o usuário clique
    // várias vezes antes de a anterior terminar.
    let ativa = true

    buscarSaude()
      .then((resposta) => {
        if (!ativa) return
        setSaude(resposta)
        setErro(null)
      })
      .catch((e: unknown) => {
        if (!ativa) return
        setSaude(null)
        setErro(e instanceof Error ? e.message : 'Não foi possível contatar a API')
      })
      .finally(() => {
        if (ativa) setCarregando(false)
      })

    return () => {
      ativa = false
    }
  }, [tentativa])

  return (
    <main className="pagina">
      <h1>Arctron — Status do ambiente</h1>

      <section className="cartao">
        <div className="linha">
          <span>Frontend (React)</span>
          <span className="selo ok">Conectado</span>
        </div>
        <div className="linha">
          <span>API (Laravel)</span>
          <span className={`selo ${erro ? 'falha' : 'ok'}`}>
            {carregando ? 'Verificando…' : erro ? 'Indisponível' : 'Conectado'}
          </span>
        </div>

        {saude &&
          Object.entries(saude.servicos).map(([chave, servico]) => (
            <div className="linha" key={chave}>
              <span>{NOMES_SERVICOS[chave] ?? chave}</span>
              <span className={`selo ${servico.ok ? 'ok' : 'falha'}`} title={servico.mensagem}>
                {servico.ok ? 'Conectado' : servico.mensagem}
              </span>
            </div>
          ))}

        {erro && <p className="erro">{erro}</p>}
      </section>

      <button onClick={verificar} disabled={carregando}>
        Verificar novamente
      </button>
    </main>
  )
}

export default App
