import { useIndicadores } from '../api/consultas'
import { CartaoGrafico } from '../componentes/CartaoGrafico'
import { CartaoRanking } from '../componentes/CartaoRanking'
import { CartoesIndicadores } from '../componentes/CartoesIndicadores'
import { ClientesInativos } from '../componentes/ClientesInativos'
import { GraficoEvolucaoMensal, TabelaEvolucaoMensal } from '../componentes/GraficoEvolucaoMensal'
import { EstadoCarregamento } from '../componentes/EstadoCarregamento'
import { VendasPorEstado } from '../componentes/mapa/VendasPorEstado'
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
        titulo="Valor por mês"
        subtitulo="Valor pago e descontos de cada mês · a altura da barra é o valor bruto"
        vazio={semCompras}
        tabela={<TabelaEvolucaoMensal meses={indicadores.por_mes} />}
      >
        <GraficoEvolucaoMensal meses={indicadores.por_mes} />
      </CartaoGrafico>

      <div className="painel__grade">
        <CartaoRanking
          titulo="Clientes que mais compraram"
          subtitulo="Pelo valor pago"
          itens={rankingClientes(indicadores)}
          cabecalho="Cliente"
          medida="Valor pago"
        />

        <CartaoRanking
          titulo="Produtos mais vendidos"
          subtitulo="Pelo valor vendido (sem rateio de descontos)"
          itens={rankingProdutos(indicadores)}
          cabecalho="Produto"
          medida="Valor vendido"
        />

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

      <ClientesInativos uf={filtros.uf} />
    </div>
  )
}
