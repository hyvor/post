<script lang="ts">
	import { NavLink, NavLinkGroup } from '@hyvor/design/components';
	import { page } from '$app/stores';
	import IconCoin from '@hyvor/icons/IconCoin';
	import IconDatabase from '@hyvor/icons/IconDatabase';
	import NavItem from './NavItem.svelte';
	import { getI18n } from '../../lib/i18n';
	import { canAccessBilling, canAccessSettings } from '../../orgPermission';

	const I18n = getI18n();
</script>

<div class="wrap hds-box">
		<NavLinkGroup activeBackground="var(--accent-light-mid)">
		<NavLink
			href="/console/domains"
			active={$page.url.pathname === '/console/domains'}
			disabled={!canAccessSettings()}
		>
			<NavItem>
				{#snippet icon()}
					<IconDatabase />
				{/snippet}
				{#snippet text()}
					<span>{I18n.t('console.nav.domains')}</span>
				{/snippet}
			</NavItem>
		</NavLink>
		<NavLink
			href="/console/billing"
			active={$page.url.pathname === '/console/billing'}
			disabled={!canAccessBilling()}
		>
			<NavItem>
				{#snippet icon()}
					<IconCoin />
				{/snippet}
				{#snippet text()}
					<span>{I18n.t('console.nav.billing')}</span>
				{/snippet}
			</NavItem>
		</NavLink>
		</NavLinkGroup>
</div>

<style>
	.wrap {
		padding: 15px 0;
		overflow: hidden;
	}


	@media (max-width: 992px) {
		.wrap {
			width: 100%;
			z-index: 100;
			border-radius: 0 !important;
			padding-top: 5px;
			padding-bottom: 0;
		}
	}
</style>
