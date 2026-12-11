<script lang="ts">
	import { Button, toast, Tooltip } from '@hyvor/design/components';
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
	import SendModal from './SendModal.svelte';
	import { updateNewsletterStore } from '../../../../../lib/stores/newsletterStore';

	interface Props {
		onStatusChange: () => void;
	}

	let { onStatusChange }: Props = $props();

	const I18n = getI18n();

	let showTestEmailModal = $state(false);
	let showLimitModal = $state(false);
	let showSendModal = $state(false);
	let sending = $state(false);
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

	function handleSend() {
		if (!validate()) {
			return;
		}

		showSendModal = true;
	}

	function confirmSend(sendingDuration: string | null) {
		sending = true;

		sendIssue($draftIssueEditingStore.id, sendingDuration)
			.then(() => {
				// remember the strategy for the next issue
				updateNewsletterStore({ sending_duration: sendingDuration });
				showSendModal = false;
				toast.success(I18n.t('console.issues.draft.sendIssue.success'));
				onStatusChange();
			})
			.catch((e) => {
				showSendModal = false;
				if (e.message.includes('would_exceed_limit')) {
					currentLimit = e.data.current_limit || 0;
					exceedAmount = e.data.exceed_amount || 0;
					showLimitModal = true;
				} else {
					toast.error(I18n.t('console.issues.draft.sendIssue.failed') + ': ' + e.message);
				}
			})
			.finally(() => {
				sending = false;
			});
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
	</div>

	<div class="center">
		<SendAs />
	</div>

	<div class="right">
		<Tooltip text={I18n.t('console.issues.draft.header.sendTestTooltip')} position="bottom">
			<Button color="input" onclick={() => (showTestEmailModal = true)}>
				{I18n.t('console.issues.draft.header.sendTest')}
			</Button>
		</Tooltip>
		<Tooltip text={I18n.t('console.issues.draft.header.readyToSendTooltip')} position="bottom">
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
<SendModal bind:show={showSendModal} loading={sending} onconfirm={confirmSend} />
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
	.center,
	.right {
		display: flex;
		align-items: center;
		gap: 12px;
		flex: 1;
	}

	.center {
		justify-content: center;
	}

	.right {
		justify-content: flex-end;
	}
</style>
