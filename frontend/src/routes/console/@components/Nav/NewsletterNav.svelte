<script lang="ts">
	import { Divider, NavLink, Tooltip, Button, NavLinkGroup } from '@hyvor/design/components';
	import IconChevronExpand from '@hyvor/icons/IconChevronExpand';
	import IconHouse from '@hyvor/icons/IconHouse';
	import IconPeople from '@hyvor/icons/IconPeople';
	import IconSend from '@hyvor/icons/IconSend';
	import IconGear from '@hyvor/icons/IconGear';
	import IconBrush from '@hyvor/icons/IconBrush';
	import IconTools from '@hyvor/icons/IconTools';
	import IconCode from '@hyvor/icons/IconCode';
	import IconBoxArrowUpRight from '@hyvor/icons/IconBoxArrowUpRight';
	import NavItem from './NavItem.svelte';
	import { newsletterStore } from '../../lib/stores/newsletterStore';
	import { page } from '$app/state';
	import { getI18n } from '../../lib/i18n';
	import { selectingNewsletter } from '../../lib/stores/consoleStore';
	import { getNewsletterArchiveUrlFromSubdomain } from '../../lib/archive';
	import { isEmbedded } from '../../lib/embedded';

	const I18n = getI18n();

	function triggerNewsletterSelector() {
		if ($isEmbedded) {
			return;
		}
		selectingNewsletter.set(true);
	}
</script>

<div class="wrap hds-box">
	{#if !$isEmbedded}
		<button class="current" onclick={triggerNewsletterSelector}>
			<div class="left">
				<div class="name">
					{$newsletterStore.name}
				</div>
			</div>
			<IconChevronExpand />
		</button>
	{/if}

	<div class="nav-links" class:embedded={$isEmbedded}>
		<NavLinkGroup activeBackground="var(--accent-light-mid)">
			<NavLink
				href={'/console/' + $newsletterStore.subdomain.toString()}
				active={page.url.pathname === `/console/${$newsletterStore.subdomain}`}
			>
				<NavItem>
					{#snippet icon()}
						<IconHouse />
					{/snippet}
					{#snippet text()}
						<span>{I18n.t('console.nav.home')}</span>
					{/snippet}
				</NavItem>

				{#snippet end()}
					<Tooltip text="Visit archive site" color="soft">
						<a
							class="home-link"
							href={getNewsletterArchiveUrlFromSubdomain($newsletterStore.subdomain)}
							target="_blank"
						>
							<IconBoxArrowUpRight size={12} />
						</a>
					</Tooltip>
				{/snippet}
			</NavLink>

			<NavLink
				href={'/console/' + $newsletterStore.subdomain.toString() + '/subscribers'}
				active={page.url.pathname === `/console/${$newsletterStore.subdomain}/subscribers`}
			>
				<NavItem>
					{#snippet icon()}
						<IconPeople />
					{/snippet}
					{#snippet text()}
						<span>{I18n.t('console.nav.subscribers')}</span>
					{/snippet}
				</NavItem>
			</NavLink>

			<NavLink
				href={'/console/' + $newsletterStore.subdomain.toString() + '/issues'}
				active={page.url.pathname.startsWith(
					`/console/${$newsletterStore.subdomain}/issues`
				)}
			>
				<NavItem>
					{#snippet icon()}
						<IconSend />
					{/snippet}
					{#snippet text()}
						<span>{I18n.t('console.nav.issues')}</span>
					{/snippet}
				</NavItem>
			</NavLink>

			<Divider margin={15} />

			<NavLink
				href={'/console/' + $newsletterStore.subdomain.toString() + '/email-design'}
				active={page.url.pathname.startsWith(
					`/console/${$newsletterStore.subdomain}/email-design`
				)}
			>
				<NavItem>
					{#snippet icon()}
						<IconBrush />
					{/snippet}
					{#snippet text()}
						<span>Email Design</span>
					{/snippet}
				</NavItem>
			</NavLink>

			<NavLink
				href={'/console/' + $newsletterStore.subdomain.toString() + '/tools'}
				active={page.url.pathname.startsWith(
					`/console/${$newsletterStore.subdomain}/tools`
				)}
			>
				<NavItem>
					{#snippet icon()}
						<IconTools />
					{/snippet}
					{#snippet text()}
						<span>{I18n.t('console.nav.tools')}</span>
					{/snippet}
				</NavItem>
			</NavLink>

			<NavLink
				href={'/console/' + $newsletterStore.subdomain.toString() + '/settings'}
				active={page.url.pathname.startsWith(
					`/console/${$newsletterStore.subdomain}/settings`
				)}
			>
				<NavItem>
					{#snippet icon()}
						<IconGear />
					{/snippet}
					{#snippet text()}
						<span>{I18n.t('console.nav.settings')}</span>
					{/snippet}
				</NavItem>
			</NavLink>

			{#if !$isEmbedded}
				<Divider margin={15} />

				<NavLink
					href={'/console/' + $newsletterStore.subdomain.toString() + '/install'}
					active={page.url.pathname.startsWith(
						`/console/${$newsletterStore.subdomain}/install`
					)}
				>
					<NavItem>
						{#snippet icon()}
							<IconCode />
						{/snippet}
						{#snippet text()}
							<span>{I18n.t('console.nav.install')}</span>
						{/snippet}
					</NavItem>
				</NavLink>
			{/if}
		</NavLinkGroup>
	</div>

	{#if $isEmbedded}
		<div class="full-console">
			<Button
				as="a"
				href={'/console/' + $newsletterStore.subdomain.toString()}
				target="_blank"
			>
				Hyvor Post Console
				{#snippet end()}
					<IconBoxArrowUpRight size={12} />
				{/snippet}
			</Button>
		</div>
	{/if}
</div>

<style>
	.wrap {
		padding-bottom: 15px;
		padding-top: 5px;
		display: flex;
		flex-direction: column;
	}

	.home-link {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		border-radius: 50%;
		transition:
			0.2s background-color,
			0.2s box-shadow;
	}

	.home-link:hover {
		background-color: var(--accent-light);
		box-shadow: 0 0 0 7px var(--accent-light);
	}

	.current {
		margin: 10px;
		display: flex;
		align-items: center;
		text-align: left;
		width: calc(100% - 20px);
		padding: 10px 20px;
		border-radius: var(--box-radius);
	}
	.current:not(.disabled) {
		cursor: pointer;
	}

	.current .left {
		flex: 1;
	}

	.current .name {
		font-weight: 600;
	}

	.current:hover:not(.disabled) {
		background-color: var(--hover);
	}

	.nav-links.embedded {
		margin-top: 15px;
	}

	.full-console {
		flex: 1;
		display: flex;
		justify-content: center;
		align-items: flex-end;
	}

	@media (max-width: 992px) {
		.wrap {
			width: 100%;
			z-index: 100;
			border-radius: 0 !important;
			padding-top: 5px;
			padding-bottom: 0;
		}

		.nav-links {
			display: flex;
			border-top: 1px solid var(--border);
			overflow-x: auto;
		}

		.nav-links :global(a .middle) {
			display: none;
		}

		.nav-links :global(a .start) {
			margin-right: 0 !important;
		}

		.nav-links :global(a) {
			border-left: none !important;
			border-top: 3px solid transparent;
			flex: 1;
			justify-content: center;
		}

		.nav-links :global(a.active) {
			border-top-color: var(--accent);
		}

		.nav-links :global(.line) {
			display: none !important;
		}

		.current {
			margin: 0px auto;
			margin-bottom: 5px;
		}

		.current .left {
			display: flex;
			gap: 10px;
			align-items: center;
		}
	}
</style>
