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

<div class="title">Configuration</div>

{#if !theme}
	<Callout type="warning">The selected theme is not available. Choose another theme.</Callout>
{:else}
	<div class="details">
		<span class="name">{theme.name}</span>
		<span class="desc">{theme.description}</span>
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
	/* same as the THEME title in ThemePicker */
	.title {
		font-size: 12px;
		font-weight: 600;
		text-transform: uppercase;
		letter-spacing: 0.04em;
		color: var(--text-light);
		margin-bottom: 10px;
	}
	/* deliberately quieter than the settings below */
	.details {
		font-size: 13px;
		color: var(--text-light);
		margin-bottom: 6px;
	}
	.name {
		font-weight: 600;
	}
	.name::after {
		content: ' · ';
		font-weight: normal;
	}
	.custom {
		color: var(--orange, #c2410c);
		margin-top: 4px;
	}
	.empty {
		font-size: 14px;
		color: var(--text-light);
		margin: 15px 0 0;
	}
</style>
