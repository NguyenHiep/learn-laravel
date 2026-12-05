import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import laravel from 'laravel-vite-plugin'
import classicScripts from './scripts/vite-classic-scripts.mjs'

const fromRoot = path => fileURLToPath(new URL(path, import.meta.url))

export default defineConfig(({ mode }) => {
  const env = { ...loadEnv(mode, process.cwd(), ''), ...process.env }

  return {
    plugins: [
      laravel({
        input: [
          'resources/sass/storefront.scss',
          'resources/js/storefront.js',
          'resources/sass/admin.scss',
          'resources/js/admin.js',
          'resources/sass/admin-login.scss',
          'resources/js/admin-login.js'
        ],
        refresh: true
      }),
      classicScripts({ runtime: fromRoot('./resources/js/shared/run-classic-script.js') })
    ],
    resolve: {
      alias: {
        // Storefront templates are compiled at runtime from Blade-rendered DOM.
        vue: 'vue/dist/vue.esm-bundler.js',
        '@theme': fromRoot('./public/theme-phiten/assets'),
        '@manage': fromRoot('./public/manages/assets')
      }
    },
    define: {
      __VUE_OPTIONS_API__: 'true',
      __VUE_PROD_DEVTOOLS__: 'false',
      __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: 'false'
    },
    css: {
      // Legacy theme CSS contains IE-only star hacks (e.g. `*zoom`) that modern
      // browsers already ignore; let the minifier drop them instead of failing.
      lightningcss: { errorRecovery: true },
      preprocessorOptions: {
        scss: {
          // Legacy vendor CSS is pulled in through Sass; keep build output quiet.
          quietDeps: true
        }
      }
    },
    build: {
      chunkSizeWarningLimit: 1500
    },
    server: {
      host: env.VITE_DEV_SERVER_HOST || 'localhost',
      port: Number(env.VITE_DEV_SERVER_PORT || 5173),
      strictPort: true,
      hmr: {
        host: env.VITE_HMR_HOST || 'localhost'
      }
    }
  }
})
