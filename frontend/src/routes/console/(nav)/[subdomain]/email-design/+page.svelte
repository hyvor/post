<script lang="ts">
	import { Button, Loader, TabNav, TabNavItem, confirm, toast } from '@hyvor/design/components';
	import IconPencil from '@hyvor/icons/IconPencil';
	import { beforeNavigate, goto } from '$app/navigation';
	import { onMount } from 'svelte';
	import {
		getTemplate,
		getThemes,
		updateTemplate
	} from '../../../../(tools)/design/lib/actions/templateActions';
	import CodemirrorEditor from '../../../lib/components/CodemirrorEditor/CodemirrorEditor.svelte';
	import AiEditor, { type AiChatMessage } from './AiEditor.svelte';
	import Configuration from './Configuration.svelte';
	import Preview from './Preview.svelte';
	import ThemePicker from './ThemePicker.svelte';
	import { carryOver, sameValues, type Theme, type VariableValues } from './design';

	type Tab = 'theme' | 'configuration' | 'template' | 'ai';

	let loading = $state(true);
	let editing = $state(false);
	let saving = $state(false);
	let aiLoading = $state(false);
	let aiMessages = $state<AiChatMessage[]>([]);
	let tab = $state<Tab>('theme');

	let themes = $state<Theme[]>([]);

	// saved state
	let savedTemplate = $state('');
	let savedTheme = $state('classic');
	let savedValues = $state<VariableValues>({});

	// draft (kept in memory until saved)
	let template = $state('');
	let theme = $state('classic');
	let values = $state<VariableValues>({});

	// bump to recreate inputs that only read their initial value (editor, sliders)
	let resetKey = $state(0);

	const activeTheme = $derived(themes.find((t) => t.slug === theme));
	const dirty = $derived(
		editing &&
			(template !== savedTemplate || theme !== savedTheme || !sameValues(values, savedValues))
	);
	const customized = $derived(!!activeTheme && activeTheme.template !== template);

	onMount(async () => {
		try {
			const [tpl, th] = await Promise.all([getTemplate(), getThemes()]);
			savedTemplate = tpl.template;
			template = tpl.template;
			savedTheme = theme = tpl.theme ?? 'classic';
			savedValues = { ...(tpl.theme_variables ?? {}) };
			values = { ...savedValues };
			themes = th.themes;
		} catch (e: any) {
			toast.error(e.message);
		} finally {
			loading = false;
		}
	});

	function startEditing() {
		reset();
		aiMessages = [];
		tab = 'theme';
		resetKey++;
		editing = true;
	}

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
		editing = false;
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
			editing = false;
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
	{:else if !editing}
		<div class="top">
			<div class="heading">
				<h1>Email Design</h1>
				<p>This is how your newsletters look to subscribers.</p>
			</div>
			<Button size="large" on:click={startEditing}>
				Customize design
				{#snippet start()}
					<IconPencil />
				{/snippet}
			</Button>
		</div>
		<div class="view-preview">
			<Preview template={null} theme={null} values={null} />
		</div>
	{:else}
		<div class="editor">
			<div class="left">
				<div class="left-top" class:locked={aiLoading}>
					<TabNav>
						<TabNavItem
							name="theme"
							active={tab === 'theme'}
							onclick={() => (tab = 'theme')}
						>
							Theme
						</TabNavItem>
						<TabNavItem
							name="configuration"
							active={tab === 'configuration'}
							onclick={() => (tab = 'configuration')}
						>
							Configuration
						</TabNavItem>
						<TabNavItem
							name="template"
							active={tab === 'template'}
							onclick={() => (tab = 'template')}
						>
							Template
						</TabNavItem>
						<TabNavItem name="ai" active={tab === 'ai'} onclick={() => (tab = 'ai')}>
							AI Editor
							{#snippet end()}
								{#if aiLoading}<Loader size="small" />{/if}
							{/snippet}
						</TabNavItem>
					</TabNav>
				</div>

				<div class="left-body">
					{#if tab === 'theme'}
						<ThemePicker
							{themes}
							current={savedTheme}
							selected={theme}
							{customized}
							onselect={selectTheme}
						/>
					{:else if tab === 'configuration'}
						{#key resetKey}
							<Configuration theme={activeTheme} {values} onchange={changeValue} />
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
					{:else}
						<AiEditor
							{template}
							{theme}
							{values}
							bind:messages={aiMessages}
							bind:loading={aiLoading}
							onresult={onAiResult}
						/>
					{/if}
				</div>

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
	.top {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 20px;
		padding: 20px 30px;
		border-bottom: 1px solid var(--border);
	}
	h1 {
		margin: 0;
		font-size: 22px;
	}
	.heading p {
		margin: 4px 0 0;
		color: var(--text-light);
	}
	.view-preview {
		flex: 1;
		min-height: 0;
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
