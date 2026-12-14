<script lang="ts">
	import { Button, Tag } from '@hyvor/design/components';
	import IconPlus from '@hyvor/icons/IconPlus';
	import { sendingProfilesStore } from '../../../../lib/stores/newsletterStore.js';
	import { getI18n } from '../../../../lib/i18n.js';
	import SendingProfileRow from './SendingProfileRow.svelte';
	import AddEditSendingProfileModal from './AddEditSendingProfileModal.svelte';

	interface Props {
		/** the issue to show in previews. Uses an example issue when not set */
		issueId?: number | null;
	}

	let { issueId = null }: Props = $props();

	const I = getI18n();

	let creating = $state(false);
</script>

<div class="sending-profiles">
	<div class="help">
		<p>
			Sending profiles can be used to configure multiple emails and branding to use when
			sending issues.
		</p>
	</div>

	<div class="grid-header">
		<div>Sender</div>
		<div>Reply to</div>
		<div>Branding</div>
		<div></div>
	</div>

	<div class="profiles">
		{#each $sendingProfilesStore as profile (profile.id)}
			<SendingProfileRow {profile} {issueId} />
		{/each}
	</div>

	<div class="add">
		<Button size="small" color="input" onclick={() => (creating = true)}>
			{#snippet start()}
				<IconPlus size={14} />
			{/snippet}
			{I.t('console.settings.sendingProfiles.addSendingProfile')}
		</Button>
	</div>
</div>

<AddEditSendingProfileModal bind:show={creating} {issueId} />

<style>
	.sending-profiles {
		--profiles-grid: minmax(0, 1.2fr) minmax(0, 1fr) minmax(0, 1.2fr) 120px;
	}

	.help {
		font-size: 14px;
		color: var(--text-light);
		padding: 0 20px;
	}

	.help p {
		margin: 0;
	}

	.grid-header {
		display: grid;
		grid-template-columns: var(--profiles-grid);
		gap: 12px;
		padding: 12px 20px 8px;
		margin-top: 16px;
		color: var(--text-light);
		border-bottom: 1px solid var(--border);
	}

	.grid-header > div {
		font-size: 10px;
		text-transform: uppercase;
	}

	.profiles {
		padding-top: 8px;
	}

	.add {
		padding: 12px 20px 0;
	}

	@media (max-width: 992px) {
		.sending-profiles {
			--profiles-grid: minmax(0, 1fr) 120px;
		}
		.grid-header > :nth-child(2),
		.grid-header > :nth-child(3) {
			display: none;
		}
	}
</style>
