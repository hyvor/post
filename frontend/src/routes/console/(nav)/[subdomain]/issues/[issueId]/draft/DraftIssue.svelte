<script lang="ts">
	import { onDestroy, onMount } from 'svelte';
	import {
		draftIssueEditingStore,
		draftPreviewKey,
		draftPreviewPending,
		initDraftStores
	} from './draftStore';
	import EditorHeader from './EditorHeader.svelte';
	import Content from './Content.svelte';
	import Preview from './Preview.svelte';
	import {
		currentIssueStore,
		sendingProfilesStore
	} from '../../../../../lib/stores/newsletterStore';
	import { fullscreenEditorStore } from '../../../../../lib/stores/layoutStore';

	interface Props {
		onStatusChange: () => void;
	}

	let { onStatusChange }: Props = $props();

	let init = $state(false);

	const sendingProfile = $derived(
		$sendingProfilesStore.find((p) => p.id === $draftIssueEditingStore.sending_profile_id) ??
			$sendingProfilesStore.find((p) => p.is_default)
	);

	onMount(() => {
		initDraftStores($currentIssueStore);
		fullscreenEditorStore.set(true);
		init = true;
	});

	onDestroy(() => {
		fullscreenEditorStore.set(false);
	});
</script>

{#if init}
	<div class="draft-wrap">
		<EditorHeader {onStatusChange} />
		<div class="body">
			<Content />
			<div class="preview-wrap">
				{#if sendingProfile}
					<Preview
						issueId={$draftIssueEditingStore.id}
						{sendingProfile}
						refreshKey={$draftPreviewKey}
						pending={$draftPreviewPending}
						onloaded={() => draftPreviewPending.set(false)}
					/>
				{/if}
			</div>
		</div>
	</div>
{/if}

<style>
	.draft-wrap {
		display: flex;
		flex-direction: column;
		flex: 1;
		height: 100%;
		min-height: 0;
		overflow: hidden;
	}

	.preview-wrap {
		flex: 1;
		width: 50%;
		min-width: 0;
		height: 100%;
		border-left: 1px solid var(--border);
	}

	.body {
		display: flex;
		flex: 1;
		min-height: 0;
		overflow: hidden;
	}
</style>
