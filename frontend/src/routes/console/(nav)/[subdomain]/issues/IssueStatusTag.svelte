<script lang="ts">
	import type { IssueStatus } from '../../../types';

	interface Props {
		status: IssueStatus;
		/** lower opacity, ex: for unselected options */
		dimmed?: boolean;
		size?: 'x-small' | 'small' | 'medium' | 'large';
	}

	let { status, dimmed = false, size = 'x-small' }: Props = $props();

	const LABELS: Record<IssueStatus, string> = {
		draft: 'Draft',
		scheduled: 'Scheduled',
		sending: 'Sending',
		sent: 'Sent',
		failed: 'Failed'
	};
</script>

<span class="status {size}" class:dimmed>
	<span class="dot {status}"></span>
	{LABELS[status] ?? status}
</span>

<style>
	.status {
		display: inline-flex;
		align-items: center;
		gap: 4px;
		padding: 1px 7px;
		border-radius: 20px;
		background: var(--input, #f3f3f3);
		color: var(--text);
		font-size: 11px;
		line-height: 1.4;
		white-space: nowrap;
	}
	.status.small {
		font-size: 12px;
		padding: 2px 9px;
	}
	.status.medium,
	.status.large {
		font-size: 13px;
		padding: 3px 11px;
	}
	.status.dimmed {
		opacity: 0.45;
	}
	.dot {
		width: 6px;
		height: 6px;
		border-radius: 50%;
	}
	.dot.draft {
		background: var(--text-light);
	}
	.dot.scheduled {
		background: var(--blue, #3b82f6);
	}
	.dot.sending {
		background: var(--orange);
	}
	.dot.sent {
		background: var(--green);
	}
	.dot.failed {
		background: var(--red);
	}
</style>
