import adapter from '@sveltejs/adapter-static';
import { vitePreprocess } from '@sveltejs/vite-plugin-svelte';
import { markdownPlugin } from '@hyvor/design/dev';
import { sveltekit } from '@sveltejs/kit/vite';
import { defineConfig } from 'vite';

export default defineConfig({
	plugins: [
		sveltekit({
			// Consult https://svelte.dev/docs/kit/integrations
			// for more information about preprocessors
			extensions: ['.svelte', '.md'],
			preprocess: [markdownPlugin(), vitePreprocess()],
			compilerOptions: { experimental: { async: true } },
			// adapter-auto only supports some environments, see https://svelte.dev/docs/kit/adapter-auto for a list.
			// If your environment is not supported, or you settled on a specific environment, switch out the adapter.
			// See https://svelte.dev/docs/kit/adapters for more information about adapters.
			adapter: adapter({ fallback: 'fallback.html' }),

			prerender: {
				// TODO: Remove this when going production
				handleHttpError: 'warn',
				handleMissingId: 'warn',
				entries: ['*']
			},
			alias: {
				// docs are kept in the repo root, and synced to hyvor/core
				$docs: '../docs'
			}
		})
	],
	resolve: {
		// ../docs (outside this directory) imports these
		dedupe: ['@hyvor/design', '@hyvor/icons']
	},
	server: {
		port: 80,
		host: '0.0.0.0',
		allowedHosts: true
	}
});
