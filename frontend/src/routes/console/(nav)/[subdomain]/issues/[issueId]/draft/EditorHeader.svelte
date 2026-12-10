<script lang="ts">
	import { Button, confirm, toast, Tooltip } from '@hyvor/design/components';
	import IconArrowLeftShort from '@hyvor/icons/IconArrowLeftShort';
	import IconSend from '@hyvor/icons/IconSend';
	import { goto } from '$app/navigation';
	import { consoleUrlWithNewsletter } from '../../../../../lib/consoleUrl';
	import { getI18n } from '../../../../../lib/i18n';
	import { draftIssueEditingStore } from './draftStore';
	import { sendIssue } from '../../../../../lib/actions/issueActions';
	import { canSendIssues, resolvedLicenseStore } from '../../../../../lib/stores/consoleStore';
	import SendAs from './SendAs.svelte';
	import TestEmailModal from './TestEmailModal.svelte';
	import LimitModal from './LimitModal.svelte';

	interface Props {
		onStatusChange: () => void;
	}

	let { onStatusChange }: Props = $props();

	const I18n = getI18n();

	let showTestEmailModal = $state(false);
	let showLimitModal = $state(false);
	let currentLimit = $state(0);
	let exceedAmount = $state(0);

	function validate(): boolean {
		if (!$draftIssueEditingStore.subject || $draftIssueEditingStore.subject.trim() === '') {
			toast.error(I18n.t('console.issues.draft.sendIssue.validate.subject'));
			return false;
		}

		if ($draftIssueEditingStore.lists.length === 0) {
			toast.error(I18n.t('console.issues.draft.sendIssue.validate.lists'));
			return false;
		}

		if ($draftIssueEditingStore.content.trim() === '') {
			toast.error(I18n.t('console.issues.draft.sendIssue.validate.content'));
			return false;
		}

		if (!canSendIssues($resolvedLicenseStore)) {
			toast.error(I18n.t('console.issues.draft.sendIssue.validate.license'));
			return false;
		}

		return true;
	}

	async function handleSend() {
		if (!validate()) {
			return;
		}

		const confirmed = await confirm({
			title: I18n.t('console.issues.draft.sendIssue.title'),
			content: I18n.t('console.issues.draft.sendIssue.content'),
			confirmText: I18n.t('console.issues.draft.sendIssue.confirmText'),
			autoClose: false
		});

		if (confirmed) {
			confirmed.loading();

			sendIssue($draftIssueEditingStore.id)
				.then(() => {
					toast.success(I18n.t('console.issues.draft.sendIssue.success'));
					onStatusChange();
				})
				.catch((e) => {
					if (e.message.includes('would_exceed_limit')) {
						currentLimit = e.data.current_limit || 0;
						exceedAmount = e.data.exceed_amount || 0;
						showLimitModal = true;
					} else {
						toast.error(
							I18n.t('console.issues.draft.sendIssue.failed') + ': ' + e.message
						);
					}
				})
				.finally(() => {
					confirmed.close();
				});
		}
	}
</script>

<div class="header">
	<div class="left">
		<Button
			color="input"
			variant="invisible"
			onclick={() => goto(consoleUrlWithNewsletter('/issues'))}
		>
			{I18n.t('console.issues.draft.header.back')}
			{#snippet start()}
				<IconArrowLeftShort />
			{/snippet}
		</Button>
		<SendAs />
	</div>

	<div class="right">
		<Tooltip text={I18n.t('console.issues.draft.header.sendTestTooltip')}>
			<Button color="input" onclick={() => (showTestEmailModal = true)}>
				{I18n.t('console.issues.draft.header.sendTest')}
			</Button>
		</Tooltip>
		<Tooltip text={I18n.t('console.issues.draft.header.readyToSendTooltip')}>
			<Button onclick={handleSend} disabled={!canSendIssues($resolvedLicenseStore)}>
				{I18n.t('console.issues.draft.header.readyToSend')}
				{#snippet end()}
					<IconSend size={14} />
				{/snippet}
			</Button>
		</Tooltip>
	</div>
</div>

<TestEmailModal bind:show={showTestEmailModal} />
<LimitModal bind:show={showLimitModal} {currentLimit} {exceedAmount} />

<style>
	.header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 15px;
		padding: 8px 20px 8px 10px;
		border-bottom: 1px solid var(--border);
		background-color: var(--box-background);
		flex-shrink: 0;
	}

	.left,
	.right {
		display: flex;
		align-items: center;
		gap: 12px;
	}
</style>
