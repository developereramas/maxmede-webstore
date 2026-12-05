import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'

// Saat build, aplikasi disajikan Apache dari subfolder (lihat VITE_BASE_PATH di .env.production).
export default defineConfig(({ command, mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  return {
    plugins: [react()],
    base: command === 'build' ? env.VITE_BASE_PATH || '/' : '/',
    server: { port: 5173 },
  }
})
