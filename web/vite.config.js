import { defineConfig } from 'vite'

/**
 * Vite 构建配置。
 *
 * base 必须可注入：GitHub Pages 的 project site 地址是 https://<user>.github.io/<repo>/，
 * 若仍用默认的 '/' 会导致 dist 里的资源路径全部指向域名根部，页面白屏。
 * 本地开发保持 '/'，CI 中通过环境变量 VITE_BASE=/<repo>/ 覆盖。
 */
export default defineConfig({
  base: process.env.VITE_BASE ?? '/',
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    sourcemap: false
  },
  server: {
    port: 5173,
    host: true
  }
})
