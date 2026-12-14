<script lang="ts">
	import { Loader, Validation } from '@hyvor/design/components';
	import { fade } from 'svelte/transition';
	import DeviceToggle, {
		type Device
	} from '../../../../../@components/utils/DeviceToggle.svelte';
	import { previewSendingProfile } from '../../../../../lib/actions/sendingProfileActions';
	import { newsletterStore } from '../../../../../lib/stores/newsletterStore';
	import type { SendingProfile } from '../../../../../types';

	type PreviewProfile = Pick<
		SendingProfile,
		'from_email' | 'from_name' | 'reply_to_email' | 'brand_name' | 'brand_logo' | 'brand_url'
	>;

	interface Props {
		/** the issue to preview. null shows an example issue */
		issueId: number | null;
		/** can be an unsaved sending profile */
		sendingProfile: PreviewProfile;
		/** wait this long (ms) after a change before reloading */
		debounce?: number;
		/** change this to force a reload (ex: when the issue content changes) */
		refreshKey?: unknown;
		/** shows the loader from outside until the next load finishes */
		pending?: boolean;
		onloaded?: () => void;
	}

	let {
		issueId,
		sendingProfile,
		debounce = 0,
		refreshKey = undefined,
		pending = false,
		onloaded
	}: Props = $props();

	let html = $state('');
	let iframe: HTMLIFrameElement | undefined = $state();
	let loading = $state(true);
	let error: string | null = $state(null);
	let device: Device = $state('desktop');

	const fromName = $derived(sendingProfile.from_name || $newsletterStore?.name || '');
	const fromEmail = $derived(sendingProfile.from_email || 'sender@yourdomain.com');
	const initial = $derived((fromName || fromEmail).trim().charAt(0).toUpperCase());

	function resizeIframe() {
		if (!iframe?.contentWindow) return;
		iframe.style.height = iframe.contentWindow.document.body.scrollHeight + 'px';
	}

	// ignore responses of outdated requests
	let requestId = 0;

	function fetchPreview() {
		const id = ++requestId;
		loading = true;

		previewSendingProfile({
			issue_id: issueId,
			sample_content: 'simple',
			sending_profile: {
				from_email: sendingProfile.from_email,
				from_name: sendingProfile.from_name || null,
				reply_to_email: sendingProfile.reply_to_email || null,
				brand_name: sendingProfile.brand_name || null,
				brand_logo: sendingProfile.brand_logo || null,
				brand_url: sendingProfile.brand_url || null
			}
		})
			.then((res) => {
				if (id !== requestId) return;
				html = res.html;
				error = null;
			})
			.catch((e) => {
				if (id !== requestId) return;
				error = e.message;
			})
			.finally(() => {
				if (id !== requestId) return;
				loading = false;
				onloaded?.();
			});
	}

	$effect(() => {
		// dependencies
		issueId;
		refreshKey;
		const profileKey = JSON.stringify([
			sendingProfile.from_email,
			sendingProfile.from_name,
			sendingProfile.reply_to_email,
			sendingProfile.brand_name,
			sendingProfile.brand_logo,
			sendingProfile.brand_url
		]);
		profileKey;

		const timeout = setTimeout(fetchPreview, debounce);
		return () => clearTimeout(timeout);
	});

	$effect(() => {
		// the width changes with the device
		device;
		setTimeout(resizeIframe, 0);
	});
</script>

<div class="preview">
	<div class="header">
		<div class="sender">
			<div class="avatar">{initial}</div>
			<div class="lines">
				<div class="line">
					<span class="from-name">{fromName}</span>
					<span class="light">&lt;{fromEmail}&gt;</span>
				</div>
				<div class="line light">
					Reply-to:
					{#if sendingProfile.reply_to_email}
						<span class="text">{sendingProfile.reply_to_email}</span>
					{:else}
						<span>same as sender</span>
					{/if}
				</div>
			</div>
		</div>
		<DeviceToggle bind:device />
	</div>

	<div class="body">
		{#if error}
			<div class="error-container">
				<Validation state="error">{error}</Validation>
			</div>
		{/if}

		<div class="frame" class:mobile={device === 'mobile'} class:hidden={!!error}>
			<iframe
				srcdoc={html}
				title="Issue preview"
				frameborder="0"
				scrolling="no"
				height={600}
				width="100%"
				bind:this={iframe}
				onload={resizeIframe}
			></iframe>
		</div>

		{#if loading || pending}
			<div class="loader" transition:fade>
				<Loader size="large" colorTrack="transparent" />
			</div>
		{/if}
	</div>
</div>

<style>
	.preview {
		height: 100%;
		display: flex;
		flex-direction: column;
		min-width: 0;
	}

	.header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		padding: 12px 20px;
		border-bottom: 1px solid var(--border);
		flex-shrink: 0;
	}

	.sender {
		display: flex;
		align-items: center;
		gap: 12px;
		min-width: 0;
	}

	.avatar {
		width: 36px;
		height: 36px;
		border-radius: 50%;
		background: var(--accent-light, var(--hover));
		color: var(--accent);
		display: flex;
		align-items: center;
		justify-content: center;
		font-weight: 600;
		flex-shrink: 0;
	}

	.lines {
		min-width: 0;
		font-size: 14px;
	}

	.line {
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.line + .line {
		font-size: 12px;
		margin-top: 2px;
	}

	.from-name {
		font-weight: 600;
	}

	.light {
		color: var(--text-light);
	}

	.text {
		color: var(--text);
	}

	.body {
		position: relative;
		flex: 1;
		overflow: auto;
		min-height: 0;
	}

	.error-container {
		padding: 20px;
	}

	.frame {
		min-height: 100%;
		transition: width 0.15s;
	}

	.frame.mobile {
		width: 375px;
		max-width: 100%;
		margin: 20px auto;
		min-height: 0;
		border: 1px solid var(--border);
		border-radius: 12px;
		overflow: hidden;
	}

	.frame.hidden {
		display: none;
	}

	iframe {
		display: block;
		min-height: 100%;
	}

	.frame.mobile iframe {
		min-height: 400px;
	}

	.loader {
		position: absolute;
		left: 0;
		top: 0;
		width: 100%;
		height: 100%;
		z-index: 2;
		display: flex;
		justify-content: center;
		align-items: center;
		background-color: color-mix(in srgb, var(--box-background) 60%, transparent);
	}
</style>
