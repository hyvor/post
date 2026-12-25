<script lang="ts">
	import { IconButton, Modal, TextInput } from '@hyvor/design/components';
	import IconCopy from '@hyvor/icons/IconCopy';
	import { copyAndToast } from '#lib/helpers/copy.ts';
	import type { Domain } from '../../types';

	interface Props {
		show: boolean;
		domain: Domain;
		loading?: boolean;
		onconfirm: () => void;
	}

	let { show = $bindable(), domain, loading = false, onconfirm }: Props = $props();

	let typed = $state('');

	// pending domains were never verified, so a simple confirmation is enough
	const needsTyping = $derived(domain.relay_status !== 'pending');
	const canDelete = $derived(!needsTyping || typed.trim() === domain.domain);

	$effect(() => {
		if (show) typed = '';
	});
</script>

<Modal
	bind:show
	title="Delete Domain"
	footer={{
		cancel: { text: 'Cancel' },
		confirm: { text: 'Delete', danger: true, disabled: !canDelete }
	}}
	{loading}
	on:confirm={onconfirm}
>
	<div>
		Are you sure you want to delete <strong>{domain.domain}</strong>?
		{#if domain.relay_status !== 'pending'}
			Sending profiles using this domain will be deleted.
		{/if}
	</div>
	{#if needsTyping}
		<p>
			Type <strong>{domain.domain}</strong>
			<IconButton
				size={20}
				color="input"
				on:click={() => copyAndToast(domain.domain, 'Domain copied')}
			>
				<IconCopy size={10} />
			</IconButton> to confirm.
		</p>
		<TextInput bind:value={typed} placeholder={domain.domain} block />
	{/if}
</Modal>
