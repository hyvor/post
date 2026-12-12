<script lang="ts">
	import IconSend from '@hyvor/icons/IconSend';
	import IconPlus from '@hyvor/icons/IconPlus';
	import IconSearch from '@hyvor/icons/IconSearch';
	import { issueStore } from '../../../lib/stores/newsletterStore.js';
	import CreateIssueButton from './CreateIssueButton.svelte';
	import SingleBox from '../../../@components/content/SingleBox.svelte';
	import IssueRow from './IssueRow.svelte';
	import StatusFilter from './StatusFilter.svelte';
	import { onMount } from 'svelte';
	import { getIssues, getIssueStats } from '../../../lib/actions/issueActions.js';
	import { LoadButton, Loader, TextInput } from '@hyvor/design/components';
	import { getI18n } from '../../../lib/i18n.js';
	import type { IssueStats, IssueStatus } from '../../../types.js';

	const I18n = getI18n();
	const ISSUES_PER_PAGE = 25;

	let loading = $state(true);
	let hasMore = $state(true);
	let loadingMore = $state(false);

	let status = $state<IssueStatus | null>(null);
	let search = $state('');
	let stats = $state<IssueStats | null>(null);

	const isFiltered = $derived(status !== null || search.trim() !== '');
	const hasIssues = $derived(stats ? Object.values(stats).some((c) => c > 0) : true);

	let requestId = 0;

	function load(more = false) {
		const id = ++requestId;
		more ? (loadingMore = true) : (loading = true);

		getIssues(ISSUES_PER_PAGE, more ? $issueStore.length : 0, {
			status,
			search: search.trim()
		})
			.then((data) => {
				if (id !== requestId) return; // a newer request superseded this one
				$issueStore = more ? [...$issueStore, ...data] : data;
				hasMore = data.length === ISSUES_PER_PAGE;
			})
			.catch(() => {})
			.finally(() => {
				if (id !== requestId) return;
				loading = false;
				loadingMore = false;
			});
	}

	function loadStats() {
		getIssueStats()
			.then((s) => (stats = s))
			.catch(() => {});
	}

	let initialized = false;
	let searchTimeout: ReturnType<typeof setTimeout> | undefined;
	let lastSearch = '';

	// reload on filter / search changes (the first run is the initial load, done in onMount)
	$effect(() => {
		status;
		search;
		if (!initialized) {
			initialized = true;
			return;
		}

		clearTimeout(searchTimeout);
		if (search !== lastSearch) {
			// debounce only typing; status changes reload immediately
			lastSearch = search;
			searchTimeout = setTimeout(() => load(), 300);
		} else {
			load();
		}
		return () => clearTimeout(searchTimeout);
	});

	onMount(() => {
		load();
		loadStats();
	});
</script>

<SingleBox>
	<div class="issues">
		{#if !hasIssues && !isFiltered && !loading}
			<div class="create-first">
				<IconSend size={60} />
				<div class="message">
					{I18n.t('console.issues.noIssuesSent')}
				</div>
				<CreateIssueButton
					size="large"
					text={I18n.t('console.issues.createFirstIssue')}
					icon={IconSend}
				/>
			</div>
		{:else}
			<div class="top">
				<div class="left">
					<h2>{I18n.t('console.nav.issues')}</h2>
					<CreateIssueButton text={I18n.t('console.issues.newIssue')} icon={IconPlus} />
				</div>
				<div class="right">
					<StatusFilter bind:status {stats} />
					<TextInput bind:value={search} placeholder="Search issues" size="medium">
						{#snippet start()}
							<IconSearch size={12} />
						{/snippet}
					</TextInput>
				</div>
			</div>

			<div class="issues-list">
				<div class="grid-header">
					<div>Issue</div>
					<div>Results</div>
					<div></div>
				</div>

				{#if loading}
					<Loader full padding={60} />
				{:else if $issueStore.length}
					{#each $issueStore as issue (issue.id)}
						<IssueRow {issue} ondelete={loadStats} />
					{/each}
					<LoadButton
						text={'Load more'}
						loading={loadingMore}
						show={hasMore}
						on:click={() => load(true)}
					/>
				{:else}
					<div class="empty">No issues found</div>
				{/if}
			</div>
		{/if}
	</div>
</SingleBox>

<style>
	.issues {
		--issues-grid: minmax(0, 1fr) 350px 40px;
		height: 100%;
		overflow: auto;
		display: flex;
		flex-direction: column;
	}

	.create-first {
		text-align: center;
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		height: 100%;
	}

	.create-first .message {
		margin-top: 20px;
		margin-bottom: 20px;
		color: var(--text-light);
	}

	.top {
		display: flex;
		align-items: center;
		justify-content: space-between;
		flex-wrap: wrap;
		gap: 12px;
		padding: 20px 40px;
		border-bottom: 1px solid var(--border);
	}

	.left,
	.right {
		display: flex;
		align-items: center;
		gap: 12px;
	}

	h2 {
		margin: 0;
		font-size: 22px;
		font-weight: 600;
	}

	.grid-header {
		display: grid;
		grid-template-columns: var(--issues-grid);
		padding: 12px 20px 8px;
		position: sticky;
		top: 0;
		z-index: 1;
		background: var(--box-background);
		color: var(--text-light);
	}

	.grid-header > div {
		font-size: 10px;
		text-transform: uppercase;
	}

	.issues-list {
		padding: 0 20px 20px;
		overflow: auto;
		flex: 1;
	}

	.empty {
		text-align: center;
		color: var(--text-light);
		padding: 60px 0;
	}

	@media (max-width: 992px) {
		.issues {
			--issues-grid: minmax(0, 1fr) 40px;
		}
		.grid-header > :nth-child(n + 2):not(:last-child) {
			display: none;
		}
	}
</style>
