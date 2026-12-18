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
		/** the draft template differs from the selected theme's template */
		customized: boolean;
		onselect: (theme: Theme) => void;
	}

	let { themes, current, selected, customized, onselect }: Props = $props();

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

	const selectedTheme = $derived(themes.find((t) => t.slug === selected));
</script>

<div class="note">
	<IconInfoCircle size={13} />
	Choosing a theme replaces your whole template, including custom code. Nothing is saved until you click
	Save.
</div>

<div class="themes">
	{#each themes as theme (theme.slug)}
		{@const Icon = icons[theme.slug] ?? IconEnvelopePaper}
		<button
			class="theme"
			class:active={selected === theme.slug}
			title={theme.description}
			onclick={() => onselect(theme)}
		>
			<span class="icon"><Icon size={18} /></span>
			<span class="name">{theme.name}</span>
			{#if current === theme.slug}
				<span class="current" title="Current theme"></span>
			{/if}
		</button>
	{/each}
</div>

{#if selectedTheme}
	<div class="about">
		<div class="about-name">
			{selectedTheme.name}
			{#if current === selectedTheme.slug}
				<span class="badge">Current</span>
			{:else}
				<span class="badge new">Selected</span>
			{/if}
			{#if customized}
				<span class="badge custom">Customized</span>
			{/if}
		</div>
		<div class="about-desc">{selectedTheme.description}</div>
	</div>
{/if}

<style>
	.note {
		display: flex;
		align-items: center;
		gap: 6px;
		font-size: 13px;
		color: var(--text-light);
	}
	.themes {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
		gap: 8px;
		margin-top: 14px;
	}
	.theme {
		position: relative;
		display: flex;
		align-items: center;
		gap: 10px;
		padding: 10px 12px;
		border: 1px solid var(--border);
		border-radius: var(--box-radius);
		cursor: pointer;
		text-align: left;
		font-size: 14px;
		min-width: 0;
	}
	.theme:hover {
		background: var(--hover);
	}
	.theme.active {
		border-color: var(--accent);
		background: var(--accent-lightest);
		box-shadow: 0 0 0 1px var(--accent);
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
		top: 6px;
		right: 6px;
		width: 7px;
		height: 7px;
		border-radius: 50%;
		background: var(--green, #16a34a);
	}
	.about {
		margin-top: 16px;
		padding: 12px 14px;
		border-radius: var(--box-radius);
		background: var(--hover);
	}
	.about-name {
		font-weight: 600;
		display: flex;
		align-items: center;
		gap: 8px;
	}
	.about-desc {
		font-size: 14px;
		color: var(--text-light);
		margin-top: 2px;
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
	.badge.custom {
		background: var(--orange-light, #ffedd5);
		color: var(--orange, #c2410c);
	}
</style>
