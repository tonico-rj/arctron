import { expect, test } from '@playwright/test'
import { PREFIXO } from '../apoio/banco'
import { lerToken } from '../apoio/token'

const URL_API = process.env.URL_API ?? 'http://nginx'

/** CPF válido e aleatório: cada execução usa um cliente novo */
function gerarCpf(): string {
  const digitos = Array.from({ length: 9 }, () => Math.floor(Math.random() * 10))
  for (const tamanho of [9, 10]) {
    const soma = digitos.slice(0, tamanho).reduce((total, digito, i) => total + digito * (tamanho + 1 - i), 0)
    const resto = (soma * 10) % 11
    digitos.push(resto === 10 ? 0 : resto)
  }
  return digitos.join('')
}

const codigo = `${PREFIXO}${Date.now()}`
const compra = {
  codigo_referencia: codigo,
  valor_total: 250.0,
  valor_desconto: 20.0,
  data_compra: new Date().toISOString(),
  cliente: {
    nome: `${PREFIXO}Maria Teste`,
    email: 'maria.teste@exemplo.com',
    cpf: gerarCpf(),
    cidade: 'Niterói',
    uf: 'RJ',
  },
  produtos: [
    { nome: `${PREFIXO}Camiseta`, quantidade: 2, valor_unitario: 50.0 },
    { nome: `${PREFIXO}Boné`, quantidade: 1, valor_unitario: 150.0 },
  ],
}

// O fluxo principal do desafio, do envio à tela: os testes dependem da compra
// registrada no primeiro e rodam em sequência
test.describe.configure({ mode: 'serial' })

test('registra a compra pela API e não duplica no reenvio', async ({ request }) => {
  const cabecalhos = { Authorization: `Bearer ${lerToken()}`, Accept: 'application/json' }

  const primeira = await request.post(`${URL_API}/api/compras`, { headers: cabecalhos, data: compra })
  expect(primeira.status()).toBe(201)
  expect((await primeira.json()).data.valor_final).toBe('230.00')

  const reenvio = await request.post(`${URL_API}/api/compras`, { headers: cabecalhos, data: compra })
  expect(reenvio.status()).toBe(200)
  expect((await reenvio.json()).duplicada).toBe(true)
})

test('a compra aparece na listagem, com o desconto negativo, e abre o detalhe', async ({ page }) => {
  await page.goto(`/compras?busca=${codigo}`)

  const linha = page.getByRole('row', { name: new RegExp(codigo) })
  await expect(linha).toContainText(`${PREFIXO}Maria Teste`)
  await expect(linha).toContainText(/-R\$\s20,00/)
  await expect(linha).toContainText(/R\$\s230,00/)
  await expect(page.getByText('1–1 de 1')).toBeVisible()

  await linha.getByRole('button', { name: codigo }).click()
  const detalhe = page.getByRole('dialog', { name: `Compra ${codigo}` })
  await expect(detalhe).toContainText(`${PREFIXO}Camiseta`)
  await expect(detalhe).toContainText(`${PREFIXO}Boné`)
})

test('o painel soma a compra nos indicadores e nos rankings', async ({ page }) => {
  await page.goto(`/?busca=${codigo}`)

  await expect(page.getByRole('region', { name: 'Valor pago' })).toContainText(/R\$\s230,00/)
  await expect(page.getByRole('region', { name: 'Descontos' })).toContainText(/-R\$\s20,00/)

  const ranking = page.locator('section', { has: page.getByRole('heading', { name: 'Clientes que mais compraram' }) })
  await expect(ranking).toContainText(`${PREFIXO}Maria Teste`)
})
