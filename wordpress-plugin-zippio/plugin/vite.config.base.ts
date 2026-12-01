import { fileURLToPath, URL } from 'node:url';
import type { UserConfig } from 'vite';

export function createSrcAlias(configUrl: string | URL): Record<string, string> {
  return {
    '@': fileURLToPath(new URL('./src', configUrl)),
  };
}

export function createServerConfig(port: number): NonNullable<UserConfig['server']> {
  return {
    host: 'localhost',
    port,
    strictPort: true,
  };
}

export const esbuildPureConfig: NonNullable<UserConfig['esbuild']> = {
  pure: ['console.debug', 'console.info', 'console.log'],
};

export function createBuildConfig(options: {
  configUrl: string | URL;
  assetsSubdir: 'admin' | 'public';
}): NonNullable<UserConfig['build']> {
  const { configUrl, assetsSubdir } = options;

  return {
    outDir: process.env.VITE_BUILD_OUT_DIR
      ?? fileURLToPath(new URL(`../wp/assets/${assetsSubdir}`, configUrl)),
    emptyOutDir: true,
    manifest: 'manifest.json',
    rollupOptions: {
      input: fileURLToPath(new URL('./src/main.ts', configUrl)),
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
  };
}

export function createPluginViteConfig(options: {
  configUrl: string | URL;
  port: number;
  assetsSubdir: 'admin' | 'public';
}): UserConfig {
  return {
    server: createServerConfig(options.port),
    resolve: {
      alias: createSrcAlias(options.configUrl),
    },
    esbuild: esbuildPureConfig,
    build: createBuildConfig({
      configUrl: options.configUrl,
      assetsSubdir: options.assetsSubdir,
    }),
  };
}
