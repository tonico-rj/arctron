// Converte as ilustrações dos produtos (fontes/*.svg) em PNG 800x800.
// Uso (na raiz do projeto):
//   docker run --rm -v "$PWD/docker/woocommerce/imagens:/imagens" -w /tmp \
//     mcr.microsoft.com/playwright:v1.52.0-noble sh -c "npm i -s playwright@1.52.0 && cp /imagens/gerar.mjs . && node gerar.mjs"
import { readdirSync, readFileSync } from 'node:fs'
import { chromium } from 'playwright'

const pasta = '/imagens'
const navegador = await chromium.launch()
const pagina = await navegador.newPage({ viewport: { width: 800, height: 800 } })

for (const arquivo of readdirSync(`${pasta}/fontes`).filter((nome) => nome.endsWith('.svg'))) {
  const svg = readFileSync(`${pasta}/fontes/${arquivo}`, 'utf8')
  await pagina.setContent(`<html><body style="margin:0">${svg.replace('<svg ', '<svg width="800" height="800" ')}</body></html>`)
  await pagina.screenshot({ path: `${pasta}/${arquivo.replace('.svg', '.png')}`, clip: { x: 0, y: 0, width: 800, height: 800 } })
  console.log('gerada', arquivo.replace('.svg', '.png'))
}

await navegador.close()
