<script lang="ts">
	import { Button, IconButton, Modal, toast, confirm } from '@hyvor/design/components';
	import {
		getTemplate,
		renderTemplate,
		updateTemplate
	} from '../../../../../(tools)/design/lib/actions/templateActions';
	import CodemirrorEditor from '../../../../lib/components/CodemirrorEditor/CodemirrorEditor.svelte';
	import { onMount, onDestroy, untrack } from 'svelte';
	import IconArrowClockwise from '@hyvor/icons/IconArrowClockwise';

	interface Props {
		show: boolean;
	}

	let { show = $bindable() }: Props = $props();

	let previewHtml = $state('');
	let templateLoaded = $state(false);
	let template = $state('');

	let typingTimeout: number | null | undefined = null;
	let previewInterval: number | null | undefined = null;

	function fetchTemplate() {
		getTemplate()
			.then((res) => {
				template = res.template; // Accessing the `template` property from the custom type
			})
			.catch((err) => {
				console.error(err);
			})
			.finally(() => {
				templateLoaded = true;
			});
	}

	function fetchPreview() {
		renderTemplate(template)
			.then((res) => {
				if (res) {
					previewHtml = res.html;
				}
			})
			.catch((err) => {
				console.error(err);
			});
	}

	function saveTemplate() {
		updateTemplate(template)
			.then((res) => {
				if (res) {
					template = res.template;
					show = false;
					toast.success('Template successfully updated');
				}
			})
			.catch((err) => {
				console.error(err);
			});
	}

	async function restoreDefaultTemplate() {
		const confirmation = await confirm({
			title: 'Restore default template',
			content: 'Are you sure you want to restore the default template',
			confirmText: 'Restore',
			cancelText: 'Cancel',
			danger: true
		});

		if (!confirmation) return;

		confirmation.loading();

		updateTemplate(null)
			.then((res) => {
				if (res) {
					template = res.template;
					toast.success('Template successfully restored to default');
				}
			})
			.catch((err) => {
				console.error(err);
			});
	}

	function handleTemplateChange(value: string) {
		template = value;
		if (typingTimeout) {
			clearTimeout(typingTimeout);
		}

		typingTimeout = setTimeout(() => {
			fetchPreview(); // Fetch preview immediately after typing stops
			startPreviewInterval(); // Restart the interval for continuous updates
		}, 1000);
	}

	function startPreviewInterval() {
		if (!previewInterval) {
			previewInterval = setInterval(() => {
				fetchPreview();
			}, 3000);
		}
	}

	onMount(() => {
		fetchTemplate();
		fetchPreview();
	});

	$effect(() => {
		if (show) {
			untrack(() => {
				fetchTemplate();
				fetchPreview();
			});
		} else {
			if (previewInterval) {
				clearInterval(previewInterval);
				previewInterval = null;
			}
		}
	});

	onDestroy(() => {
		if (previewInterval) {
			clearInterval(previewInterval);
		}
	});
</script>

<div class="modal-wrap">
	<Modal
		bind:show
		title="Edit template"
		size="large"
		role="dialog"
		footer={{
			cancel: {
				text: 'Cancel'
			},
			confirm: {
				text: 'Save'
			}
		}}
		on:cancel={() => (show = false)}
		on:confirm={() => saveTemplate()}
	>
		<div class="content">
			{#if templateLoaded}
				<div class="column">
					<div class="column-title">template.twig</div>
					<CodemirrorEditor
						ext="twig"
						bind:value={template}
						change={(e) => handleTemplateChange(e)}
					/>
				</div>
			{/if}
			<div class="preview">
				<div class="column">
					<div class="column-title">
						Preview
						<IconButton size="small" color="input" on:click={fetchPreview}>
							<IconArrowClockwise size={12} />
						</IconButton>
						<Button on:click={restoreDefaultTemplate}>Restore default</Button>
					</div>
					<div class="column-content user-interface-wrap hds-box">
						<iframe
							srcdoc={previewHtml}
							title="Template preview"
							sandbox="allow-popups allow-popups-to-escape-sandbox"
							class="preview-frame"
						></iframe>
					</div>
				</div>
			</div>
		</div>
	</Modal>
</div>

<style>
	.modal-wrap :global(.inner[role='dialog']) {
		width: 100%;
		height: 100%;

		display: flex;
		flex-direction: column;
	}
	.modal-wrap :global(.inner[role='dialog'] > .content) {
		flex: 1;
		overflow: hidden;
	}

	.content {
		display: flex;
		flex-direction: row;
		height: 100%;
	}

	.preview {
		width: 50%;
		padding: 1rem;

		display: flex;
		flex-direction: column;
		min-height: 0;
	}

	.column {
		flex: 2;
		display: flex;
		flex-direction: column;
		margin: 0 10px;
		flex-shrink: 0;
		min-width: 0;
		min-height: 0;
	}
	.column:nth-child(3) {
		flex: 3;
	}

	.column-title {
		font-size: 16px;
		font-weight: 600;
		padding: 10px;
		text-align: center;
	}

	.column-content {
		flex: 1;
		overflow: auto;
		background-color: var(--hds-color-background);
	}

	.preview-frame {
		display: block;
		width: 100%;
		height: 100%;
		border: none;
		background: white;
	}
</style>
