<script lang="ts">
	import { Modal, Radio, Select, Tag, Text } from '@hyvor/design/components';
	import dayjs from 'dayjs';
	import { getI18n } from '../../../../../lib/i18n';
	import { draftIssueEditingStore, draftSendableSubscribersCountStore } from './draftStore';
	import {
		listStore,
		newsletterStore,
		sendingProfilesStore
	} from '../../../../../lib/stores/newsletterStore';
	import {
		DEFAULT_SENDING_DURATION,
		SENDING_DURATIONS,
		sendingDurationToSeconds
	} from './sendDurations';

	interface Props {
		show: boolean;
		loading?: boolean;
		onconfirm: (sendingDuration: string | null) => void;
	}

	let { show = $bindable(), loading = false, onconfirm }: Props = $props();

	const I18n = getI18n();

	// the last used strategy is saved in the newsletter (project)
	let strategy = $state<'fast' | 'over'>('fast');
	let duration: string = $state(DEFAULT_SENDING_DURATION);

	$effect(() => {
		if (show) {
			const saved = $newsletterStore.sending_duration;
			strategy = saved ? 'over' : 'fast';
			duration =
				saved && (SENDING_DURATIONS as readonly string[]).includes(saved)
					? saved
					: DEFAULT_SENDING_DURATION;
		}
	});

	let profile = $derived(
		$sendingProfilesStore.find((p) => p.id === $draftIssueEditingStore.sending_profile_id)
	);
	let lists = $derived($listStore.filter((l) => $draftIssueEditingStore.lists?.includes(l.id)));
	let recipients = $derived($draftSendableSubscribersCountStore.count);

	let finishTime = $derived(
		strategy === 'over'
			? dayjs().add(sendingDurationToSeconds(duration), 'second').format('MMM D, HH:mm')
			: null
	);

	function handleConfirm() {
		onconfirm(strategy === 'over' ? duration : null);
	}
</script>

<Modal
	bind:show
	title={I18n.t('console.issues.draft.sendIssue.title')}
	{loading}
	footer={{
		cancel: { text: I18n.t('console.common.cancel') },
		confirm: { text: I18n.t('console.issues.draft.sendIssue.confirmText') }
	}}
	on:cancel={() => (show = false)}
	on:confirm={handleConfirm}
>
	<div class="summary">
		<div class="summary-title">{I18n.t('console.issues.draft.sendIssue.summary.title')}</div>
		<div class="row">
			<span>{I18n.t('console.issues.draft.sendIssue.summary.subject')}</span>
			<div class="value">
				{#if $draftIssueEditingStore.subject}
					{$draftIssueEditingStore.subject}
				{:else}
					<Text light small>{I18n.t('console.issues.draft.sendIssue.summary.noSubject')}</Text>
				{/if}
			</div>
		</div>
		{#if profile}
			<div class="row">
				<span>{I18n.t('console.issues.draft.sendIssue.summary.from')}</span>
				<div class="value">
					{#if profile.from_name}{profile.from_name}
						&lt;{profile.from_email}&gt;{:else}{profile.from_email}{/if}
				</div>
			</div>
			{#if profile.reply_to_email}
				<div class="row">
					<span>{I18n.t('console.issues.draft.sendIssue.summary.replyTo')}</span>
					<div class="value">{profile.reply_to_email}</div>
				</div>
			{/if}
		{/if}
		<div class="row">
			<span>{I18n.t('console.issues.draft.sendIssue.summary.lists')}</span>
			<div class="value chips">
				{#each lists as list (list.id)}
					<Tag size="x-small">{list.name}</Tag>
				{/each}
			</div>
		</div>
		<div class="row">
			<span>{I18n.t('console.issues.draft.sendIssue.summary.recipients')}</span>
			<div class="value">
				<strong>
					{I18n.t('console.issues.draft.sendIssue.summary.recipientsValue', {
						count: recipients
					})}
				</strong>
			</div>
		</div>
	</div>

	<div class="strategy">
		<div class="summary-title">{I18n.t('console.issues.draft.sendIssue.strategy.title')}</div>

		<label class="option">
			<Radio name="strategy" bind:group={strategy} value="fast">
				{I18n.t('console.issues.draft.sendIssue.strategy.fast')}
			</Radio>
			<div class="desc">{I18n.t('console.issues.draft.sendIssue.strategy.fastDescription')}</div>
		</label>

		<label class="option">
			<Radio name="strategy" bind:group={strategy} value="over">
				{I18n.t('console.issues.draft.sendIssue.strategy.over')}
			</Radio>
			<div class="desc">{I18n.t('console.issues.draft.sendIssue.strategy.overDescription')}</div>
		</label>

		{#if strategy === 'over'}
			<div class="period">
				<Select
					bind:value={duration}
					size="small"
					options={SENDING_DURATIONS.map((d) => ({
						value: d,
						label: I18n.t(`console.issues.draft.sendIssue.strategy.durations.${d}`)
					}))}
				/>
				<div class="desc">
					{I18n.t('console.issues.draft.sendIssue.strategy.estimate', { time: finishTime })}
				</div>
			</div>
		{/if}
	</div>

	<p class="warning">{I18n.t('console.issues.draft.sendIssue.content')}</p>
</Modal>

<style>
	.summary,
	.strategy {
		border: 1px solid var(--border);
		border-radius: 20px;
		margin-bottom: 15px;
		overflow: hidden;
	}
	.summary-title {
		font-size: 12px;
		font-weight: 600;
		text-transform: uppercase;
		color: var(--text-light);
		padding: 6px 20px;
		background-color: var(--hover);
		border-bottom: 1px solid var(--border);
	}
	.row {
		display: grid;
		grid-template-columns: minmax(90px, 28%) 1fr;
		gap: 10px;
		padding: 10px 20px;
		border-bottom: 1px solid var(--border);
		font-size: 14px;
	}
	.row:last-child {
		border-bottom: none;
	}
	.row > span {
		color: var(--text-light);
	}
	.value {
		min-width: 0;
		word-break: break-word;
	}
	.chips {
		display: flex;
		flex-wrap: wrap;
		gap: 5px;
	}
	.option {
		display: block;
		padding: 10px 20px 0;
	}
	.option:last-of-type {
		padding-bottom: 10px;
	}
	.desc {
		font-size: 13px;
		color: var(--text-light);
		margin: 2px 0 0 26px;
	}
	.period {
		padding: 0 20px 14px 46px;
		display: flex;
		flex-direction: column;
		gap: 6px;
	}
	.period .desc {
		margin: 0;
	}
	.warning {
		font-size: 13px;
		color: var(--text-light);
		margin: 0;
	}
</style>
