<script lang="ts">
	import {
		ActionList,
		ActionListItem,
		Button,
		Dropdown,
		Loader,
		TextInput
	} from '@hyvor/design/components';
	import IconChevronDown from '@hyvor/icons/IconChevronDown';
	import IconSearch from '@hyvor/icons/IconSearch';
	import { onDestroy } from 'svelte';
	import { getDomains } from '../../../../lib/actions/domainActions';
	import type { Domain } from '../../../../types';

	/** the domain is only identified by id and name until it is picked from the list */
	export type SelectedDomain = Pick<Domain, 'id' | 'domain'>;

	interface Props {
		username: string;
		domain: SelectedDomain | null;
		inputState?: 'default' | 'error';
		disabled?: boolean;
		input?: HTMLInputElement;
		onblur?: () => void;
	}

	let {
		username = $bindable(),
		domain = $bindable(),
		inputState = 'default',
		disabled = false,
		input = $bindable(),
		onblur
	}: Props = $props();

	const LIMIT = 25;

	let show = $state(false);
	let search = $state('');
	let domains: Domain[] = $state([]);
	let loading = $state(false);
	let loaded = $state(false);
	let searchTimeout: ReturnType<typeof setTimeout> | undefined;
	let requestId = 0;

	function load() {
		const id = ++requestId;
		loading = true;
		getDomains({ search, verified: true, limit: LIMIT })
			.then((res) => {
				if (id !== requestId) return;
				domains = res;
			})
			.catch(() => {
				if (id !== requestId) return;
				domains = [];
			})
			.finally(() => {
				if (id !== requestId) return;
				loading = false;
				loaded = true;
			});
	}

	function onSearchInput() {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(load, 300);
	}

	function select(d: Domain) {
		domain = { id: d.id, domain: d.domain };
		show = false;
	}

	$effect(() => {
		if (show) {
			search = '';
			load();
		}
	});

	onDestroy(() => clearTimeout(searchTimeout));
</script>

<div class="from-email">
	<div class="username">
		<TextInput
			placeholder="newsletter"
			bind:value={username}
			bind:input
			state={inputState}
			{disabled}
			{onblur}
			block
			autocomplete="off"
		/>
	</div>
	<span class="at">@</span>
	<div class="domain">
		<Dropdown bind:show align="end" width={300}>
			{#snippet trigger()}
				<Button color="input" {disabled} block>
					<span class="domain-name" class:placeholder={!domain}>
						{domain?.domain ?? 'Select a domain'}
					</span>
					{#snippet end()}
						<IconChevronDown size={10} />
					{/snippet}
				</Button>
			{/snippet}
			{#snippet content()}
				<div class="search">
					<TextInput
						size="small"
						placeholder="Search domains"
						bind:value={search}
						oninput={onSearchInput}
						block
					>
						{#snippet start()}
							<IconSearch size={12} />
						{/snippet}
					</TextInput>
				</div>
				<div class="list">
					{#if loading && !loaded}
						<div class="state"><Loader size="small" /></div>
					{:else if domains.length === 0}
						<div class="state">
							{search ? 'No domains found' : 'No verified domains yet'}
						</div>
					{:else}
						<ActionList>
							{#each domains as d (d.id)}
								<ActionListItem
									selected={domain?.id === d.id}
									on:select={() => select(d)}
								>
									{d.domain}
								</ActionListItem>
							{/each}
						</ActionList>
						{#if domains.length === LIMIT}
							<div class="state hint">
								Showing the first {LIMIT}. Search to narrow down.
							</div>
						{/if}
					{/if}
				</div>
			{/snippet}
		</Dropdown>
	</div>
</div>

<style>
	.from-email {
		display: flex;
		align-items: center;
		gap: 8px;
	}

	.username {
		flex: 1;
		min-width: 0;
	}

	.domain {
		flex: 1;
		min-width: 0;
	}

	.domain :global(button) {
		justify-content: space-between;
	}

	.at {
		color: var(--text-light);
	}

	.domain-name {
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
		font-weight: normal;
	}

	.domain-name.placeholder {
		color: var(--text-light);
	}

	.search {
		padding: 8px;
		border-bottom: 1px solid var(--border);
	}

	.list {
		max-height: 240px;
		overflow: auto;
	}

	.state {
		display: flex;
		justify-content: center;
		padding: 16px;
		font-size: 14px;
		color: var(--text-light);
	}

	.hint {
		font-size: 12px;
		padding: 8px;
	}
</style>
