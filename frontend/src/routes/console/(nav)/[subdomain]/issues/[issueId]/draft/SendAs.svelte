<script lang="ts">
	import { ActionList, ActionListItem, Button, Dropdown, Tag } from '@hyvor/design/components';
	import IconCaretDown from '@hyvor/icons/IconCaretDown';
	import { getI18n } from '../../../../../lib/i18n';
	import {
		sendingProfilesStore,
		newsletterStore
	} from '../../../../../lib/stores/newsletterStore';
	import { draftIssueEditingStore } from './draftStore';
	import { debouncedUpdateDraftIssue } from './draftActions';

	const I18n = getI18n();

	let show = $state(false);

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
	<Dropdown bind:show width={380}>
		{#snippet trigger()}
			<Button color="input" size="small" variant="invisible">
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
							{#if profile.is_system}<Tag size="x-small" color="blue">System</Tag
								>{/if}
							{#if profile.is_default}<Tag size="x-small" color="green">Default</Tag
								>{/if}
						{/snippet}
					</ActionListItem>
				{/each}
				<ActionListItem
					href="/console/{$newsletterStore.subdomain}/settings/sending-profiles"
					target="_blank"
				>
					{I18n.t('console.issues.draft.sendingProfile.configure')}
				</ActionListItem>
			</ActionList>
		{/snippet}
	</Dropdown>
</div>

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

	.email {
		font-weight: 600;
	}
</style>
