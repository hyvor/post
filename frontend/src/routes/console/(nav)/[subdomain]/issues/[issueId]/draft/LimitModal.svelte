<script lang="ts">
	import { Modal } from '@hyvor/design/components';
	import { getI18n } from '../../../../../lib/i18n';

	interface Props {
		show: boolean;
		currentLimit: number;
		exceedAmount: number;
	}

	let { show = $bindable(), currentLimit, exceedAmount }: Props = $props();

	const I18n = getI18n();
</script>

<Modal
	bind:show
	title={I18n.t('console.issues.draft.sendingLimitReached.title')}
	footer={{
		cancel: {
			text: I18n.t('console.common.close')
		},
		confirm: {
			text: I18n.t('console.issues.draft.sendingLimitReached.upgrade')
		}
	}}
	on:cancel={() => (show = false)}
	on:confirm={() => {
		show = false;
		window.location.href = '/console/billing';
	}}
>
	<p class="limit-error">
		{I18n.t('console.issues.draft.sendingLimitReached.message', {
			currentLimit,
			exceedAmount
		})}
	</p>
</Modal>

<style>
	.limit-error {
		padding: 20px;
		text-align: center;
		font-size: 16px;
		line-height: 1.5;
	}
</style>
