<script lang="ts">
	import {
		ActionList,
		ActionListItem,
		Button,
		Dropdown,
		IconButton,
		Modal,
		SplitControl,
		Tooltip,
		toast
	} from '@hyvor/design/components';
	import { deleteDomain, verifyDomain } from '../../lib/actions/domainActions';
	import type { Domain } from '../../types';
	import DeleteDomainModal from './DeleteDomainModal.svelte';
	import DnsRecordsModal from './DnsRecordsModal.svelte';
	import IconTrash from '@hyvor/icons/IconTrash';
	import IconThreeDots from '@hyvor/icons/IconThreeDots';
	import IconGlobe from '@hyvor/icons/IconGlobe';
	import IconListUl from '@hyvor/icons/IconListUl';
	import IconArrowClockwise from '@hyvor/icons/IconArrowClockwise';
	import IconExclamationCircle from '@hyvor/icons/IconExclamationCircle';
	import DomainStatusTag from './DomainStatusTag.svelte';
	import RelativeTime from '../../@components/utils/RelativeTime.svelte';

	interface Props {
		domain: Domain;
		onDelete: () => void;
	}

	let { domain, onDelete }: Props = $props();

	let loading = $state(false);
	let menuOpen = $state(false);
	let showDnsRecords = $state(false);
	let showDelete = $state(false);
	let showVerificationDebug = $state(false);
	let verificationDebug: null | Record<string, string> = $state(null);

	const needsAttention = $derived(
		domain.relay_status === 'pending' || domain.relay_status === 'warning'
	);

	function handleDelete() {
		loading = true;

		deleteDomain(domain.id)
			.then(() => {
				toast.success('Domain deleted successfully');
				showDelete = false;
				onDelete();
			})
			.catch((error: any) => {
				toast.error(error?.message || 'Failed to delete domain');
			})
			.finally(() => {
				loading = false;
			});
	}

	function handleVerify() {
		loading = true;
		const toastId = toast.loading('Verifying ' + domain.domain + '...');
		verifyDomain(domain.id)
			.then((res) => {
				domain = res.domain;
				if (res.domain.relay_status !== 'active') {
					verificationDebug = res.data.debug;
					showVerificationDebug = true;
				} else {
					toast.success('Verification Successful');
				}
			})
			.catch((error: any) => {
				toast.error(error?.message || 'Failed to verify domain');
			})
			.finally(() => {
				toast.close(toastId);
				loading = false;
			});
	}

	function openDelete() {
		menuOpen = false;
		showDelete = true;
	}
</script>

<div class="domain-row">

	<div class="domain-info">
		<div class="domain-name">{domain.domain}</div>
		<div class="meta">
			<DomainStatusTag
				status={domain.relay_status}
				size="small"
				bind:showVerificationDebug
			/>
			{#if needsAttention && domain.relay_last_checked_at}
				<span class="checked">
					Checked <RelativeTime unix={domain.relay_last_checked_at} />
				</span>
			{/if}
			{#if needsAttention && domain.relay_error_message}
				<Tooltip text={domain.relay_error_message} position="bottom">
					<span class="error">
						<IconExclamationCircle size={12} />
						<span class="error-text">{domain.relay_error_message}</span>
					</span>
				</Tooltip>
			{/if}
		</div>
	</div>

	<div class="actions">
		{#if domain.relay_status === 'pending'}
			<Button
				size="small"
				color="blue"
				variant="fill-light"
				on:click={handleVerify}
				{loading}
			>
				{#snippet start()}
					<IconArrowClockwise size={12} />
				{/snippet}
				Verify
			</Button>
		{/if}
		<Button size="small" color="input" on:click={() => (showDnsRecords = true)}>
			{#snippet start()}
				<IconListUl size={12} />
			{/snippet}
			DNS Records
		</Button>
		<Dropdown bind:show={menuOpen} align="end" width={160}>
			{#snippet trigger()}
				<IconButton variant="invisible" size="small" color="input">
					<IconThreeDots size={16} />
				</IconButton>
			{/snippet}
			{#snippet content()}
				<ActionList>
					<ActionListItem type="danger" on:select={openDelete}>
						{#snippet start()}
							<IconTrash size={14} />
						{/snippet}
						Delete
					</ActionListItem>
				</ActionList>
			{/snippet}
		</Dropdown>
	</div>
</div>

{#if showVerificationDebug}
	<Modal
		title="Verification Status"
		footer={{ confirm: false, cancel: { text: 'Close' } }}
		on:cancel={() => (showVerificationDebug = false)}
		closeOnOutsideClick={false}
		closeOnEscape={false}
		show={true}
	>
		<p>
			{#if domain.relay_status === 'suspended'}
				Domain <strong>{domain.domain}</strong> is suspended. Please contact support for more
				information.
			{:else if domain.relay_status === 'warning'}
				Domain <strong>{domain.domain}</strong> is put on warning status. Please check the DNS
				records and ensure they are correct. Please contact support for more information.
			{:else if domain.relay_status === 'pending'}
				Domain verification for <strong>{domain.domain}</strong> is in pending status. Please
				note that it may take up to 72 hours for the changes to take effect.
			{:else}
				Domain verification for <strong>{domain.domain}</strong> is in active status.
			{/if}
		</p>
		{#if verificationDebug}
			<SplitControl label="Debug Information" column>
				<pre>{JSON.stringify(verificationDebug, null, 2)}</pre>
			</SplitControl>
		{/if}
	</Modal>
{/if}

<DnsRecordsModal {domain} bind:show={showDnsRecords} />
<DeleteDomainModal {domain} bind:show={showDelete} {loading} onconfirm={handleDelete} />

<style>
	.domain-row {
		display: flex;
		align-items: center;
		gap: 14px;
		padding: 12px 16px;
		border-radius: var(--box-radius);
	}

	.domain-row:hover {
		background-color: var(--hover);
	}

	.icon.active {
		background-color: var(--green-light);
		color: var(--green-dark);
	}

	.icon.warning {
		background-color: var(--orange-light);
		color: var(--orange-dark);
	}

	.icon.suspended {
		background-color: var(--red-light);
		color: var(--red-dark);
	}

	.domain-info {
		flex: 1;
		min-width: 0;
		display: flex;
		flex-direction: column;
		gap: 5px;
	}

	.domain-name {
		font-weight: 600;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.meta {
		display: flex;
		align-items: center;
		gap: 8px;
		font-size: 12px;
		color: var(--text-light);
		min-width: 0;
	}

	.checked {
		white-space: nowrap;
	}

	.error {
		display: inline-flex;
		align-items: center;
		gap: 4px;
		color: var(--orange-dark);
		min-width: 0;
		max-width: 360px;
	}

	.error-text {
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.actions {
		display: flex;
		align-items: center;
		gap: 6px;
		flex-shrink: 0;
	}

	pre {
		white-space: pre-wrap;
	}
</style>
