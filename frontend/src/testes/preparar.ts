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
