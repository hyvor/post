<script lang="ts">
	import { Button, Loader, TabNav, TabNavItem, confirm, toast } from '@hyvor/design/components';
	import { beforeNavigate, goto } from '$app/navigation';
	import { onMount } from 'svelte';
	import {
		getTemplate,
		getThemes,
		updateTemplate
	} from '../../../../../(tools)/design/lib/actions/templateActions';
	import CodemirrorEditor from '../../../../lib/components/CodemirrorEditor/CodemirrorEditor.svelte';
	import { consoleUrlWithNewsletter } from '../../../../lib/consoleUrl';
	import AiEditor, { type AiChatMessage } from '../AiEditor.svelte';
	import Configuration from '../Configuration.svelte';
	import Preview from '../Preview.svelte';
	import ThemePicker from '../ThemePicker.svelte';
	import { carryOver, sameValues, type Theme, type VariableValues } from '../design';

	type Tab = 'theme' | 'template';

	let loading = $state(true);
	let saving = $state(false);
	let aiLoading = $state(false);
	let aiMessages = $state<AiChatMessage[]>([]);
	let aiExpanded = $state(false);
	let tab = $state<Tab>('theme');

	let themes = $state<Theme[]>([]);

	// saved state
	let savedTemplate = $state('');
	let savedTheme = $state('hyvor-ish');
	let savedValues = $state<VariableValues>({});

	// draft (kept in memory until saved)
	let template = $state('');
	let theme = $state('hyvor-ish');
	let values = $state<VariableValues>({});

	// bump to recreate inputs that only read their initial value (editor, sliders)
	let resetKey = $state(0);

	const activeTheme = $derived(themes.find((t) => t.slug === theme));
	const dirty = $derived(
		template !== savedTemplate || theme !== savedTheme || !sameValues(values, savedValues)
	);
	const customized = $derived(!!activeTheme && activeTheme.template !== template);

	// unsaved changes per section, marked on the tabs
	const changed = $derived({
		theme: theme !== savedTheme || !sameValues(values, savedValues),
		// switching the theme replaces the template: only mark edits beyond that
		template: theme === savedTheme ? template !== savedTemplate : customized
	});

	const tabs: { name: Tab; label: string }[] = [
		{ name: 'theme', label: 'Theme' },
		{ name: 'template', label: 'Template' }
	];

	function openTab(name: Tab) {
		tab = name;
		aiExpanded = false;
	}

	onMount(async () => {
		try {
			const [tpl, th] = await Promise.all([getTemplate(), getThemes()]);
			savedTemplate = tpl.template;
			template = tpl.template;
			savedTheme = theme = tpl.theme ?? 'hyvor-ish';
			savedValues = { ...(tpl.theme_variables ?? {}) };
			values = { ...savedValues };
			themes = th.themes;
		} catch (e: any) {
			toast.error(e.message);
		} finally {
			loading = false;
		}
	});

	function reset() {
		template = savedTemplate;
		theme = savedTheme;
		values = { ...savedValues };
		resetKey++;
	}

	function onAiResult(newTemplate: string, newValues: VariableValues) {
		template = newTemplate;
		values = { ...newValues };
		resetKey++;
	}

	function changeValue(name: string, value: string | number | null) {
		const next = { ...values };
		if (value === null) {
			delete next[name];
		} else {
			next[name] = value;
		}
		values = next;
	}

	async function discard() {
		if (dirty) {
			const ok = await confirm({
				title: 'Discard changes',
				content: 'Your unsaved changes to the email design will be lost.',
				confirmText: 'Discard',
				danger: true
			});
			if (!ok) return;
			ok.close?.();
		}
		reset();
		close();
	}

	function close() {
		allowLeave = true;
		goto(consoleUrlWithNewsletter('/email-design')).finally(() => (allowLeave = false));
	}

	async function selectTheme(chosen: Theme) {
		if (chosen.slug === theme && !customized) return;

		if (customized) {
			// custom edits would be lost
			const ok = await confirm({
				title: `Switch to ${chosen.name}`,
				content: 'This replaces your current template, including custom code you changed.',
				confirmText: 'Replace template',
				danger: true
			});
			if (!ok) return;
			ok.close?.();
		}

		values = carryOver(values, chosen, activeTheme ?? null);
		theme = chosen.slug;
		template = chosen.template;
		resetKey++;
	}

	async function save() {
		saving = true;
		try {
			const res = await updateTemplate(template, theme, values);
			savedTemplate = res.template;
			savedTheme = res.theme ?? theme;
			savedValues = { ...(res.theme_variables ?? {}) };
			reset();

			toast.success('Email design saved');
			close();
		} catch (e: any) {
			toast.error('Failed to save: ' + e.message);
		} finally {
			saving = false;
		}
	}

	// guard: unsaved changes
	let allowLeave = false;

	beforeNavigate((nav) => {
		if (!dirty || allowLeave) return;

		if (nav.willUnload) {
			// browser shows its own prompt
			nav.cancel();
			return;
		}

		const to = nav.to?.url;
		nav.cancel();
		if (!to) return;

		confirm({
			title: 'Unsaved changes',
			content: 'You have unsaved changes in the email design. Leave without saving?',
			confirmText: 'Leave',
			cancelText: 'Stay',
			danger: true
		}).then((ok) => {
			if (!ok) return;
			ok.close?.();
			allowLeave = true;
			goto(to.pathname + to.search + to.hash).finally(() => (allowLeave = false));
		});
	});

	function onBeforeUnload(e: BeforeUnloadEvent) {
		if (dirty) {
			e.preventDefault();
		}
	}
</script>

<svelte:window onbeforeunload={onBeforeUnload} />

<div class="page hds-box">
	{#if loading}
		<Loader full />
	{:else}
		<div class="editor">
			<div class="left">
				<div class="left-top" class:locked={aiLoading}>
					<TabNav>
						{#each tabs as t (t.name)}
							<TabNavItem
								name={t.name}
								active={tab === t.name && !aiExpanded}
								onclick={() => openTab(t.name)}
							>
								{t.label}
								{#snippet end()}
									{#if changed[t.name]}
										<span class="changed" title="Unsaved changes"></span>
									{/if}
								{/snippet}
							</TabNavItem>
						{/each}
					</TabNav>
				</div>

				<div class="left-body" class:hidden={aiExpanded} class:locked={aiLoading}>
					{#if tab === 'theme'}
						<ThemePicker
							{themes}
							current={savedTheme}
							selected={theme}
							onselect={selectTheme}
						/>
						<hr class="divider" />
						{#key resetKey}
							<Configuration
								theme={activeTheme}
								{values}
								{customized}
								onchange={changeValue}
							/>
						{/key}
					{:else if tab === 'template'}
						{#key resetKey}
							<div class="code">
								<CodemirrorEditor
									ext="twig"
									value={template}
									change={(v) => (template = v)}
								/>
							</div>
						{/key}
					{/if}
				</div>

				<AiEditor
					{template}
					{theme}
					{values}
					bind:messages={aiMessages}
					bind:loading={aiLoading}
					bind:expanded={aiExpanded}
					onresult={onAiResult}
				/>

				<div class="left-bottom" class:locked={aiLoading}>
					<span class="status" class:dirty>
						{dirty ? 'Unsaved changes' : 'No changes'}
					</span>
					<Button
						color="gray"
						variant="invisible"
						on:click={discard}
						disabled={saving || aiLoading}
					>
						{dirty ? 'Discard' : 'Close'}
					</Button>
					<Button on:click={save} disabled={!dirty || saving || aiLoading}>
						{saving ? 'Saving...' : 'Save'}
					</Button>
				</div>
			</div>

			<div class="right">
				<Preview {template} {theme} {values} />
			</div>
		</div>
	{/if}
</div>

<style>
	.page {
		height: 100%;
		display: flex;
		flex-direction: column;
		position: relative;
		overflow: hidden;
	}
	.editor {
		flex: 1;
		display: flex;
		min-height: 0;
	}
	.left {
		width: 50%;
		flex-shrink: 0;
		display: flex;
		flex-direction: column;
		border-right: 1px solid var(--border);
		min-height: 0;
	}
	.locked {
		pointer-events: none;
		opacity: 0.5;
	}
	.left-top {
		padding: 10px 20px 0;
		border-bottom: 1px solid var(--border);
	}
	.left-body {
		flex: 1;
		overflow: auto;
		padding: 20px;
		min-height: 0;
	}
	.divider {
		border: none;
		border-top: 1px solid var(--border);
		margin: 24px 0 20px;
	}
	.left-body.hidden {
		display: none;
	}
	.changed {
		display: inline-block;
		width: 7px;
		height: 7px;
		border-radius: 50%;
		background: var(--orange, #d97706);
	}
	.code {
		height: 100%;
		min-height: 400px;
	}
	.left-bottom {
		display: flex;
		align-items: center;
		justify-content: flex-end;
		gap: 10px;
		padding: 12px 20px;
		border-top: 1px solid var(--border);
	}
	.status {
		flex: 1;
		font-size: 14px;
		color: var(--text-light);
	}
	.status.dirty {
		color: var(--orange, #d97706);
		font-weight: 600;
	}
	.right {
		flex: 1;
		min-width: 0;
	}
	@media (max-width: 992px) {
		.editor {
			flex-direction: column;
			overflow: auto;
		}
		.left {
			width: 100%;
			border-right: none;
		}
		.right {
			min-height: 500px;
		}
	}
</style>
