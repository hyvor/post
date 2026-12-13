<script lang="ts">
	import { Callout } from '@hyvor/design/components';
	import type { Theme } from './design';

	interface Props {
		themes: Theme[];
		/** slug of the active (saved) theme: the only one marked "Current" */
		current: string;
		/** slug of the theme chosen in the draft */
		selected: string;
		/** the draft template differs from the selected theme's template */
		customized: boolean;
		onselect: (theme: Theme) => void;
	}

	let { themes, current, selected, customized, onselect }: Props = $props();
</script>

<Callout type="warning">
	Choosing a theme replaces your whole template, including any custom code. Nothing is saved until
	you click Save.
</Callout>

{#if customized}
	<p class="custom">The template of the selected theme has been customized.</p>
{/if}

<div class="themes">
	{#each themes as theme (theme.slug)}
		<button
			class="theme"
			class:active={selected === theme.slug}
			onclick={() => onselect(theme)}
		>
			<div class="name">
				{theme.name}
				{#if current === theme.slug}<span class="badge">Current</span>{/if}
				{#if selected === theme.slug && selected !== current}<span class="badge new">
						Selected
					</span>{/if}
			</div>
			<div class="desc">{theme.description}</div>
		</button>
	{/each}
</div>

<style>
	.custom {
		font-size: 14px;
		color: var(--text-light);
		margin: 15px 0 0;
	}
	.themes {
		display: flex;
		flex-direction: column;
		gap: 10px;
		margin-top: 20px;
	}
	.theme {
		text-align: left;
		padding: 14px 18px;
		border: 1px solid var(--border);
		border-radius: var(--box-radius);
		cursor: pointer;
	}
	.theme:hover {
		background: var(--hover);
	}
	.theme.active {
		border-color: var(--accent);
		background: var(--accent-lightest);
	}
	.name {
		font-weight: 600;
		display: flex;
		align-items: center;
		gap: 8px;
	}
	.badge {
		font-size: 12px;
		font-weight: 500;
		padding: 1px 8px;
		border-radius: 20px;
		background: var(--accent-light);
		color: var(--accent);
	}
	.badge.new {
		background: var(--green-light, #d1fae5);
		color: var(--green, #047857);
	}
	.desc {
		font-size: 14px;
		color: var(--text-light);
		margin-top: 2px;
	}
</style>
