import https from 'node:https'
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

const ipv4Agent = new https.Agent({ family: 4, keepAlive: true })

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      '/api': {
        target: 'https://test.nexedu.org',
        changeOrigin: true,
        agent: ipv4Agent,
        configure: (proxy) => {
          proxy.on('proxyReq', (proxyReq) => {
            proxyReq.setHeader('accept-encoding', 'identity')
            proxyReq.removeHeader('cookie')
          })
        },
      },
      '/uploads': {
        target: 'https://test.nexedu.org',
        changeOrigin: true,
        agent: ipv4Agent,
      },
    },
  },
})
