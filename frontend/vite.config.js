import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

const backend = process.env.BACKEND_URL || 'http://localhost:8000';
const proxy = Object.fromEntries(['/api', '/uploads', '/admin'].map((path) => [path, backend]));
const headers = {
  'X-Content-Type-Options': 'nosniff',
  'X-Frame-Options': 'DENY',
  'Referrer-Policy': 'strict-origin-when-cross-origin',
};

export default defineConfig({
  plugins: [react()],
  server: { port: 5173, strictPort: true, proxy, headers },
  // The finished website is placed next to the PHP API, so one server runs everything.
  build: { outDir: '../backend/public', emptyOutDir: false, assetsDir: 'site-assets', copyPublicDir: false },
});
