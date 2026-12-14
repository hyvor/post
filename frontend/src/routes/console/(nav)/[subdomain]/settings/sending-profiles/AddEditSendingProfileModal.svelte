<script lang="ts">
	import {
		Link,
		Modal,
		SplitControl,
		TextInput,
		Validation,
		toast
	} from '@hyvor/design/components';
	import type { SendingProfile } from '../../../../types';
	import { getI18n } from '../../../../lib/i18n';
	import {
		createSendingProfile,
		updateSendingProfile
	} from '../../../../lib/actions/sendingProfileActions';
	import { sendingProfilesStore } from '../../../../lib/stores/newsletterStore';
	import ImageUploader from '../../../../@components/utils/ImageUploader.svelte';
	import Preview from '../../issues/[issueId]/draft/Preview.svelte';
	import FromEmailInput, { type SelectedDomain } from './FromEmailInput.svelte';
	import {
		validateDomain,
		validateEmail,
		validateMaxLength,
		validateUrl,
		validateUsername
	} from './validation';
	import { consoleUrl } from '../../../../lib/consoleUrl';

	interface Props {
		profile?: SendingProfile;
		show: boolean;
		/** the issue to show in the preview. Uses an example issue when not set */
		issueId?: number | null;
	}

	let { profile, show = $bindable(false), issueId = null }: Props = $props();

	const I = getI18n();
	const sendingProfile = I.t('console.settings.sendingProfiles.sendingProfile');

	let loading = $state(false);
	let username = $state('');
	let domain = $state<SelectedDomain | null>(null);
	let fromName = $state('');
	let replyToEmail = $state('');
	let brandName = $state('');
	let brandLogo = $state('');
	let brandUrl = $state('');

	let usernameInput: HTMLInputElement | undefined = $state();
	let fromNameInput: HTMLInputElement | undefined = $state();

	// the system profile uses the system domain, which cannot be changed
	const emailLocked = $derived(!!profile && profile.domain_id === null);

	// errors are shown after a field is touched or a save is attempted
	let touched: Record<string, boolean> = $state({});

	function reset() {
		const [user, ...rest] = (profile?.from_email ?? '').split('@');
		username = profile ? user : '';
		const domainName = rest.join('@');
		domain =
			profile && profile.domain_id !== null && domainName
				? { id: profile.domain_id, domain: domainName }
				: null;
		fromName = profile?.from_name ?? '';
		replyToEmail = profile?.reply_to_email ?? '';
		brandName = profile?.brand_name ?? '';
		brandLogo = profile?.brand_logo ?? '';
		brandUrl = profile?.brand_url ?? '';
		touched = {};
	}

	$effect(() => {
		if (!show) return;
		reset();
		// wait for the modal content to mount
		const timeout = setTimeout(
			() => (emailLocked ? fromNameInput : usernameInput)?.focus(),
			50
		);
		return () => clearTimeout(timeout);
	});

	const fromEmail = $derived(
		emailLocked
			? (profile?.from_email ?? '')
			: username.trim() && domain
				? `${username.trim()}@${domain.domain}`
				: ''
	);

	const errors = $derived({
		username: emailLocked ? null : validateUsername(username),
		domain: emailLocked ? null : validateDomain(domain),
		fromName: validateMaxLength(fromName),
		replyTo: validateEmail(replyToEmail),
		brandName: validateMaxLength(brandName),
		brandUrl: validateUrl(brandUrl)
	});

	const hasErrors = $derived(Object.values(errors).some((e) => e !== null));

	function shown(key: keyof typeof errors) {
		return touched[key] ? errors[key] : null;
	}

	function touch(key: string) {
		touched[key] = true;
	}

	const isUpdating = $derived(
		!!profile &&
			(fromEmail !== profile.from_email ||
				fromName !== (profile.from_name ?? '') ||
				replyToEmail !== (profile.reply_to_email ?? '') ||
				brandName !== (profile.brand_name ?? '') ||
				brandLogo !== (profile.brand_logo ?? '') ||
				brandUrl !== (profile.brand_url ?? ''))
	);

	const isCreating = $derived(!profile && (!!username || !!domain));

	const previewProfile = $derived({
		from_email: fromEmail,
		from_name: fromName,
		reply_to_email: replyToEmail,
		brand_name: brandName,
		brand_logo: brandLogo,
		brand_url: brandUrl
	});

	async function handleConfirm() {
		if (hasErrors) {
			['username', 'domain', 'fromName', 'replyTo', 'brandName', 'brandUrl'].forEach(touch);
			return;
		}

		loading = true;

		const values = {
			from_email: fromEmail,
			from_name: fromName.trim() === '' ? null : fromName.trim(),
			reply_to_email: replyToEmail.trim() === '' ? null : replyToEmail.trim(),
			brand_name: brandName.trim() === '' ? null : brandName.trim(),
			brand_logo: brandLogo === '' ? null : brandLogo,
			brand_url: brandUrl.trim() === '' ? null : brandUrl.trim()
		};

		if (profile) {
			const params: Record<string, unknown> = Object.fromEntries(
				Object.entries(values).filter(
					([key, value]) => value !== profile[key as keyof typeof profile]
				)
			);

			// the domain is saved together with the email
			if (!emailLocked && domain && (params.from_email || domain.id !== profile.domain_id)) {
				params.from_email = fromEmail;
				params.domain_id = domain.id;
			}

			updateSendingProfile(profile.id, params)
				.then((res) => {
					toast.success(I.t('console.common.updated', { field: sendingProfile }));
					sendingProfilesStore.update((profiles) =>
						profiles.map((p) => (p.id === res.id ? res : p))
					);
					show = false;
				})
				.catch((error) => {
					toast.error(error.message);
				})
				.finally(() => {
					loading = false;
				});
		} else {
			createSendingProfile({ ...values, domain_id: domain!.id })
				.then((res) => {
					toast.success(I.t('console.common.created', { field: sendingProfile }));
					sendingProfilesStore.update((profiles) => [...profiles, res]);
					show = false;
				})
				.catch((error) => {
					toast.error(error.message);
				})
				.finally(() => {
					loading = false;
				});
		}
	}
</script>

<Modal
	bind:show
	title={profile
		? I.t('console.common.updateField', { field: sendingProfile })
		: I.t('console.common.createField', { field: sendingProfile })}
	width="1100px"
	footer={{
		cancel: {
			text: I.t('console.common.cancel')
		},
		confirm: {
			text: profile ? I.t('console.common.update') : I.t('console.common.create'),
			props: {
				disabled: profile ? !isUpdating : !isCreating
			}
		}
	}}
	on:confirm={handleConfirm}
	{loading}
	closeOnOutsideClick={false}
>
	<div class="layout">
		<div class="form">
			<SplitControl
				column
				label={`${I.t('console.settings.sendingProfiles.fromEmail')}*`}
				caption="The email address issues are sent from. Pick one of your verified domains."
			>
				{#if emailLocked}
					<TextInput value={profile?.from_email} disabled block />
					<Validation>This is the system address and cannot be changed.</Validation>
				{:else}
					<FromEmailInput
						bind:username
						bind:domain
						bind:input={usernameInput}
						inputState={shown('username') || shown('domain') ? 'error' : 'default'}
						onblur={() => touch('username')}
					/>
					{#if shown('username')}
						<Validation state="error">{shown('username')}</Validation>
					{:else if shown('domain')}
						<Validation state="error">{shown('domain')}</Validation>
					{/if}
				{/if}
				<div class="manage">
					<Link href={consoleUrl('/domains')} target="_blank">Manage your domains</Link>
				</div>
			</SplitControl>

			<SplitControl
				column
				label={I.t('console.settings.sendingProfiles.fromName')}
				caption="The sender name subscribers see in their inbox."
			>
				<TextInput
					placeholder="Hyvor Post"
					bind:value={fromName}
					bind:input={fromNameInput}
					state={shown('fromName') ? 'error' : 'default'}
					onblur={() => touch('fromName')}
					block
				/>
				{#if shown('fromName')}<Validation state="error">
						{shown('fromName')}
					</Validation>{/if}
			</SplitControl>

			<SplitControl
				column
				label={I.t('console.settings.sendingProfiles.replyToEmail')}
				caption="Replies go to this address. Leave empty to reply to the sender."
			>
				<TextInput
					placeholder="to@hyvor.com"
					bind:value={replyToEmail}
					state={shown('replyTo') ? 'error' : 'default'}
					onblur={() => touch('replyTo')}
					block
				/>
				{#if shown('replyTo')}<Validation state="error">{shown('replyTo')}</Validation>{/if}
			</SplitControl>

			<hr />

			<SplitControl
				column
				label={I.t('console.settings.sendingProfiles.brandName')}
				caption="Your brand name, shown in the issue footer."
			>
				<TextInput
					placeholder="HYVOR"
					bind:value={brandName}
					state={shown('brandName') ? 'error' : 'default'}
					onblur={() => touch('brandName')}
					block
				/>
				{#if shown('brandName')}<Validation state="error">
						{shown('brandName')}
					</Validation>{/if}
			</SplitControl>

			<SplitControl
				column
				label={I.t('console.settings.sendingProfiles.brandUrl')}
				caption="Your brand name links to this URL."
			>
				<TextInput
					placeholder="https://post.hyvor.com"
					bind:value={brandUrl}
					state={shown('brandUrl') ? 'error' : 'default'}
					onblur={() => touch('brandUrl')}
					block
				/>
				{#if shown('brandUrl')}<Validation state="error">
						{shown('brandUrl')}
					</Validation>{/if}
			</SplitControl>

			<SplitControl
				column
				label={I.t('console.settings.sendingProfiles.brandLogo')}
				caption="A logo shown in the issue footer."
			>
				<ImageUploader
					url={brandLogo}
					title="Upload Brand Logo"
					change={(url: string | null) => {
						brandLogo = url || '';
					}}
				/>
			</SplitControl>
		</div>

		<div class="preview">
			<Preview {issueId} sendingProfile={previewProfile} debounce={500} />
		</div>
	</div>
</Modal>

<style>
	.layout {
		display: flex;
		gap: 24px;
		align-items: stretch;
	}

	.form {
		flex: 1;
		min-width: 0;
		max-width: 440px;
	}

	.preview {
		flex: 1.3;
		min-width: 0;
		height: 620px;
		border: 1px solid var(--border);
		border-radius: var(--box-radius);
		overflow: hidden;
	}

	.manage {
		margin-top: 6px;
		font-size: 14px;
	}

	hr {
		border: none;
		border-top: 1px solid var(--border);
		margin: 20px 0;
	}

	@media (max-width: 992px) {
		.preview {
			display: none;
		}
		.form {
			max-width: none;
		}
	}
</style>
