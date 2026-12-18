<script lang="ts">
	import { Callout, SplitControl } from '@hyvor/design/components';
	import VariableControl from './VariableControl.svelte';
	import type { Theme, VariableValues } from './design';

	interface Props {
		theme: Theme | undefined;
		values: VariableValues;
		/** the draft template differs from the theme's template */
		customized: boolean;
		onchange: (name: string, value: string | number | null) => void;
	}

	let { theme, values, customized, onchange }: Props = $props();
</script>

{#if !theme}
	<Callout type="warning">The selected theme is not available. Choose another theme.</Callout>
{:else}
	<div class="details">
		<div class="name">{theme.name}</div>
		<div class="desc">{theme.description}</div>
		{#if customized}
			<div class="custom">The template code of this theme has been customized.</div>
		{/if}
	</div>

	{#if theme.variables.length === 0}
		<p class="empty">This theme has no settings.</p>
	{:else}
		{#each theme.variables as variable (theme.slug + variable.name)}
			<SplitControl label={variable.label} caption={variable.description}>
				<VariableControl
					{variable}
					value={values[variable.name]}
					onchange={(v) => onchange(variable.name, v)}
				/>
			</SplitControl>
		{/each}
	{/if}
{/if}

<style>
	.details {
		/* aligned with the SplitControl labels below */
		padding: 0 15px;
		margin-bottom: 10px;
	}
	.name {
		font-weight: 600;
		font-size: 16px;
	}
	.desc {
		font-size: 14px;
		color: var(--text-light);
		margin-top: 2px;
	}
	.custom {
		font-size: 13px;
		color: var(--orange, #c2410c);
		margin-top: 6px;
	}
	.empty {
		padding: 0 15px;
		font-size: 14px;
		color: var(--text-light);
		margin: 15px 0 0;
	}
</style>
