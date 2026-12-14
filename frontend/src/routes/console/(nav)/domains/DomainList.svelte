<script lang="ts">
	import { onMount, onDestroy } from 'svelte';
	import DomainRow from './DomainRow.svelte';
	import { getDomains } from '../../lib/actions/domainActions';
	import type { Domain } from '../../types';
	import { IconMessage, LoadButton, Loader } from '@hyvor/design/components';
	import { getI18n } from '../../lib/i18n';
	import IconDatabase from '@hyvor/icons/IconDatabase';

	const PAGE_SIZE = 25;
	const MAX_LIMIT = 100; // API max

	let domains: Domain[] = $state([]);
	let hasMore = $state(false);
	let loadingMore = $state(false);
	let searchTimeout: ReturnType<typeof setTimeout> | undefined;
	let { search = '' }: { search?: string } = $props();
	let firstSearch = true;
	let loading = $state(false);
	let isInitialLoad = true;
	let checkInterval: number;
	let currentInterval = 30 * 1000; // Start with 30 seconds
	const MAX_INTERVAL = 3 * 60 * 1000; // Max 3 minutes

	const I18n = getI18n();

	function loadMore() {
		loadingMore = true;
		getDomains({ search, limit: PAGE_SIZE, offset: domains.length })
			.then((res) => {
				domains = [...domains, ...res];
				hasMore = res.length === PAGE_SIZE;
			})
			.catch((error: any) => {
				console.error('Failed to load domains:', error);
			})
			.finally(() => {
				loadingMore = false;
			});
	}

	/**
	 * Reloads from the start. Keeps as many rows as already loaded (up to the API max),
	 * so polling / add / delete do not collapse the list back to the first page.
	 * `reset` (search changes) goes back to the first page.
	 */
	export function refreshDomains(reset = false) {
		if (isInitialLoad) loading = true;
		const limit = reset ? PAGE_SIZE : Math.min(Math.max(domains.length, PAGE_SIZE), MAX_LIMIT);
		getDomains({ search, limit, offset: 0 })
			.then((res) => {
				domains = res;
				hasMore = res.length === limit;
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

	$effect(() => {
		search;
		if (firstSearch) {
			firstSearch = false;
			return;
		}
		clearTimeout(searchTimeout);
		loading = true;
		searchTimeout = setTimeout(() => refreshDomains(true), 300);
	});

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
			<DomainRow {domain} onDelete={() => refreshDomains()} />
		{/each}
		<LoadButton text={'Load more'} loading={loadingMore} show={hasMore} on:click={loadMore} />
	{/if}
</div>

<style>
	.domain-list {
		display: flex;
		flex-direction: column;
		gap: 2px;
		padding: 14px 24px;
		flex: 1;
		min-height: 0;
		overflow-y: auto;
	}
</style>
