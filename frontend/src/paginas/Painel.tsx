import { useIndicadores } from '../api/consultas'
import { CartaoGrafico } from '../componentes/CartaoGrafico'
import { CartoesIndicadores } from '../componentes/CartoesIndicadores'
import { GraficoEvolucaoMensal, TabelaEvolucaoMensal } from '../componentes/GraficoEvolucaoMensal'
import { EstadoCarregamento } from '../componentes/EstadoCarregamento'
import { VendasPorEstado } from '../componentes/mapa/VendasPorEstado'
import { RankingBarras, type ItemRanking } from '../componentes/RankingBarras'
import { useFiltros } from '../filtros/useFiltros'
import { rankingClientes, rankingProdutos } from './rankings'
import './Painel.css'

export function Painel() {
  const { filtros } = useFiltros()
  const consulta = useIndicadores(filtros)

  if (!consulta.data) {
    return <EstadoCarregamento erro={consulta.error} aoTentarNovamente={() => consulta.refetch()} />
  }

  const indicadores = consulta.data
  const semCompras = indicadores.compras.quantidade === 0

  return (
    // Enquanto um novo filtro carrega, os dados anteriores ficam esmaecidos
    <div className={`painel${consulta.isPlaceholderData ? ' atualizando' : ''}`} aria-busy={consulta.isFetching}>
      <CartoesIndicadores indicadores={indicadores} />

      <CartaoGrafico
        titulo="Valor pago por mês"
        subtitulo="Soma do valor pago (já com descontos) das compras de cada mês"
        vazio={semCompras}
        tabela={<TabelaEvolucaoMensal meses={indicadores.por_mes} />}
      >
        <GraficoEvolucaoMensal meses={indicadores.por_mes} />
      </CartaoGrafico>

      <div className="painel__grade">
        <CartaoGrafico
          titulo="Clientes que mais compraram"
          subtitulo="Pelo valor pago · 10 maiores"
          vazio={semCompras}
          tabela={<TabelaRanking itens={rankingClientes(indicadores)} cabecalho="Cliente" medida="Valor pago" />}
        >
          <RankingBarras itens={rankingClientes(indicadores)} medida="valor pago" />
        </CartaoGrafico>

        <CartaoGrafico
          titulo="Produtos mais vendidos"
          subtitulo="Pelo valor vendido (sem rateio de descontos) · 10 maiores"
          vazio={semCompras}
          tabela={<TabelaRanking itens={rankingProdutos(indicadores)} cabecalho="Produto" medida="Valor vendido" />}
        >
          <RankingBarras itens={rankingProdutos(indicadores)} medida="valor vendido" />
        </CartaoGrafico>

      </div>

      <section className="cartao-grafico">
        <header className="cartao-grafico__cabecalho">
          <div>
            <h2 className="cartao-grafico__titulo">Vendas por estado</h2>
            <p className="cartao-grafico__subtitulo">
              Valor pago por estado do cliente · clique em um estado ou linha para destacá-lo
            </p>
          </div>
        </header>
        {semCompras ? (
          <p className="cartao-grafico__vazio">Nenhuma compra no filtro selecionado.</p>
        ) : (
          <VendasPorEstado porUf={indicadores.por_uf} totalValorPago={indicadores.compras.soma_valor_final} />
        )}
      </section>
    </div>
  )
}

function TabelaRanking(props: { itens: ItemRanking[]; cabecalho: string; medida: string }) {
  const colunasExtras = props.itens[0]?.detalhes?.map(([rotulo]) => rotulo) ?? []

  return (
    <table className="tabela-simples">
      <thead>
        <tr>
          <th>{props.cabecalho}</th>
          <th className="numero">{props.medida}</th>
          {colunasExtras.map((coluna) => (
            <th key={coluna} className="numero">
              {coluna}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {props.itens.map((item) => (
          <tr key={item.chave}>
            <td>
              {item.rotulo}
              {item.complemento && <div className="texto-secundario">{item.complemento}</div>}
            </td>
            <td className="numero">{item.valorFormatado}</td>
            {item.detalhes?.map(([rotulo, valor]) => (
              <td key={rotulo} className="numero">
                {valor}
              </td>
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  )
}
