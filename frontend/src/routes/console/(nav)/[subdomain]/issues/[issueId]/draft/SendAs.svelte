<script lang="ts">
	import {
		ActionList,
		ActionListItem,
		Button,
		Dropdown,
		Modal,
		Tag
	} from '@hyvor/design/components';
	import IconGear from '@hyvor/icons/IconGear';
	import SendingProfiles from '../../../settings/sending-profiles/SendingProfiles.svelte';
	import IconCaretDown from '@hyvor/icons/IconCaretDown';
	import { getI18n } from '../../../../../lib/i18n';
	import { sendingProfilesStore } from '../../../../../lib/stores/newsletterStore';
	import { draftIssueEditingStore } from './draftStore';
	import { debouncedUpdateDraftIssue } from './draftActions';

	const I18n = getI18n();

	let show = $state(false);
	let showSettings = $state(false);

	const defaultProfileId = $derived($sendingProfilesStore.find((p) => p.is_default)?.id ?? 0);
	const currentId = $derived($draftIssueEditingStore.sending_profile_id ?? defaultProfileId);
	const current = $derived($sendingProfilesStore.find((p) => p.id === currentId));

	function select(id: number) {
		show = false;
		$draftIssueEditingStore.sending_profile_id = id;
		debouncedUpdateDraftIssue();
	}
</script>

<div class="send-as">
	<span class="label">{I18n.t('console.issues.draft.header.sendAs')}</span>
	<Dropdown bind:show width={380} align="center">
		{#snippet trigger()}
			<Button color="input" size="small">
				{current?.from_email ?? '-'}
				{#snippet end()}
					<IconCaretDown size={12} />
				{/snippet}
			</Button>
		{/snippet}
		{#snippet content()}
			<ActionList selection="single">
				{#each $sendingProfilesStore as profile (profile.id)}
					<ActionListItem
						selected={profile.id === currentId}
						on:select={() => select(profile.id)}
					>
						<span class="email">{profile.from_email}</span>
						{#snippet description()}
							{profile.from_name ?? ''}
							{#if profile.reply_to_email}(reply to: {profile.reply_to_email}){/if}
						{/snippet}
						{#snippet end()}
							{#if profile.is_system}<Tag size="x-small" color="blue">
									System
								</Tag>{/if}
							{#if profile.is_default}<Tag size="x-small" color="green">
									Default
								</Tag>{/if}
						{/snippet}
					</ActionListItem>
				{/each}
			</ActionList>
			<div class="configure">
				<Button
					color="input"
					size="small"
					block
					onclick={() => {
						show = false;
						showSettings = true;
					}}
				>
					{#snippet start()}
						<IconGear size={14} />
					{/snippet}
					{I18n.t('console.issues.draft.sendingProfile.configure')}
				</Button>
			</div>
		{/snippet}
	</Dropdown>
</div>

<Modal
	bind:show={showSettings}
	title={I18n.t('console.issues.draft.sendingProfile.title')}
	size="large"
	footer={{ cancel: { text: I18n.t('console.common.close') }, confirm: false }}
	on:cancel={() => (showSettings = false)}
>
	<SendingProfiles issueId={$draftIssueEditingStore.id} />
</Modal>

<style>
	.send-as {
		display: flex;
		align-items: center;
		gap: 4px;
	}

	.label {
		font-size: 14px;
		color: var(--text-light);
	}

	.configure {
		padding: 8px;
		border-top: 1px solid var(--border);
	}

	.email {
		font-weight: 600;
	}
</style>
