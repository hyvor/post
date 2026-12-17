<script lang="ts">
	import { Callout, SplitControl } from '@hyvor/design/components';
	import VariableControl from './VariableControl.svelte';
	import type { Theme, VariableValues } from './design';

	interface Props {
		theme: Theme | undefined;
		values: VariableValues;
		onchange: (name: string, value: string | number | null) => void;
	}

	let { theme, values, onchange }: Props = $props();
</script>

{#if !theme}
	<Callout type="warning">The selected theme is not available. Choose another theme.</Callout>
{:else if theme.variables.length === 0}
	<Callout type="info">{theme.name} has no settings.</Callout>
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
