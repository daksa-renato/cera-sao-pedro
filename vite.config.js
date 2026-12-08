import { defineConfig } from 'vite';
export default defineConfig({
  server: {
    host: '0.0.0.0',
    fs: { deny: ['.env', '.env.*', '**/.git/**', '**/sao-pedro-private/**'] },
    proxy: {
      '/imagens': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/api': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/robots.txt': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/llms.txt': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/sitemap.xml': { target: 'http://127.0.0.1:8087', changeOrigin: false },
    },
  },
  preview: {
    proxy: {
      '/imagens': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/api': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/robots.txt': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/llms.txt': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '/sitemap.xml': { target: 'http://127.0.0.1:8087', changeOrigin: false },
      '^/(?!assets/|brand/)': { target: 'http://127.0.0.1:8087', changeOrigin: false },
    },
  },
});
