import { useState } from 'react'
import { useClientesInativos } from '../api/consultas'
import type { FaixaInatividade } from '../api/tipos'
import { formatarData, formatarInteiro, formatarMoeda, formatarPercentual } from '../formatacao'
import { EstadoCarregamento } from './EstadoCarregamento'
import './ClientesInativos.css'

/** Cor de status por faixa, do verde (comprou há pouco) ao vermelho (há mais de 90 dias) */
const COR_DA_FAIXA: Record<FaixaInatividade, string> = {
  ate_30: 'var(--status-bom)',
  de_31_a_60: 'var(--status-atencao)',
  de_61_a_90: 'var(--status-serio)',
  mais_de_90: 'var(--status-critico)',
}

const plural = (quantidade: number, singular: string, plural: string) =>
  `${formatarInteiro(quantidade)} ${quantidade === 1 ? singular : plural}`

/**
 * Clientes por dias desde a última compra: uma barra dividida nas quatro
 * faixas e a lista de clientes, filtrável pela faixa. Valem a busca e o
 * estado; o período não (ver docs/decisoes/013).
 */
export function ClientesInativos({ uf, busca }: { uf: string; busca: string }) {
  const [faixa, setFaixa] = useState<FaixaInatividade | null>(null)
  const [pagina, setPagina] = useState(1)
  const consulta = useClientesInativos(uf, busca, faixa, pagina)

  // Ao trocar os filtros, volta para o início da lista
  const chaveFiltros = `${uf}|${busca}`
  const [filtrosAnteriores, setFiltrosAnteriores] = useState(chaveFiltros)
  if (chaveFiltros !== filtrosAnteriores) {
    setFiltrosAnteriores(chaveFiltros)
    setPagina(1)
  }

  function escolherFaixa(nova: FaixaInatividade | null) {
    setFaixa(nova)
    setPagina(1)
  }

  const resposta = consulta.data
  const faixas = resposta?.data.faixas ?? []
  const totalClientes = faixas.reduce((soma, item) => soma + item.quantidade_clientes, 0)
  const percentualDe = (quantidade: number) => formatarPercentual(totalClientes ? (quantidade * 100) / totalClientes : 0)

  return (
    <section className="cartao-grafico" aria-labelledby="titulo-clientes-inativos">
      <header className="cartao-grafico__cabecalho">
        <div>
          <h2 className="cartao-grafico__titulo" id="titulo-clientes-inativos">
            Clientes sem comprar
          </h2>
          <p className="cartao-grafico__subtitulo">
            Dias desde a última compra
            {resposta && ` até ${formatarData(resposta.data.referencia)}`}, considerando todas as compras do
            cliente
          </p>
        </div>
      </header>

      {!resposta ? (
        <EstadoCarregamento erro={consulta.error} aoTentarNovamente={() => consulta.refetch()} />
      ) : totalClientes === 0 ? (
        <p className="cartao-grafico__vazio">Nenhum cliente com compras no filtro selecionado.</p>
      ) : (
        <div className={`inativos${consulta.isPlaceholderData ? ' atualizando' : ''}`}>
          {/* Barra só para leitura visual; os botões abaixo trazem os mesmos números */}
          <div className="inativos__barra" aria-hidden="true">
            {faixas
              .filter((item) => item.quantidade_clientes > 0)
              .map((item) => (
                <div
                  key={item.faixa}
                  className={`inativos__segmento${faixa && faixa !== item.faixa ? ' inativos__segmento--apagado' : ''}`}
                  style={{ flexGrow: item.quantidade_clientes, background: COR_DA_FAIXA[item.faixa] }}
                  title={`${item.rotulo}: ${plural(item.quantidade_clientes, 'cliente', 'clientes')}`}
                  onClick={() => escolherFaixa(faixa === item.faixa ? null : item.faixa)}
                />
              ))}
          </div>

          <div className="inativos__faixas" role="group" aria-label="Filtrar clientes pela faixa de dias">
            <button type="button" className="inativos__faixa" aria-pressed={faixa === null} onClick={() => escolherFaixa(null)}>
              <span className="inativos__rotulo">Todos</span>
              <span className="inativos__quantidade">{plural(totalClientes, 'cliente', 'clientes')}</span>
            </button>
            {faixas.map((item) => (
              <button
                key={item.faixa}
                type="button"
                className="inativos__faixa"
                aria-pressed={faixa === item.faixa}
                onClick={() => escolherFaixa(faixa === item.faixa ? null : item.faixa)}
              >
                <span className="inativos__rotulo">
                  <span className="legenda__amostra" style={{ background: COR_DA_FAIXA[item.faixa] }} />
                  {item.rotulo}
                </span>
                <span className="inativos__quantidade">{plural(item.quantidade_clientes, 'cliente', 'clientes')}</span>
                <span className="inativos__detalhe">
                  {percentualDe(item.quantidade_clientes)} · {formatarMoeda(item.soma_valor_final)} já pagos
                </span>
              </button>
            ))}
          </div>

          {resposta.data.clientes.length === 0 ? (
            <p className="cartao-grafico__vazio">Nenhum cliente nesta faixa.</p>
          ) : (
            <div className="inativos__tabela">
              <table className="tabela-simples">
                <caption className="visualmente-oculto">Clientes, de quem está há mais tempo sem comprar</caption>
                <thead>
                  <tr>
                    <th>Cliente</th>
                    <th>Última compra</th>
                    <th className="numero">Dias sem comprar</th>
                    <th className="numero">Compras</th>
                    <th className="numero">Valor pago (total)</th>
                  </tr>
                </thead>
                <tbody>
                  {resposta.data.clientes.map((linha) => (
                    <tr key={linha.cliente.id}>
                      <td>
                        {linha.cliente.nome}
                        <span className="inativos__local">
                          {[linha.cliente.cidade, linha.cliente.uf].filter(Boolean).join('/') || linha.cliente.email}
                        </span>
                      </td>
                      <td>{formatarData(linha.ultima_compra)}</td>
                      <td className="numero">
                        <span className="legenda__amostra" style={{ background: COR_DA_FAIXA[linha.faixa] }} />{' '}
                        {formatarInteiro(linha.dias_sem_comprar)}
                      </td>
                      <td className="numero">{formatarInteiro(linha.quantidade_compras)}</td>
                      <td className="numero">{formatarMoeda(linha.soma_valor_final)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {resposta.meta.last_page > 1 && (
            <nav className="paginacao" aria-label="Paginação dos clientes sem comprar">
              <button type="button" className="botao" disabled={pagina <= 1} onClick={() => setPagina(pagina - 1)}>
                Anterior
              </button>
              <span>
                Página {resposta.meta.current_page} de {resposta.meta.last_page}
              </span>
              <button
                type="button"
                className="botao"
                disabled={pagina >= resposta.meta.last_page}
                onClick={() => setPagina(pagina + 1)}
              >
                Próxima
              </button>
            </nav>
          )}
        </div>
      )}
    </section>
  )
}
