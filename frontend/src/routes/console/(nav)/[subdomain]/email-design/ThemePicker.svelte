<script lang="ts">
	import { Callout } from '@hyvor/design/components';
	import type { Theme } from './design';

	interface Props {
		themes: Theme[];
		/** slug of the theme the draft template currently matches, null if customized */
		current: string | null;
		onselect: (theme: Theme) => void;
	}

	let { themes, current, onselect }: Props = $props();
</script>

<Callout type="warning">
	Choosing a theme replaces your whole template, including any custom code. Nothing is saved until
	you click Save.
</Callout>

{#if current === null}
	<p class="custom">Your template is customized and doesn't match a built-in theme.</p>
{/if}

<div class="themes">
	{#each themes as theme (theme.slug)}
		<button class="theme" class:active={current === theme.slug} onclick={() => onselect(theme)}>
			<div class="name">
				{theme.name}
				{#if current === theme.slug}<span class="badge">Current</span>{/if}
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
	.desc {
		font-size: 14px;
		color: var(--text-light);
		margin-top: 2px;
	}
</style>
