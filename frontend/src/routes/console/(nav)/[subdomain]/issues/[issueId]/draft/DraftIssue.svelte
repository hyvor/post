<script lang="ts">
	import { onDestroy, onMount } from 'svelte';
	import { initDraftStores } from './draftStore';
	import EditorHeader from './EditorHeader.svelte';
	import Content from './Content.svelte';
	import Preview from './Preview.svelte';
	import { currentIssueStore } from '../../../../../lib/stores/newsletterStore';
	import { fullscreenEditorStore } from '../../../../../lib/stores/layoutStore';

	interface Props {
		onStatusChange: () => void;
	}

	let { onStatusChange }: Props = $props();

	let init = $state(false);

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
			<Preview />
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

	.body {
		display: flex;
		flex: 1;
		min-height: 0;
		overflow: hidden;
	}
</style>
