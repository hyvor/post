<script lang="ts">
	import { Button } from '@hyvor/design/components';
	import IconPencil from '@hyvor/icons/IconPencil';
	import { consoleUrlWithNewsletter } from '../../../lib/consoleUrl';
	import Preview from './Preview.svelte';
</script>

<div class="page hds-box">
	<div class="top">
		<div class="heading">
			<h1>Email Design</h1>
			<p>This is how your newsletters look to subscribers.</p>
		</div>
		<Button size="large" as="a" href={consoleUrlWithNewsletter('/email-design/customize')}>
			Customize design
			{#snippet start()}
				<IconPencil />
			{/snippet}
		</Button>
	</div>
	<div class="view-preview">
		<Preview template={null} theme={null} values={null} />
	</div>
</div>

<style>
	.page {
		height: 100%;
		display: flex;
		flex-direction: column;
		position: relative;
		overflow: hidden;
	}
	.top {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 20px;
		padding: 20px 30px;
		border-bottom: 1px solid var(--border);
	}
	h1 {
		margin: 0;
		font-size: 22px;
	}
	.heading p {
		margin: 4px 0 0;
		color: var(--text-light);
	}
	.view-preview {
		flex: 1;
		min-height: 0;
	}
</style>
