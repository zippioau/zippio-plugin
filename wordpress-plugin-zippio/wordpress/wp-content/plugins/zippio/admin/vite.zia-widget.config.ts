import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import { createServerConfig, esbuildPureConfig } from '../vite.config.base.ts';

export default defineConfig({
  server: createServerConfig(5174),
  esbuild: esbuildPureConfig,
  build: {
    outDir:
      process.env.VITE_BUILD_OUT_DIR
      ?? fileURLToPath(new URL('../wp/assets/zia-widget', import.meta.url)),
    emptyOutDir: true,
    manifest: 'manifest.json',
    rollupOptions: {
      input: fileURLToPath(new URL('../common/zia-widget/src/main.ts', import.meta.url)),
      output: {
        entryFileNames: 'js/[name]-[hash].js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.name?.endsWith('.css')) {
            return 'css/[name]-[hash][extname]';
          }
          return 'assets/[name]-[hash][extname]';
        },
      },
    },
  },
});