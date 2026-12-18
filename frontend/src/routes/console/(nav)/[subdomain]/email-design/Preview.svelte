<script lang="ts">
	import { Loader } from '@hyvor/design/components';
	import { untrack } from 'svelte';
	import DeviceToggle, { type Device } from '../../../@components/utils/DeviceToggle.svelte';
	import { renderTemplate } from '../../../../(tools)/design/lib/actions/templateActions';
	import type { VariableValues } from './design';

	interface Props {
		/** null previews the saved template */
		template: string | null;
		/** null previews the saved theme */
		theme: string | null;
		/** null previews the saved values */
		values: VariableValues | null;
	}

	let { template, theme, values }: Props = $props();

	let html = $state<string | null>(null);
	let loading = $state(true);
	let error = $state<string | null>(null);
	let device = $state<Device>('desktop');
	let iframe: HTMLIFrameElement | undefined = $state();

	// rendered html by request, so going back to a previous state (undo, switching back) is instant
	const cache = new Map<string, string>();
	const CACHE_SIZE = 30;

	// short enough to feel live while typing or dragging a slider
	const DEBOUNCE = 150;

	let requestId = 0;

	$effect(() => {
		const t = template;
		const th = theme;
		const v = values ? { ...values } : null;

		const key = JSON.stringify([t, th, v]);
		const id = ++requestId;

		const cached = cache.get(key);
		if (cached !== undefined) {
			html = cached;
			error = null;
			loading = false;
			return;
		}

		// first load: no wait
		const timeout = setTimeout(
			() => {
				loading = true;
				renderTemplate(t, th, v)
					.then((res) => {
						cache.set(key, res.html);
						if (cache.size > CACHE_SIZE) {
							cache.delete(cache.keys().next().value!);
						}
						if (id !== requestId) return;
						html = res.html;
						error = null;
					})
					.catch((e) => {
						if (id !== requestId) return;
						error = e.message ?? 'Failed to render the preview';
					})
					.finally(() => {
						if (id === requestId) loading = false;
					});
			},
			untrack(() => html) === null ? 0 : DEBOUNCE
		);

		return () => clearTimeout(timeout);
	});

	// Write into the existing document instead of reloading the iframe (srcdoc):
	// no white flash, images stay loaded, and the scroll position is kept.
	$effect(() => {
		const doc = iframe?.contentDocument;
		if (!doc || html === null) return;

		const scroller = doc.scrollingElement;
		const top = scroller?.scrollTop ?? 0;

		doc.open();
		doc.write(html);
		doc.close();

		if (doc.scrollingElement) {
			doc.scrollingElement.scrollTop = top;
		}
	});
</script>

<div class="wrap">
	<div class="bar">
		<span class="title">
			Preview
			{#if loading && html !== null}
				<Loader size="small" />
			{/if}
		</span>
		<DeviceToggle bind:device />
	</div>
	<div class="frame-wrap">
		{#if error}
			<div class="error">{error}</div>
		{/if}
		<iframe
			bind:this={iframe}
			title="Email preview"
			sandbox="allow-same-origin"
			class:mobile={device === 'mobile'}
			class:hidden={html === null}
		></iframe>
		{#if html === null && loading}
			<div class="loader">
				<Loader />
			</div>
		{/if}
	</div>
</div>

<style>
	.wrap {
		display: flex;
		flex-direction: column;
		height: 100%;
		min-height: 0;
	}
	.bar {
		display: flex;
		align-items: center;
		justify-content: space-between;
		padding: 12px 20px;
		border-bottom: 1px solid var(--border);
	}
	.title {
		font-weight: 600;
		display: inline-flex;
		align-items: center;
		gap: 8px;
	}
	.frame-wrap {
		flex: 1;
		min-height: 0;
		position: relative;
		display: flex;
		justify-content: center;
		background: var(--hover);
		overflow: auto;
	}
	iframe {
		border: none;
		width: 100%;
		height: 100%;
		background: #fff;
	}
	iframe.mobile {
		width: 375px;
		max-width: 100%;
		box-shadow: 0 0 0 1px var(--border);
	}
	iframe.hidden {
		visibility: hidden;
	}
	.loader {
		position: absolute;
		inset: 0;
		display: flex;
		align-items: center;
		justify-content: center;
	}
	.error {
		position: absolute;
		top: 10px;
		left: 10px;
		right: 10px;
		z-index: 2;
		padding: 10px 15px;
		border-radius: var(--box-radius);
		background: var(--red-light);
		color: var(--red);
		font-size: 14px;
	}
</style>
