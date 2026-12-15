import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis, type TooltipContentProps } from 'recharts'
import type { Indicadores } from '../api/tipos'
import {
  formatarDesconto,
  formatarInteiro,
  formatarMesCurto,
  formatarMesExtenso,
  formatarMoeda,
  formatarMoedaCompacta,
  temDesconto,
} from '../formatacao'

type Mes = Indicadores['por_mes'][number]

interface Ponto {
  mes: string
  pago: number
  desconto: number
  original: Mes
}

/**
 * Barras empilhadas por mês: valor pago embaixo e desconto em cima, de modo
 * que a altura total é o valor bruto. Um eixo só; o detalhe aparece ao passar
 * o mouse (ou no modo tabela).
 */
export function GraficoEvolucaoMensal({ meses }: { meses: Indicadores['por_mes'] }) {
  const pontos: Ponto[] = meses.map((mes) => ({
    mes: mes.mes,
    pago: Number(mes.soma_valor_final),
    desconto: Number(mes.soma_valor_desconto),
    original: mes,
  }))

  return (
    <>
      <ul className="legenda" aria-label="Legenda">
        <li>
          <span className="legenda__amostra" style={{ background: 'var(--serie-1)' }} />
          Valor pago
        </li>
        <li>
          <span className="legenda__amostra" style={{ background: 'var(--serie-desconto)' }} />
          Desconto
        </li>
      </ul>
      <div style={{ width: '100%', height: 280 }}>
        <ResponsiveContainer>
          <BarChart data={pontos} margin={{ top: 8, right: 16, bottom: 0, left: 0 }} barCategoryGap="30%" accessibilityLayer>
            <CartesianGrid vertical={false} stroke="var(--grade)" />
            <XAxis
              dataKey="mes"
              tickFormatter={formatarMesCurto}
              tick={{ fill: 'var(--texto-secundario)', fontSize: 12 }}
              axisLine={{ stroke: 'var(--eixo)' }}
              tickLine={false}
            />
            <YAxis
              tickFormatter={formatarMoedaCompacta}
              tick={{ fill: 'var(--texto-secundario)', fontSize: 12 }}
              axisLine={false}
              tickLine={false}
              width={80}
            />
            <Tooltip content={DicaMes} cursor={{ fill: 'var(--realce)' }} isAnimationActive={false} />
            {/* Contorno na cor da superfície = 2px de respiro entre os segmentos */}
            <Bar dataKey="pago" name="Valor pago" stackId="mes" fill="var(--serie-1)" stroke="var(--superficie)" strokeWidth={2} isAnimationActive={false} />
            <Bar dataKey="desconto" name="Desconto" stackId="mes" fill="var(--serie-desconto)" stroke="var(--superficie)" strokeWidth={2} radius={[4, 4, 0, 0]} isAnimationActive={false} />
          </BarChart>
        </ResponsiveContainer>
      </div>
    </>
  )
}

function DicaMes({ active, payload }: TooltipContentProps) {
  if (!active || !payload?.length) return null
  const mes = (payload[0].payload as Ponto).original

  return (
    <div className="dica-grafico">
      <strong>{formatarMoeda(mes.soma_valor_final)}</strong>
      <span className="texto-secundario">Valor pago · {formatarMesExtenso(mes.mes)}</span>
      <span>
        {formatarInteiro(mes.quantidade_compras)} {mes.quantidade_compras === 1 ? 'compra' : 'compras'}
      </span>
      <span>
        <span className="texto-secundario">Bruto: </span>
        {formatarMoeda(mes.soma_valor_total)}
      </span>
      <span>
        <span className="texto-secundario">Descontos: </span>
        <span className={temDesconto(mes.soma_valor_desconto) ? 'desconto' : undefined}>
          {formatarDesconto(mes.soma_valor_desconto)}
        </span>
      </span>
    </div>
  )
}

/** A mesma informação do gráfico, em tabela */
export function TabelaEvolucaoMensal({ meses }: { meses: Indicadores['por_mes'] }) {
  return (
    <table className="tabela-simples">
      <thead>
        <tr>
          <th>Mês</th>
          <th className="numero">Compras</th>
          <th className="numero">Bruto</th>
          <th className="numero">Descontos</th>
          <th className="numero">Valor pago</th>
        </tr>
      </thead>
      <tbody>
        {meses.map((mes) => (
          <tr key={mes.mes}>
            <td>{formatarMesExtenso(mes.mes)}</td>
            <td className="numero">{formatarInteiro(mes.quantidade_compras)}</td>
            <td className="numero">{formatarMoeda(mes.soma_valor_total)}</td>
            <td className={`numero${temDesconto(mes.soma_valor_desconto) ? ' desconto' : ''}`}>
              {formatarDesconto(mes.soma_valor_desconto)}
            </td>
            <td className="numero">{formatarMoeda(mes.soma_valor_final)}</td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}
