import fs from 'node:fs'
import path from 'node:path'
import type { Reporter } from '@playwright/test/reporter'

/**
 * Ao final dos testes, mostra como abrir o relatório na máquina de quem rodou.
 * A dica padrão do Playwright ("npx playwright show-report relatorio") só
 * funciona dentro do container; ela é desligada em playwright.config.ts.
 */
export default class AvisoRelatorio implements Reporter {
  onExit() {
    const capturas = path.join(process.cwd(), 'capturas')
    const temCapturas =
      fs.existsSync(capturas) && fs.readdirSync(capturas).some((nome) => nome.endsWith('.png'))

    const linhas = [
      '',
      'Relatório HTML salvo em e2e/relatorio. Para abrir, na pasta do projeto:',
      '',
      '  Windows (PowerShell):  start e2e\\relatorio\\index.html',
      '  macOS:                 open e2e/relatorio/index.html',
      '  Linux:                 xdg-open e2e/relatorio/index.html',
      '',
      'Para ver também o trace passo a passo de um teste que falhou, sirva o relatório',
      'pelo container e abra http://localhost:9323 (Ctrl+C para parar):',
      '',
      '  docker compose --profile e2e run --rm --no-deps -p 9323:9323 e2e npx playwright show-report relatorio --host 0.0.0.0',
    ]
    if (temCapturas) {
      linhas.push('', 'Telas da jornada completa: pasta e2e/capturas')
    }
    console.log(linhas.join('\n') + '\n')
  }
}
