import { mkdirSync } from 'node:fs'
import type { Server } from 'node:net'
import { expect, test, type Page, type TestInfo } from '@playwright/test'
import { conectar } from '../apoio/banco'
import { encaminharLoja, lojaNoAr, URL_LOJA } from '../apoio/loja'

/**
 * Jornada completa, como na apresentação: uma venda feita na loja WooCommerce
 * chega ao painel pelo webhook e pela fila, aparece em Clientes e em Compras e
 * o assistente de IA a reconhece como a última venda. Cada passo salva uma
 * captura de tela em e2e/capturas e no relatório.
 *
 * Roda só quando a loja está no ar (perfil "woocommerce"); o passo da IA, só
 * quando a chave do Gemini está configurada. No fim, a compra é apagada do
 * painel para não misturar com os dados de demonstração.
 */
const URL_API = process.env.URL_API ?? 'http://nginx'
const PASTA_CAPTURAS = 'capturas'
const CLIENTE = { email: 'ana.ribeiro@exemplo.com', senha: 'arctron123', nome: 'Ana Ribeiro' }

let encaminhamento: Server | undefined
let codigo = ''

async function capturar(pagina: Page, info: TestInfo, nome: string) {
  const caminho = `${PASTA_CAPTURAS}/${nome}.png`
  await pagina.screenshot({ path: caminho, fullPage: true })
  await info.attach(nome, { path: caminho, contentType: 'image/png' })
}

// Sem limite por ação, um seletor errado só falharia no fim dos 4 minutos do teste
test.use({ actionTimeout: 20_000 })

test.beforeAll(async () => {
  test.skip(!(await lojaNoAr()), 'Loja fora do ar: suba com "docker compose --profile woocommerce up -d"')
  mkdirSync(PASTA_CAPTURAS, { recursive: true })
  encaminhamento = encaminharLoja()
})

test.afterAll(async () => {
  encaminhamento?.close()
  if (!codigo) return

  const banco = await conectar()
  try {
    await banco.execute('DELETE FROM compras WHERE codigo_referencia = ?', [codigo])
    await banco.execute("DELETE FROM cache WHERE `key` LIKE '%indicadores:%'")
  } finally {
    await banco.end()
  }
})

test('venda na loja chega ao painel, a Clientes, a Compras e ao assistente', async ({ page, request }, info) => {
  test.setTimeout(240_000)

  await test.step('loja: entra na conta e compra com cupom', async () => {
    await page.goto(`${URL_LOJA}/minha-conta/`)
    await page.fill('#username', CLIENTE.email)
    await page.fill('#password', CLIENTE.senha)
    await page.click('button[name="login"]')
    await expect(page.locator('.woocommerce-MyAccount-content')).toBeVisible()

    await page.goto(`${URL_LOJA}/loja/`)
    // O contador do carrinho muda antes de a loja gravar o item: espera a
    // resposta do servidor, senão o checkout abre com o carrinho vazio
    const itemGravado = page.waitForResponse(
      (resposta) => resposta.url().includes('/wc/store') && resposta.request().method() === 'POST' && resposta.ok(),
    )
    await page.getByRole('button', { name: /Adicione ao carrinho: .Camiseta Básica Azul/ }).click()
    await itemGravado
    await page.goto(`${URL_LOJA}/finalizar-compra/`)
    await expect(page.getByRole('button', { name: 'Finalizar pedido' })).toBeVisible()
    await page.getByRole('button', { name: /adicionar cupo/i }).click()
    await page.getByRole('textbox', { name: 'Digite o código' }).fill('ARCTRON10')
    await page.getByRole('button', { name: 'Aplicar' }).click()
    await expect(page.locator('.wc-block-components-totals-discount')).toBeVisible()
    await capturar(page, info, '01-loja-checkout')

    await page.getByRole('button', { name: 'Finalizar pedido' }).click()
    await page.waitForURL(/pedido-recebido|order-received/, { timeout: 60_000 })
    const numero = page.url().match(/(?:pedido-recebido|order-received)\/(\d+)/)?.[1]
    expect(numero, 'número do pedido na URL').toBeTruthy()
    codigo = `WC-${numero}`
    await capturar(page, info, '02-loja-pedido-recebido')
  })

  await test.step('API: o webhook e a fila registram a compra', async () => {
    await expect
      .poll(
        async () => {
          const resposta = await request.get(`${URL_API}/api/compras`, { params: { busca: codigo } })
          const corpo = await resposta.json()
          return corpo.data.map((compra: { codigo_referencia: string }) => compra.codigo_referencia)
        },
        { timeout: 90_000, intervals: [2_000] },
      )
      .toContain(codigo)
  })

  await test.step('painel: Clientes mostra a cliente como compradora recente', async () => {
    await page.goto(`/clientes?busca=${encodeURIComponent(CLIENTE.nome)}`)
    const linha = page.getByRole('row', { name: new RegExp(CLIENTE.nome) })
    await expect(linha).toBeVisible()
    const hoje = new Date().toLocaleDateString('pt-BR', { timeZone: 'America/Sao_Paulo' })
    await expect(linha).toContainText(hoje)
    await capturar(page, info, '03-painel-clientes')
  })

  await test.step('painel: Compras mostra a venda e o detalhe', async () => {
    await page.goto(`/compras?busca=${codigo}`)
    const linha = page.getByRole('row', { name: new RegExp(codigo) })
    await expect(linha).toContainText(CLIENTE.nome)
    await expect(linha).toContainText(/-R\$/)
    await linha.getByRole('button', { name: codigo }).click()
    await expect(page.getByRole('dialog', { name: `Compra ${codigo}` })).toBeVisible()
    await capturar(page, info, '04-painel-compras')
  })

  await test.step('assistente: reconhece a venda como a última', async () => {
    // Sem a chave, só este passo fica de fora: o resto da jornada continua valendo
    const situacao = await (await request.get(`${URL_API}/api/assistente`)).json()
    if (!situacao.data.configurado) {
      info.annotations.push({ type: 'pulado', description: 'Sem GEMINI_API_KEY no backend/.env: passo da IA não executado' })
      return
    }

    await page.goto('/assistente')
    await page.getByLabel('Sua pergunta').fill('Qual foi a última venda? Informe o código da compra.')
    await page.getByRole('button', { name: 'Enviar' }).click()
    const resposta = page.locator('.assistente__mensagem--assistente').last()
    await expect(resposta).toContainText(codigo, { timeout: 90_000 })
    await capturar(page, info, '05-assistente')
  })
})
