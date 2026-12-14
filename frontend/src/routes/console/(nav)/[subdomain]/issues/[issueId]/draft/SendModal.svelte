<script lang="ts">
	import { Modal, Text } from '@hyvor/design/components';
	import Lists from './Lists.svelte';
	import { getI18n } from '../../../../../lib/i18n';
	import { draftIssueEditingStore, draftSendableSubscribersCountStore } from './draftStore';
	import { sendingProfilesStore } from '../../../../../lib/stores/newsletterStore';

	interface Props {
		show: boolean;
		loading?: boolean;
		onconfirm: () => void;
	}

	let { show = $bindable(), loading = false, onconfirm }: Props = $props();

	const I18n = getI18n();

	let profile = $derived(
		$sendingProfilesStore.find((p) => p.id === $draftIssueEditingStore.sending_profile_id)
	);
	let recipients = $derived($draftSendableSubscribersCountStore.count);

	function handleConfirm() {
		onconfirm();
	}
</script>

<Modal
	bind:show
	title={I18n.t('console.issues.draft.sendIssue.title')}
	{loading}
	footer={{
		cancel: { text: I18n.t('console.common.cancel') },
		confirm: {
			text: I18n.t('console.issues.draft.sendIssue.confirmText'),
			props: {
				disabled:
					$draftSendableSubscribersCountStore.loading ||
					$draftIssueEditingStore.lists.length === 0
			}
		}
	}}
	on:cancel={() => (show = false)}
	on:confirm={handleConfirm}
>
	<div class="summary">
		<div class="summary-title">{I18n.t('console.issues.draft.sendIssue.summary.title')}</div>
		<div class="row">
			<span>{I18n.t('console.issues.draft.sendIssue.summary.subject')}</span>
			<div class="value">
				{#if $draftIssueEditingStore.subject}
					{$draftIssueEditingStore.subject}
				{:else}
					<Text light small>
						{I18n.t('console.issues.draft.sendIssue.summary.noSubject')}
					</Text>
				{/if}
			</div>
		</div>
		{#if profile}
			<div class="row">
				<span>{I18n.t('console.issues.draft.sendIssue.summary.from')}</span>
				<div class="value">
					{#if profile.from_name}{profile.from_name}
						&lt;{profile.from_email}&gt;{:else}{profile.from_email}{/if}
				</div>
			</div>
			{#if profile.reply_to_email}
				<div class="row">
					<span>{I18n.t('console.issues.draft.sendIssue.summary.replyTo')}</span>
					<div class="value">{profile.reply_to_email}</div>
				</div>
			{/if}
		{/if}
		<div class="row">
			<span>{I18n.t('console.issues.draft.sendIssue.summary.lists')}</span>
			<div class="value">
				<Lists />
			</div>
		</div>
		<div class="row">
			<span>{I18n.t('console.issues.draft.sendIssue.summary.recipients')}</span>
			<div class="value">
				<strong>
					{I18n.t('console.issues.draft.sendIssue.summary.recipientsValue', {
						count: recipients
					})}
				</strong>
			</div>
		</div>
	</div>

	<p class="warning">{I18n.t('console.issues.draft.sendIssue.content')}</p>
</Modal>

<style>
	.summary {
		border: 1px solid var(--border);
		border-radius: 20px;
		margin-bottom: 15px;
		overflow: hidden;
	}
	.summary-title {
		font-size: 12px;
		font-weight: 600;
		text-transform: uppercase;
		color: var(--text-light);
		padding: 6px 20px;
		background-color: var(--hover);
		border-bottom: 1px solid var(--border);
	}
	.row {
		display: grid;
		grid-template-columns: minmax(90px, 28%) 1fr;
		gap: 10px;
		padding: 10px 20px;
		border-bottom: 1px solid var(--border);
		font-size: 14px;
	}
	.row:last-child {
		border-bottom: none;
	}
	.row > span {
		color: var(--text-light);
	}
	.value {
		min-width: 0;
		word-break: break-word;
	}
	.warning {
		font-size: 13px;
		color: var(--text-light);
		margin: 0;
	}
</style>
