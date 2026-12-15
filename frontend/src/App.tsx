import { NavLink, Route, Routes, useLocation } from 'react-router'
import { StatusApi } from './componentes/StatusApi'
import { BarraFiltros } from './filtros/BarraFiltros'
import { Assistente } from './paginas/Assistente'
import { Clientes } from './paginas/Clientes'
import { Compras } from './paginas/Compras'
import { Painel } from './paginas/Painel'
import './App.css'

function App() {
  // As abas carregam os filtros atuais (?periodo=...&uf=...) para a outra página
  const { pathname, search } = useLocation()
  const filtrosDaUrl = new URLSearchParams(search)
  filtrosDaUrl.delete('pagina')
  const consulta = filtrosDaUrl.size > 0 ? `?${filtrosDaUrl}` : ''

  return (
    <div className="aplicacao">
      <header className="topo">
        <div className="topo__marca">
          <h1>Arctron</h1>
          <span className="texto-secundario">Painel de compras</span>
        </div>
        <nav className="abas" aria-label="Seções">
          <NavLink to={`/${consulta}`} end>
            Painel
          </NavLink>
          <NavLink to={`/compras${consulta}`}>Compras</NavLink>
          <NavLink to={`/clientes${consulta}`}>Clientes</NavLink>
          <NavLink to={`/assistente${consulta}`}>Assistente</NavLink>
        </nav>
        <StatusApi />
      </header>

      <main className="conteudo">
        {/* Na aba Clientes o período e os filtros de compra não se aplicam;
            o assistente escolhe os próprios filtros a partir da pergunta */}
        {pathname !== '/assistente' && <BarraFiltros apenasClientes={pathname === '/clientes'} />}
        <Routes>
          <Route path="/" element={<Painel />} />
          <Route path="/compras" element={<Compras />} />
          <Route path="/clientes" element={<Clientes />} />
          <Route path="/assistente" element={<Assistente />} />
          <Route path="*" element={<p>Página não encontrada.</p>} />
        </Routes>
      </main>
    </div>
  )
}

export default App
