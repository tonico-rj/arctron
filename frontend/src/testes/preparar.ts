import '@testing-library/jest-dom/vitest'
import { cleanup } from '@testing-library/react'
import { afterEach } from 'vitest'

afterEach(() => cleanup())

// O jsdom não calcula layout (todo elemento mede 0 px) nem tem ResizeObserver.
// O Recharts mede o contêiner para desenhar, então simulamos um tamanho fixo.
for (const [propriedade, valor] of [
  ['clientWidth', 600],
  ['clientHeight', 280],
  ['offsetWidth', 600],
  ['offsetHeight', 280],
] as const) {
  Object.defineProperty(HTMLElement.prototype, propriedade, { configurable: true, get: () => valor })
}

globalThis.ResizeObserver ??= class {
  observe() {}
  unobserve() {}
  disconnect() {}
}

// O jsdom não implementa a janela modal nativa: abre e fecha pelo atributo
// "open" e dispara "close", como o navegador
if (!HTMLDialogElement.prototype.showModal) {
  HTMLDialogElement.prototype.showModal = function (this: HTMLDialogElement) {
    this.setAttribute('open', '')
  }
  HTMLDialogElement.prototype.close = function (this: HTMLDialogElement) {
    if (!this.open) return
    this.removeAttribute('open')
    this.dispatchEvent(new Event('close'))
  }
}
