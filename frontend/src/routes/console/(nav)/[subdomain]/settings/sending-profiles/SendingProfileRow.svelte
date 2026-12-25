<script lang="ts">
	import {
		ActionList,
		ActionListItem,
		confirm,
		Dropdown,
		Button,
		IconButton,
		Tag,
		toast,
		Tooltip
	} from '@hyvor/design/components';
	import type { SendingProfile } from '../../../../types';
	import { getI18n } from '../../../../lib/i18n';
	import { sendingProfilesStore } from '../../../../lib/stores/newsletterStore';
	import {
		deleteSendingProfile,
		updateSendingProfile
	} from '../../../../lib/actions/sendingProfileActions';
	import AddEditSendingProfileModal from './AddEditSendingProfileModal.svelte';
	import IconThreeDots from '@hyvor/icons/IconThreeDots';
	import IconTrash from '@hyvor/icons/IconTrash';
	import IconStar from '@hyvor/icons/IconStar';
	import IconPencil from '@hyvor/icons/IconPencil';
	import IconBoxArrowUpRight from '@hyvor/icons/IconBoxArrowUpRight';

	interface Props {
		profile: SendingProfile;
		issueId?: number | null;
	}

	let { profile, issueId = null }: Props = $props();

	const I = getI18n();
	let editing = $state(false);
	let showDropdown = $state(false);

	const brandHost = $derived.by(() => {
		if (!profile.brand_url) return null;
		try {
			return new URL(profile.brand_url).host;
		} catch {
			return profile.brand_url;
		}
	});

	async function handleDelete() {
		const confirmation = await confirm({
			title: I.t('console.settings.sendingProfiles.deleteSendingProfile'),
			content: I.t('console.settings.sendingProfiles.deleteSendingProfileContent'),
			confirmText: I.t('console.common.delete'),
			cancelText: I.t('console.common.cancel'),
			danger: true,
			autoClose: false
		});

		if (!confirmation) return;

		confirmation.loading();

		deleteSendingProfile(profile.id)
			.then((res) => {
				sendingProfilesStore.set(res);

				toast.success(
					I.t('console.common.deleted', {
						field: I.t('console.settings.sendingProfiles.sendingProfile')
					})
				);
			})
			.catch((e) => {
				toast.error(e.message);
			})
			.finally(() => {
				confirmation.close();
			});
	}

	async function handleSetAsDefault() {
		const confirmation = await confirm({
			title: I.t('console.settings.sendingProfiles.setAsDefault'),
			content: I.t('console.settings.sendingProfiles.setAsDefaultContent'),
			autoClose: false
		});

		if (!confirmation) return;

		confirmation.loading();

		updateSendingProfile(profile.id, { is_default: true })
			.then((res) => {
				toast.success(
					I.t('console.common.updated', {
						field: I.t('console.settings.sendingProfiles.sendingProfile')
					})
				);
				sendingProfilesStore.update((profiles) =>
					profiles.map((p) => (p.id === res.id ? res : { ...p, is_default: false }))
				);
			})
			.catch((e) => {
				toast.error(e.message);
			})
			.finally(() => {
				confirmation.close();
			});
	}
</script>

<div class="row">
	<div class="cell sender">
		<div class="line">
			<span class="strong">{profile.from_name || profile.from_email}</span>
			{#if profile.is_system}
				<Tooltip text="This is the default system profile.">
					<Tag size="small" color="blue">System</Tag>
				</Tooltip>
			{/if}
			{#if profile.is_default}
				<Tooltip text="New issues will use this profile by default.">
					<Tag size="small" color="green">Default</Tag>
				</Tooltip>
			{/if}
		</div>
		{#if profile.from_name}
			<div class="sub">{profile.from_email}</div>
		{/if}
	</div>

	<div class="cell reply">
		{#if profile.reply_to_email}
			<span class="strong-light">{profile.reply_to_email}</span>
		{:else}
			<span class="sub">Same as sender</span>
		{/if}
	</div>

	<div class="cell brand">
		{#if !profile.brand_name && !profile.brand_logo && !profile.brand_url}
			<span class="sub">-</span>
		{:else}
			{#if profile.brand_logo}
				<img src={profile.brand_logo} alt="Brand Logo" />
			{/if}
			<div class="brand-text">
				{#if profile.brand_name}
					<div class="strong">{profile.brand_name}</div>
				{/if}
				{#if profile.brand_url}
					<a
						class="sub url"
						href={profile.brand_url}
						target="_blank"
						rel="noopener noreferrer"
					>
						<span class="url-text">{brandHost}</span>
						<IconBoxArrowUpRight size={10} />
					</a>
				{/if}
			</div>
		{/if}
	</div>

	<div class="actions">
		<Button size="small" color="input" onclick={() => (editing = true)}>
			{#snippet start()}
				<IconPencil size={10} />
			{/snippet}
			Edit
		</Button>
		<Dropdown bind:show={showDropdown} align="end" width={200}>
			{#snippet trigger()}
				<IconButton variant="invisible" size="small" color="input">
					<IconThreeDots size={16} />
				</IconButton>
			{/snippet}
			{#snippet content()}
				<ActionList>
					<ActionListItem
						disabled={profile.is_default}
						on:select={() => {
							showDropdown = false;
							handleSetAsDefault();
						}}
					>
						{#snippet start()}
							<IconStar size={14} />
						{/snippet}
						Set as default
					</ActionListItem>
					<ActionListItem
						type="danger"
						disabled={profile.is_system}
						on:select={() => {
							showDropdown = false;
							handleDelete();
						}}
					>
						{#snippet start()}
							<IconTrash size={14} />
						{/snippet}
						Delete
						{#snippet description()}
							{#if profile.is_system}The system profile cannot be deleted{/if}
						{/snippet}
					</ActionListItem>
				</ActionList>
			{/snippet}
		</Dropdown>
	</div>
</div>

<AddEditSendingProfileModal {profile} {issueId} bind:show={editing} />

<style>
	.row {
		display: grid;
		grid-template-columns: var(--profiles-grid);
		align-items: center;
		gap: 12px;
		padding: 12px 20px;
		border-radius: var(--box-radius);
	}

	.row:hover {
		background-color: var(--hover);
	}

	.cell {
		min-width: 0;
		font-size: 14px;
	}

	.line {
		display: flex;
		align-items: center;
		gap: 6px;
		flex-wrap: wrap;
	}

	.strong {
		font-weight: 600;
		overflow-wrap: anywhere;
	}

	.strong-light {
		overflow-wrap: anywhere;
	}

	.sub {
		font-size: 14px;
		color: var(--text-light);
		overflow-wrap: anywhere;
	}

	.sender .sub {
		margin-top: 2px;
	}

	.brand {
		display: flex;
		align-items: center;
		gap: 10px;
	}

	img {
		width: 28px;
		height: 28px;
		object-fit: contain;
		border-radius: 4px;
		flex-shrink: 0;
	}

	.brand-text {
		min-width: 0;
	}

	.url {
		display: inline-flex;
		align-items: center;
		gap: 4px;
		margin-top: 2px;
	}

	.url:hover {
		color: var(--accent);
	}

	.actions {
		display: flex;
		align-items: center;
		justify-content: flex-end;
		gap: 4px;
	}

	@media (max-width: 992px) {
		.reply,
		.brand {
			display: none;
		}
	}
</style>
