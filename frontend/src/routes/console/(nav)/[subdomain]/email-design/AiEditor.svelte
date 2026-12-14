<script lang="ts">
	import { Button, Loader, Textarea, toast } from '@hyvor/design/components';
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
		/** called with the AI's updated draft. Nothing is saved. */
		onresult: (template: string, values: VariableValues) => void;
	}

	let {
		template,
		theme,
		values,
		messages = $bindable(),
		loading = $bindable(),
		onresult
	}: Props = $props();

	let input = $state('');
	let list: HTMLDivElement | undefined = $state();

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

	async function send(text = input) {
		text = text.trim();
		if (!text || loading) return;

		input = '';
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
		}
	}

	function onkeydown(e: KeyboardEvent) {
		if (e.key === 'Enter' && !e.shiftKey) {
			e.preventDefault();
			send();
		}
	}
</script>

<div class="wrap">
	<div class="messages" bind:this={list}>
		{#if messages.length === 0}
			<div class="intro">
				<p>
					Describe how you want your email to look. The AI can edit the template code and
					the theme settings. Changes only show in the preview until you click Save.
				</p>
				<div class="examples">
					{#each examples as example}
						<button onclick={() => send(example)} disabled={loading}>{example}</button>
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
					<strong>The AI is working on your request…</strong>
					<div class="sub">
						This can take a few seconds. Other sections are disabled meanwhile.
					</div>
				</div>
			</div>
		{/if}
	</div>

	<div class="input">
		<Textarea
			bind:value={input}
			placeholder="e.g., Make the heading bigger and use a green accent color"
			rows={3}
			block
			disabled={loading}
			on:keydown={onkeydown}
		/>
		<div class="send">
			<span class="hint">Enter to send, Shift+Enter for a new line</span>
			<Button on:click={() => send()} disabled={loading || !input.trim()}>Send</Button>
		</div>
	</div>
</div>

<style>
	.wrap {
		display: flex;
		flex-direction: column;
		height: 100%;
		min-height: 0;
		gap: 15px;
	}
	.messages {
		flex: 1;
		overflow: auto;
		display: flex;
		flex-direction: column;
		gap: 10px;
		min-height: 0;
	}
	.intro {
		color: var(--text-light);
		font-size: 14px;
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
		padding: 10px 14px;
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
		gap: 14px;
		padding: 14px 16px;
		border-radius: var(--box-radius);
		background: var(--accent-lightest);
		border: 1px dashed var(--accent);
		font-size: 14px;
	}
	.sub {
		color: var(--text-light);
		font-size: 13px;
	}
	.send {
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin-top: 8px;
	}
	.hint {
		font-size: 12px;
		color: var(--text-light);
	}
</style>
