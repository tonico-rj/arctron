import { ClientesInativos } from '../componentes/ClientesInativos'
import { useFiltros } from '../filtros/useFiltros'

/** Aba de clientes: há quanto tempo cada cliente não compra */
export function Clientes() {
  const { filtros } = useFiltros()

  return <ClientesInativos uf={filtros.uf} busca={filtros.busca} />
}
