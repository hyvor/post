<script lang="ts">
	import type { Component } from 'svelte';
	import IconBricks from '@hyvor/icons/IconBricks';
	import IconCircle from '@hyvor/icons/IconCircle';
	import IconEnvelopeHeart from '@hyvor/icons/IconEnvelopeHeart';
	import IconEnvelopePaper from '@hyvor/icons/IconEnvelopePaper';
	import IconFileEarmarkCode from '@hyvor/icons/IconFileEarmarkCode';
	import IconGrid3x3 from '@hyvor/icons/IconGrid3x3';
	import IconInfoCircle from '@hyvor/icons/IconInfoCircle';
	import IconJournalText from '@hyvor/icons/IconJournalText';
	import IconMoonStars from '@hyvor/icons/IconMoonStars';
	import IconNewspaper from '@hyvor/icons/IconNewspaper';
	import IconPalette from '@hyvor/icons/IconPalette';
	import IconPrinter from '@hyvor/icons/IconPrinter';
	import IconReceipt from '@hyvor/icons/IconReceipt';
	import IconRulers from '@hyvor/icons/IconRulers';
	import IconSunset from '@hyvor/icons/IconSunset';
	import IconTerminal from '@hyvor/icons/IconTerminal';
	import IconTriangle from '@hyvor/icons/IconTriangle';
	import type { Theme } from './design';

	interface Props {
		themes: Theme[];
		/** slug of the active (saved) theme: the only one marked "Current" */
		current: string;
		/** slug of the theme chosen in the draft */
		selected: string;
		onselect: (theme: Theme) => void;
	}

	let { themes, current, selected, onselect }: Props = $props();

	// icons are a frontend concern only: unknown themes fall back to a generic one
	const icons: Record<string, Component> = {
		'hyvor-ish': IconEnvelopeHeart,
		minimal: IconCircle,
		editorial: IconNewspaper,
		vibrant: IconPalette,
		midnight: IconMoonStars,
		terminal: IconTerminal,
		letter: IconEnvelopePaper,
		brutalist: IconBricks,
		swiss: IconGrid3x3,
		receipt: IconReceipt,
		riso: IconPrinter,
		blueprint: IconRulers,
		synthwave: IconSunset,
		bauhaus: IconTriangle,
		journal: IconJournalText,
		blank: IconFileEarmarkCode
	};
</script>

<div class="title">Theme</div>

<div class="themes">
	{#each themes as theme (theme.slug)}
		{@const Icon = icons[theme.slug] ?? IconEnvelopePaper}
		<button
			class="theme"
			class:active={selected === theme.slug}
			title={theme.description}
			onclick={() => onselect(theme)}
		>
			<span class="icon"><Icon size={16} /></span>
			<span class="name">{theme.name}</span>
			{#if current === theme.slug}
				<span class="current" title="Current theme"></span>
			{/if}
		</button>
	{/each}
</div>

{#if selected !== current}
	<div class="note">
		<IconInfoCircle size={13} />
		Changing the theme replaces your whole template, including any changes you've made.
	</div>
{/if}

<style>
	.title {
		font-size: 12px;
		font-weight: 600;
		text-transform: uppercase;
		letter-spacing: 0.04em;
		color: var(--text-light);
		margin-bottom: 10px;
	}
	.themes {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
		gap: 8px;
	}
	.theme {
		position: relative;
		display: flex;
		align-items: center;
		gap: 10px;
		padding: 8px 22px 8px 16px;
		border: none;
		background: var(--input);
		border-radius: var(--box-radius);
		cursor: pointer;
		text-align: left;
		font-size: 14px;
		min-width: 0;
		transition: background 0.2s ease-in-out;
	}
	.theme:hover {
		background: var(--hover);
	}
	.theme.active {
		background: var(--accent-light);
		color: var(--accent);
	}
	.icon {
		display: inline-flex;
		color: var(--text-light);
		flex-shrink: 0;
	}
	.theme.active .icon {
		color: var(--accent);
	}
	.name {
		font-weight: 500;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
	.current {
		position: absolute;
		top: 50%;
		right: 10px;
		transform: translateY(-50%);
		width: 7px;
		height: 7px;
		border-radius: 50%;
		background: var(--green, #16a34a);
	}
	.note {
		display: flex;
		align-items: center;
		gap: 6px;
		margin-top: 12px;
		font-size: 13px;
		color: var(--orange, #c2410c);
	}
</style>
