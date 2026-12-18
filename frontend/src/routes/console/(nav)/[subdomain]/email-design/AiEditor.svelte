<script lang="ts">
	import { IconButton, Loader, TextInput, toast } from '@hyvor/design/components';
	import IconArrowUp from '@hyvor/icons/IconArrowUp';
	import IconArrowsAngleContract from '@hyvor/icons/IconArrowsAngleContract';
	import IconArrowsAngleExpand from '@hyvor/icons/IconArrowsAngleExpand';
	import IconChevronDown from '@hyvor/icons/IconChevronDown';
	import IconChevronUp from '@hyvor/icons/IconChevronUp';
	import IconStars from '@hyvor/icons/IconStars';
	import { tick } from 'svelte';
	import { aiEditTemplate } from '../../../../(tools)/design/lib/actions/templateActions';
	import type { VariableValues } from './design';

	export interface AiChatMessage {
		role: 'user' | 'assistant';
		text: string;
		error?: boolean;
	}

	interface Props {
		template: string;
		theme: string;
		values: VariableValues;
		messages: AiChatMessage[];
		loading: boolean;
		/** fills the editing section instead of sitting as a compact bar above the footer */
		expanded: boolean;
		/** called with the AI's updated draft. Nothing is saved. */
		onresult: (template: string, values: VariableValues) => void;
	}

	let {
		template,
		theme,
		values,
		messages = $bindable(),
		loading = $bindable(),
		expanded = $bindable(),
		onresult
	}: Props = $props();

	let input = $state('');
	let list: HTMLDivElement | undefined = $state();
	let inputEl: HTMLInputElement | undefined = $state();

	// in the compact bar, the conversation can be folded away
	let showConversation = $state(true);

	const hasConversation = $derived(messages.length > 0 || loading);
	const conversationVisible = $derived(expanded || (hasConversation && showConversation));

	const examples = [
		'Make the design more minimal',
		'Use a darker color palette',
		'Add a bold header with the newsletter name',
		'Increase the text size and line height'
	];

	async function scrollDown() {
		await tick();
		list?.scrollTo({ top: list.scrollHeight, behavior: 'smooth' });
	}

	$effect(() => {
		// keep the latest message in view when the conversation opens or the layout changes
		if (conversationVisible || expanded) scrollDown();
	});

	async function send(text = input) {
		text = text.trim();
		if (!text || loading) return;

		input = '';
		showConversation = true;
		messages = [...messages, { role: 'user', text }];
		loading = true;
		scrollDown();

		try {
			const res = await aiEditTemplate(text, template, theme, values);
			messages = [...messages, { role: 'assistant', text: res.message || 'Done.' }];
			onresult(res.template, res.theme_variables);
		} catch (e: any) {
			messages = [...messages, { role: 'assistant', text: e.message, error: true }];
			toast.error(e.message);
		} finally {
			loading = false;
			scrollDown();
			await tick();
			inputEl?.focus();
		}
	}

	function onkeydown(e: KeyboardEvent) {
		if (e.key === 'Enter' && !e.shiftKey) {
			e.preventDefault();
			send();
		}
		if (e.key === 'Escape' && expanded) {
			expanded = false;
		}
	}
</script>

<div class="ai" class:expanded>
	{#if expanded || hasConversation}
		<div class="head">
			<span class="label">
				<IconStars size={14} />
				AI Editor
				{#if !expanded && messages.length > 0}
					<span class="count">{messages.length}</span>
				{/if}
			</span>
			<span class="actions">
				{#if !expanded}
					<IconButton
						size="small"
						color="gray"
						variant="invisible"
						aria-label={showConversation ? 'Hide conversation' : 'Show conversation'}
						onclick={() => (showConversation = !showConversation)}
					>
						{#if showConversation}<IconChevronDown size={12} />{:else}<IconChevronUp
								size={12}
							/>{/if}
					</IconButton>
				{/if}
			</span>
		</div>
	{/if}

	{#if conversationVisible}
		<div class="messages" bind:this={list}>
			{#if messages.length === 0 && !loading}
				<div class="intro">
					<p>
						Describe how you want your email to look. The AI can edit the template code
						and the theme settings. Changes only show in the preview until you click
						Save.
					</p>
					<div class="examples">
						{#each examples as example}
							<button onclick={() => send(example)} disabled={loading}>
								{example}
							</button>
						{/each}
					</div>
				</div>
			{/if}

			{#each messages as message}
				<div class="message {message.role}" class:error={message.error}>
					{message.text}
				</div>
			{/each}

			{#if loading}
				<div class="processing">
					<Loader size="small" />
					<div>
						<strong>Working on it…</strong>
						<span class="sub">
							This can take a few seconds. Other sections are locked meanwhile.
						</span>
					</div>
				</div>
			{/if}
		</div>
	{/if}

	<div class="input-row">
		<TextInput
			bind:value={input}
			bind:input={inputEl}
			placeholder="Ask AI to change the design…"
			disabled={loading}
			{onkeydown}
			block
		>
			{#snippet start()}
				<IconStars size={14} />
			{/snippet}
		</TextInput>
		<IconButton aria-label="Send" onclick={() => send()} disabled={loading || !input.trim()}>
			<IconArrowUp size={14} />
		</IconButton>
		<IconButton
			color="gray"
			variant="outline"
			aria-label={expanded ? 'Collapse AI editor' : 'Expand AI editor'}
			title={expanded ? 'Collapse' : 'Expand'}
			onclick={() => (expanded = !expanded)}
		>
			{#if expanded}
				<IconArrowsAngleContract size={13} />
			{:else}
				<IconArrowsAngleExpand size={13} />
			{/if}
		</IconButton>
	</div>
</div>

<style>
	.ai {
		display: flex;
		flex-direction: column;
		border-top: 1px solid var(--border);
		background: var(--box-background, #fff);
		min-height: 0;
	}
	.ai.expanded {
		flex: 1;
		border-top: none;
	}
	.head {
		display: flex;
		align-items: center;
		justify-content: space-between;
		padding: 8px 20px 0;
		font-size: 13px;
		font-weight: 600;
		color: var(--text-light);
	}
	.expanded .head {
		padding-top: 14px;
	}
	.label {
		display: inline-flex;
		align-items: center;
		gap: 6px;
	}
	.count {
		font-size: 11px;
		font-weight: 500;
		padding: 0 6px;
		border-radius: 10px;
		background: var(--hover);
	}
	.messages {
		overflow: auto;
		display: flex;
		flex-direction: column;
		gap: 8px;
		padding: 10px 20px 4px;
		max-height: 220px;
		min-height: 0;
	}
	.expanded .messages {
		flex: 1;
		max-height: none;
		padding-top: 14px;
	}
	.intro {
		color: var(--text-light);
		font-size: 14px;
	}
	.intro p {
		margin: 0;
	}
	.examples {
		display: flex;
		flex-direction: column;
		gap: 8px;
		margin-top: 15px;
	}
	.examples button {
		text-align: left;
		padding: 8px 14px;
		border: 1px solid var(--border);
		border-radius: var(--box-radius);
		cursor: pointer;
		color: var(--text);
	}
	.examples button:hover:not(:disabled) {
		background: var(--hover);
	}
	.message {
		padding: 8px 12px;
		border-radius: var(--box-radius);
		max-width: 90%;
		white-space: pre-wrap;
		font-size: 14px;
	}
	.message.user {
		align-self: flex-end;
		background: var(--accent-light);
	}
	.message.assistant {
		align-self: flex-start;
		background: var(--hover);
	}
	.message.error {
		background: var(--red-light);
		color: var(--red);
	}
	.processing {
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 10px 14px;
		border-radius: var(--box-radius);
		background: var(--accent-lightest);
		border: 1px dashed var(--accent);
		font-size: 14px;
	}
	.sub {
		display: block;
		color: var(--text-light);
		font-size: 12px;
	}
	.input-row {
		display: flex;
		align-items: center;
		gap: 8px;
		padding: 10px 20px;
	}
	.input-row :global(.input-wrap),
	.input-row :global(input) {
		min-width: 0;
	}
</style>
