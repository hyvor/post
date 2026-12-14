<script lang="ts">
	import { Button, TextInput } from '@hyvor/design/components';
	import SingleBox from '../../@components/content/SingleBox.svelte';
	import CreateDomainModal from './CreateDomainModal.svelte';
	import DomainList from './DomainList.svelte';
	import { getI18n } from '../../lib/i18n';
	import IconPlus from '@hyvor/icons/IconPlus';
	import IconSearch from '@hyvor/icons/IconSearch';

	let showCreateModal = $state(false);
	let search = $state('');
	let domainList: DomainList = $state({} as DomainList);

	function handleCreate() {
		domainList.refreshDomains();
	}

	const I18n = getI18n();
</script>

<SingleBox>
	<div class="content">
		<div class="header">
			<div class="left">
				<div class="title">Domains</div>
				<div class="note">Add custom domains to be used in sending profiles.</div>
			</div>

			<div class="right">
				<TextInput
					placeholder="Search domains"
					bind:value={search}
					size="medium"
					class="search"
					block={false}
				>
					{#snippet start()}
						<IconSearch size={14} />
					{/snippet}
				</TextInput>
				<Button on:click={() => (showCreateModal = true)}>
					{I18n.t('console.domains.addDomain')}

					{#snippet end()}
						<IconPlus size={14} />
					{/snippet}
				</Button>
			</div>
		</div>
		<DomainList bind:this={domainList} {search} />
	</div>
</SingleBox>

<CreateDomainModal bind:show={showCreateModal} onCreate={handleCreate} />

<style>
	.content {
		display: flex;
		flex-direction: column;
		flex: 1;
		min-height: 0;
	}

	.header {
		display: flex;
		padding: 20px 40px;
		border-bottom: 1px solid var(--border);
	}

	.left {
		flex: 1;
	}

	.right {
		flex: 1;
		display: flex;
		align-items: center;
		gap: 6px;
		justify-content: flex-end;
	}

	.title {
		font-size: 18px;
		font-weight: 600;
	}

	.note {
		margin-top: 2px;
		font-size: 14px;
		color: var(--text-light);
	}
</style>
