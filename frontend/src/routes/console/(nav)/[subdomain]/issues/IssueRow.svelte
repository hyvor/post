<script lang="ts">
	import {
		ActionList,
		ActionListItem,
		confirm,
		Dropdown,
		IconButton,
		toast
	} from '@hyvor/design/components';
	import IconThreeDots from '@hyvor/icons/IconThreeDots';
	import IconTrash from '@hyvor/icons/IconTrash';
	import dayjs from 'dayjs';
	import relativeTime from 'dayjs/plugin/relativeTime';
	import { consoleUrlWithNewsletter } from '../../../lib/consoleUrl';
	import type { Issue } from '../../../types';
	import IssueStatusTag from './IssueStatusTag.svelte';
	import { deleteIssue } from '../../../lib/actions/issueActions';
	import { getAppConfig } from '../../../lib/stores/consoleStore';
	import { issueStore } from '../../../lib/stores/newsletterStore';

	dayjs.extend(relativeTime);

	interface Props {
		issue: Issue;
		ondelete?: () => void;
	}

	let { issue, ondelete }: Props = $props();

	let menuOpen = $state(false);

	const date = $derived(
		issue.status === 'sent' && issue.sent_at
			? dayjs.unix(issue.sent_at).format('D MMM YYYY')
			: 'Edited ' + dayjs.unix(issue.updated_at).fromNow()
	);

	const compliance = getAppConfig().compliance;

	function formatRate(value: number | null) {
		// up to 2 decimals, no trailing zeros (99, 2.3, 0.05)
		return +(value ?? 0).toFixed(2);
	}

	/** rates (percentages) are compared with compliance thresholds (fractions) */
	function level(
		value: number | null,
		warning: number,
		error: number
	): 'error' | 'warning' | null {
		if (value === null) return null;
		if (value / 100 >= error) return 'error';
		if (value / 100 >= warning) return 'warning';
		return null;
	}

	// we should keep the labels less or eq to 10. important when translating as well.
	const rates = $derived([
		{ label: 'Recipients', value: issue.total_sends, level: null },
		{ label: 'Delivered', value: issue.delivered_rate, level: null },
		{
			label: 'Bounced',
			value: issue.bounce_rate,
			level: level(
				issue.bounce_rate,
				compliance.bounce_rate_warning,
				compliance.bounce_rate_error
			)
		},
		{ label: 'Unsub.', value: issue.unsubscribe_rate, level: null },
		{
			label: 'Complained',
			value: issue.complaint_rate,
			level: level(
				issue.complaint_rate,
				compliance.complaint_rate_warning,
				compliance.complaint_rate_error
			)
		}
	]);

	async function handleDelete() {
		if (issue.status !== 'draft') return;
		menuOpen = false;

		const confirmed = await confirm({
			title: 'Confirm to delete',
			content: `Are you sure that you want to delete the draft "${issue.subject || '(Subject not set)'}"? This action cannot be undone.`,
			confirmText: 'Delete',
			danger: true
		});

		if (!confirmed) {
			return;
		}

		deleteIssue(issue.id)
			.then(() => {
				toast.success('Issue deleted successfully');
				issueStore.update((issues) => issues.filter((i) => i.id !== issue.id));
				ondelete?.();
			})
			.catch((e) => {
				toast.error(e.message ?? 'Failed to delete the issue');
			});
	}
</script>

<div class="row">
	<a class="issue" href={consoleUrlWithNewsletter(`/issues/${issue.id}`)}>
		<div class="subject">{issue.subject || '(Subject not set)'}</div>
		<div class="meta">
			<IssueStatusTag status={issue.status} />
			<span class="date">{date}</span>
		</div>
	</a>
	<div class="cell rates">
		{#if issue.delivered_rate === null}
			-
		{:else}
			{#each rates as rate, i (rate.label)}
				{#if i > 0}<span class="sep">/</span>{/if}
				<span class="rate">
					<span class={rate.level ?? ''}>
						{#if rate.label === 'Recipients'}
							{issue.total_sends.toLocaleString()}
						{:else}
							{formatRate(rate.value)}<span class="percent">%</span>
						{/if}
					</span>
					<span class="rate-label">{rate.label}</span>
				</span>
			{/each}
		{/if}
	</div>
	<div class="actions">
		<Dropdown bind:show={menuOpen} align="end" width={180}>
			{#snippet trigger()}
				<IconButton variant="invisible" size="small" color="input">
					<IconThreeDots size={16} />
				</IconButton>
			{/snippet}
			{#snippet content()}
				<ActionList>
					<ActionListItem
						type="danger"
						disabled={issue.status !== 'draft'}
						on:select={handleDelete}
					>
						{#snippet start()}
							<IconTrash size={14} />
						{/snippet}
						Delete
						{#snippet description()}
							{#if issue.status !== 'draft'}Only drafts can be deleted{/if}
						{/snippet}
					</ActionListItem>
				</ActionList>
			{/snippet}
		</Dropdown>
	</div>
</div>

<style>
	.row {
		display: grid;
		grid-template-columns: var(--issues-grid);
		align-items: center;
		padding: 0 20px;
		border-radius: var(--box-radius);
	}

	.row:hover {
		background-color: var(--hover);
	}

	.issue {
		padding: 14px 0;
		min-width: 0;
		display: flex;
		flex-direction: column;
		gap: 6px;
	}

	.subject {
		font-weight: 600;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.meta {
		display: flex;
		align-items: center;
		gap: 8px;
	}

	.date {
		color: var(--text-light);
		font-size: 12px;
	}

	.cell {
		font-size: 14px;
	}

	.rates {
		display: flex;
		align-items: center;
	}

	.rate {
		width: 52px;
		display: flex;
		flex-direction: column;
		align-items: center;
	}

	.percent {
		font-size: 0.75em;
	}

	.rate-label {
		font-size: 10px;
		line-height: 1;
		margin-top: 2px;
		color: var(--text-light);
	}

	.sep {
		color: var(--text-light);
		font-size: 11px;
		margin: 0 2px;
	}

	.rate .warning {
		color: var(--orange);
	}

	.rate .error {
		color: var(--red);
	}

	.actions {
		display: flex;
		justify-content: flex-end;
	}

	@media (max-width: 992px) {
		.cell {
			display: none;
		}
	}
</style>
