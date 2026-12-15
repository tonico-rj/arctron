import { useEffect, useId, useState } from 'react'
import {
  CAMPOS_DE_TEXTO,
  contarFiltrosAvancados,
  FILTROS_VAZIOS,
  filtrosParaUrl,
  PERIODOS,
  type Filtros,
  type PeriodoId,
} from './filtros'
import { useFiltros, useValorAtrasado } from './useFiltros'
import './BarraFiltros.css'

const UFS = [
  'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
  'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
]

type CampoTexto = (typeof CAMPOS_DE_TEXTO)[number]
type Rascunho = Pick<Filtros, CampoTexto>

function extrairRascunho(filtros: Filtros): Rascunho {
  return Object.fromEntries(CAMPOS_DE_TEXTO.map((campo) => [campo, filtros[campo]])) as Rascunho
}

/**
 * Uma única linha de filtros acima de todo o conteúdo: o que for escolhido
 * vale para os indicadores, os gráficos e a listagem de compras. Com
 * `apenasClientes`, mostra só o que se aplica a clientes (estado e busca).
 */
export function BarraFiltros({ apenasClientes = false }: { apenasClientes?: boolean }) {
  const { filtros, alterar, limpar } = useFiltros()
  const [mostrarAvancados, setMostrarAvancados] = useState(contarFiltrosAvancados(filtros) > 0)

  // Campos de texto: o usuário digita no rascunho e a busca só é disparada
  // quando ele para de digitar (evita uma requisição por tecla)
  const [rascunho, setRascunho] = useState<Rascunho>(() => extrairRascunho(filtros))
  const rascunhoAtrasado = useValorAtrasado(rascunho)

  useEffect(() => {
    const mudou = CAMPOS_DE_TEXTO.some((campo) => rascunhoAtrasado[campo] !== filtros[campo])
    if (mudou) alterar(rascunhoAtrasado)
    // filtros fica de fora de propósito: só reagimos ao que o usuário digitou
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [rascunhoAtrasado, alterar])

  const editar = (campo: CampoTexto, valor: string) => setRascunho((atual) => ({ ...atual, [campo]: valor }))

  const temFiltros = filtrosParaUrl({ ...filtros, ...rascunho }).size > 0
  const quantidadeAvancados = contarFiltrosAvancados({ ...filtros, ...rascunho })
  const id = useId()

  function limparTudo() {
    setRascunho(extrairRascunho(FILTROS_VAZIOS))
    limpar()
  }

  return (
    <section className="barra-filtros" aria-label="Filtros">
      <div className="barra-filtros__linha">
        {!apenasClientes && (
          <label className="campo">
            <span className="campo__rotulo">Período</span>
            <select
              value={filtros.periodo}
              onChange={(e) => alterar({ periodo: e.target.value as PeriodoId })}
            >
              {PERIODOS.map((periodo) => (
                <option key={periodo.id} value={periodo.id}>
                  {periodo.rotulo}
                </option>
              ))}
            </select>
          </label>
        )}

        {!apenasClientes && filtros.periodo === 'personalizado' && (
          <>
            <label className="campo">
              <span className="campo__rotulo">De</span>
              <input
                type="date"
                value={filtros.data_inicio}
                max={filtros.data_fim || undefined}
                onChange={(e) => alterar({ data_inicio: e.target.value })}
              />
            </label>
            <label className="campo">
              <span className="campo__rotulo">Até</span>
              <input
                type="date"
                value={filtros.data_fim}
                min={filtros.data_inicio || undefined}
                onChange={(e) => alterar({ data_fim: e.target.value })}
              />
            </label>
          </>
        )}

        <label className="campo">
          <span className="campo__rotulo">Estado</span>
          <select value={filtros.uf} onChange={(e) => alterar({ uf: e.target.value })}>
            <option value="">Todos</option>
            {UFS.map((uf) => (
              <option key={uf} value={uf}>
                {uf}
              </option>
            ))}
          </select>
        </label>

        <label className="campo campo--largo">
          <span className="campo__rotulo">Busca</span>
          <input
            type="search"
            placeholder={apenasClientes ? 'Nome, e-mail ou CPF do cliente' : 'Código, nome, e-mail ou CPF'}
            value={rascunho.busca}
            onChange={(e) => editar('busca', e.target.value)}
          />
        </label>

        {!apenasClientes && (
          <button
            type="button"
            className="botao"
            aria-expanded={mostrarAvancados}
            aria-controls={`${id}-avancados`}
            onClick={() => setMostrarAvancados((atual) => !atual)}
          >
            Mais filtros{quantidadeAvancados > 0 ? ` (${quantidadeAvancados})` : ''}
          </button>
        )}

        {temFiltros && (
          <button type="button" className="botao botao--discreto" onClick={limparTudo}>
            Limpar filtros
          </button>
        )}
      </div>

      {!apenasClientes && mostrarAvancados && (
        <div className="barra-filtros__linha barra-filtros__avancados" id={`${id}-avancados`}>
          <CampoTextoFiltro rotulo="Código" valor={rascunho.codigo_referencia} aoEditar={(v) => editar('codigo_referencia', v)} />
          <CampoTextoFiltro rotulo="Nome do cliente" valor={rascunho.cliente_nome} aoEditar={(v) => editar('cliente_nome', v)} />
          <CampoTextoFiltro rotulo="E-mail do cliente" valor={rascunho.cliente_email} aoEditar={(v) => editar('cliente_email', v)} />
          <CampoTextoFiltro rotulo="CPF" valor={rascunho.cliente_cpf} aoEditar={(v) => editar('cliente_cpf', v)} />
          <CampoTextoFiltro rotulo="Valor mínimo (R$)" valor={rascunho.valor_minimo} aoEditar={(v) => editar('valor_minimo', v)} numerico />
          <CampoTextoFiltro rotulo="Valor máximo (R$)" valor={rascunho.valor_maximo} aoEditar={(v) => editar('valor_maximo', v)} numerico />
        </div>
      )}
    </section>
  )
}

function CampoTextoFiltro(props: { rotulo: string; valor: string; aoEditar: (valor: string) => void; numerico?: boolean }) {
  return (
    <label className="campo">
      <span className="campo__rotulo">{props.rotulo}</span>
      <input
        type={props.numerico ? 'number' : 'text'}
        min={props.numerico ? 0 : undefined}
        step={props.numerico ? '0.01' : undefined}
        inputMode={props.numerico ? 'decimal' : undefined}
        value={props.valor}
        onChange={(e) => props.aoEditar(e.target.value)}
      />
    </label>
  )
}
