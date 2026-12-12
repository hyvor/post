<script lang="ts">
	import { ActionList, ActionListItem, Button, Dropdown } from '@hyvor/design/components';
	import IconChevronDown from '@hyvor/icons/IconChevronDown';
	import type { IssueStats, IssueStatus } from '../../../types';
	import IssueStatusTag from './IssueStatusTag.svelte';

	interface Props {
		status: IssueStatus | null;
		stats: IssueStats | null;
	}

	let { status = $bindable(), stats }: Props = $props();

	let show = $state(false);

	const STATUSES: (keyof IssueStats)[] = ['draft', 'scheduled', 'sending', 'sent'];

	const total = $derived(stats ? Object.values(stats).reduce((a, b) => a + b, 0) : null);

	function select(s: IssueStatus | null) {
		status = s;
		show = false;
	}
</script>

<Dropdown bind:show align="end" width={220}>
	{#snippet trigger()}
		<Button color="input" size="small">
			{#snippet start()}
				<span class="name">Status</span>
			{/snippet}
			<span class="value">
				{#if status}
					<IssueStatusTag {status} />
				{:else}
					Any
				{/if}
			</span>
			{#snippet end()}
				<IconChevronDown size={10} />
			{/snippet}
		</Button>
	{/snippet}

	{#snippet content()}
		<ActionList>
			<ActionListItem selected={status === null} on:select={() => select(null)}>
				<span class="option">
					Any
					{#if total !== null}<span class="count">{total}</span>{/if}
				</span>
			</ActionListItem>
			{#each STATUSES as s (s)}
				<ActionListItem selected={status === s} on:select={() => select(s)}>
					<span class="option">
						<IssueStatusTag status={s} />
						{#if stats}<span class="count">{stats[s]}</span>{/if}
					</span>
				</ActionListItem>
			{/each}
		</ActionList>
	{/snippet}
</Dropdown>

<style>
	.value {
		font-weight: normal;
		font-size: 13px;
	}
	.option {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		width: 100%;
	}
	.count {
		color: var(--text-light);
		font-size: 12px;
	}
</style>
