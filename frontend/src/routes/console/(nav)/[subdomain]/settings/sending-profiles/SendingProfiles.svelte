<script lang="ts">
	import { sendingProfilesStore } from '../../../../lib/stores/newsletterStore.js';
	import SendingProfileRow from './SendingProfileRow.svelte';
	import AddEditSendingProfileModal from './AddEditSendingProfileModal.svelte';

	interface Props {
		// set to true to open the "add sending profile" modal
		creating?: boolean;
	}

	let { creating = $bindable(false) }: Props = $props();
</script>

<div class="help">
	Sending profiles can be used to configure multiple emails and branding to use when sending
	issues.
</div>

<div class="profiles">
	{#each $sendingProfilesStore as profile (profile.id)}
		<SendingProfileRow {profile} />
	{/each}
</div>

<AddEditSendingProfileModal bind:show={creating} />

<style>
	.help {
		font-size: 14px;
		color: var(--text-light);
	}
	.profiles {
		margin-top: 20px;
	}
</style>
