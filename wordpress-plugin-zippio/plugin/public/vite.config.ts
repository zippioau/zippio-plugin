import { defineConfig } from 'vite';
import { createPluginViteConfig } from '../vite.config.base.ts';

export default defineConfig(
  createPluginViteConfig({
    configUrl: import.meta.url,
    port: 5174,
    assetsSubdir: 'public',
  }),
);
