<script>
	import { Button } from '@hyvor/design/components';
	import SettingsBody from '../@components/SettingsBody.svelte';
	import SettingsTop from '../@components/SettingsTop.svelte';
	import IconPlus from '@hyvor/icons/IconPlus';
	import { getI18n } from '../../../../lib/i18n.js';
	import SendingProfiles from './SendingProfiles.svelte';

	let creating = $state(false);

	const I = getI18n();
</script>

<SettingsTop>
	<Button on:click={() => (creating = true)}>
		{I.t('console.settings.sendingProfiles.addSendingProfile')}
		{#snippet end()}
			<IconPlus />
		{/snippet}
	</Button>
</SettingsTop>

<SettingsBody>
	<SendingProfiles bind:creating />
</SettingsBody>
