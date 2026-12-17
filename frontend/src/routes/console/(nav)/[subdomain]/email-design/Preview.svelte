<script lang="ts">
	import { Loader } from '@hyvor/design/components';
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

	let html = $state('');
	let loading = $state(true);
	let error = $state<string | null>(null);
	let device = $state<Device>('desktop');

	let requestId = 0;

	$effect(() => {
		// track
		const t = template;
		const th = theme;
		const v = values ? { ...values } : null;

		const id = ++requestId;
		const timeout = setTimeout(() => {
			loading = true;
			renderTemplate(t, th, v)
				.then((res) => {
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
		}, 400);

		return () => clearTimeout(timeout);
	});
</script>

<div class="wrap">
	<div class="bar">
		<span class="title">Preview</span>
		<DeviceToggle bind:device />
	</div>
	<div class="frame-wrap">
		{#if error}
			<div class="error">{error}</div>
		{/if}
		<iframe
			title="Email preview"
			srcdoc={html}
			sandbox="allow-same-origin"
			class:mobile={device === 'mobile'}
			class:stale={loading}
		></iframe>
		{#if loading && !html}
			<Loader full />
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
		transition: opacity 0.15s;
	}
	iframe.mobile {
		width: 375px;
		max-width: 100%;
		box-shadow: 0 0 0 1px var(--border);
	}
	iframe.stale {
		opacity: 0.6;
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
