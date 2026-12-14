<script lang="ts" module>
	export type Device = 'desktop' | 'mobile';
</script>

<script lang="ts">
	import { Tooltip } from '@hyvor/design/components';
	import IconDisplay from '@hyvor/icons/IconDisplay';
	import IconPhone from '@hyvor/icons/IconPhone';

	interface Props {
		device?: Device;
	}

	let { device = $bindable('desktop') }: Props = $props();
</script>

<div class="toggle" role="group" aria-label="Preview device">
	<Tooltip text="Desktop">
		<button
			type="button"
			class:active={device === 'desktop'}
			aria-pressed={device === 'desktop'}
			aria-label="Desktop view"
			onclick={() => (device = 'desktop')}
		>
			<IconDisplay size={14} />
		</button>
	</Tooltip>
	<Tooltip text="Mobile">
		<button
			type="button"
			class:active={device === 'mobile'}
			aria-pressed={device === 'mobile'}
			aria-label="Mobile view"
			onclick={() => (device = 'mobile')}
		>
			<IconPhone size={14} />
		</button>
	</Tooltip>
</div>

<style>
	.toggle {
		display: inline-flex;
		gap: 2px;
		padding: 2px;
		border: 1px solid var(--border);
		border-radius: 20px;
		background: var(--box-background);
	}

	button {
		display: flex;
		align-items: center;
		justify-content: center;
		width: 28px;
		height: 24px;
		border: none;
		border-radius: 20px;
		background: transparent;
		color: var(--text-light);
		cursor: pointer;
	}

	button:hover {
		color: var(--text);
	}

	button.active {
		background: var(--accent);
		color: var(--accent-text, #fff);
	}
</style>
