<script lang="ts">
	import { onMount, onDestroy } from 'svelte';
	import DomainRow from './DomainRow.svelte';
	import { getDomains } from '../../lib/actions/domainActions';
	import type { Domain } from '../../types';
	import { Button, IconMessage, Loader, TextInput } from '@hyvor/design/components';
	import IconSearch from '@hyvor/icons/IconSearch';
	import { getI18n } from '../../lib/i18n';
	import IconDatabase from '@hyvor/icons/IconDatabase';

	const PAGE_SIZE = 25;

	let domains: Domain[] = $state([]);
	let search = $state('');
	let page = $state(0);
	let hasNext = $state(false);
	let searchTimeout: ReturnType<typeof setTimeout> | undefined;
	let loading = $state(false);
	let isInitialLoad = true;
	let checkInterval: number;
	let currentInterval = 30 * 1000; // Start with 30 seconds
	const MAX_INTERVAL = 3 * 60 * 1000; // Max 3 minutes

	const I18n = getI18n();

	export function refreshDomains(refresh = false) {
		if (!refresh && isInitialLoad) loading = true;
		// one extra row tells us if there is a next page
		getDomains({ search, limit: PAGE_SIZE + 1, offset: page * PAGE_SIZE })
			.then((res) => {
				hasNext = res.length > PAGE_SIZE;
				domains = res.slice(0, PAGE_SIZE);
				// If all domains are verified, reset the interval
				if (
					!res.some(
						(domain) =>
							domain.relay_status === 'pending' || domain.relay_status === 'warning'
					)
				) {
					currentInterval = 30 * 1000;
				}
			})
			.catch((error: any) => {
				console.error('Failed to load domains:', error);
			})
			.finally(() => {
				loading = false;
				isInitialLoad = false;
			});
	}

	function onSearch() {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => {
			page = 0;
			refreshDomains(true);
		}, 300);
	}

	function goTo(newPage: number) {
		page = newPage;
		refreshDomains(true);
	}

	function startVerificationChecks() {
		refreshDomains();

		checkInterval = window.setInterval(() => {
			// Only refresh if there are unverified domains
			if (
				domains.some(
					(domain) =>
						domain.relay_status === 'pending' || domain.relay_status === 'warning'
				)
			) {
				refreshDomains();
				currentInterval = Math.min(currentInterval * 2, MAX_INTERVAL);
			}
		}, currentInterval);
	}

	onMount(() => {
		startVerificationChecks();
	});

	onDestroy(() => {
		if (checkInterval) {
			clearInterval(checkInterval);
		}
		clearTimeout(searchTimeout);
	});
</script>

<div class="domain-list">
	<div class="search">
		<TextInput
			placeholder="Search domains"
			bind:value={search}
			oninput={onSearch}
			size="small"
			block
		>
			{#snippet start()}
				<IconSearch size={12} />
			{/snippet}
		</TextInput>
	</div>

	{#if loading}
		<Loader full />
	{:else if domains.length === 0}
		{#if search}
			<IconMessage message="No domains match your search" icon={IconDatabase} />
		{:else}
			<IconMessage message={I18n.t('console.domains.firstDomain')} icon={IconDatabase} />
		{/if}
	{:else}
		{#each domains as domain (domain.id)}
			<DomainRow {domain} onDelete={refreshDomains} />
		{/each}
	{/if}

	{#if page > 0 || hasNext}
		<div class="pagination">
			<Button size="small" color="input" disabled={page === 0} onclick={() => goTo(page - 1)}>
				Previous
			</Button>
			<span class="page">Page {page + 1}</span>
			<Button size="small" color="input" disabled={!hasNext} onclick={() => goTo(page + 1)}>
				Next
			</Button>
		</div>
	{/if}
</div>

<style>
	.search {
		margin-bottom: 16px;
		max-width: 320px;
	}

	.pagination {
		display: flex;
		align-items: center;
		justify-content: center;
		gap: 12px;
		padding-top: 20px;
	}

	.page {
		font-size: 14px;
		color: var(--text-light);
	}

	.domain-list {
		display: flex;
		flex-direction: column;
		padding: 20px 30px;
		flex: 1;
	}
</style>
