import { join } from 'node:path';
import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import { createServerConfig, esbuildPureConfig } from '../vite.config.base.ts';

const widgetRoot = fileURLToPath(new URL('../common/zia-widget', import.meta.url));
const widgetEntry = join(widgetRoot, 'src/main.ts');
const widgetOutDir = join(widgetRoot, '..', '..', 'wp', 'assets', 'zia-widget');

export default defineConfig({
  root: widgetRoot,
  base: './',
  server: createServerConfig(5174),
  esbuild: esbuildPureConfig,
  build: {
    outDir: process.env.VITE_BUILD_OUT_DIR ?? widgetOutDir,
    emptyOutDir: true,
    manifest: 'manifest.json',
    rollupOptions: {
      input: widgetEntry,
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