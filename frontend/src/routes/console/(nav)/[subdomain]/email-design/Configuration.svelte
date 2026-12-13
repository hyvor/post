<script lang="ts">
	import {
		ColorPicker,
		SplitControl,
		TextInput,
		BoxShadowPicker,
		Switch,
		Callout
	} from '@hyvor/design/components';
	import { newsletterPermissionsStore } from '../../../lib/stores/newsletterStore';
	import { getAppConfig } from '../../../lib/stores/consoleStore';
	import BoxBorder from './BoxBorder.svelte';
	import BoxRadius from './BoxRadius.svelte';
	import FontSize from './FontSize.svelte';
	import FontWeight from './FontWeight.svelte';
	import { getContext } from 'svelte';
	import type { Writable } from 'svelte/store';
	import { designConfigContext, settingLabels, type DesignConfig } from './design';

	interface Props {
		/** settings (TemplateVariables names) the current theme ignores by default */
		unusedSettings?: string[];
		themeName?: string | null;
	}

	let { unusedSettings = [], themeName = null }: Props = $props();

	const config = getContext<Writable<DesignConfig>>(designConfigContext);
	const newsletterDefaults = getAppConfig().newsletter_defaults;

	const canChangeBrading = $derived($newsletterPermissionsStore.can_change_branding);
	const unusedLabels = $derived(unusedSettings.map((s) => settingLabels[s] ?? s));
</script>


<div class="wrap">
	{#if unusedLabels.length}
		<div class="unused-note">
			<Callout type="info">
				{themeName ?? 'This theme'} doesn't use: {unusedLabels.join(', ')}. Changing them may have no effect unless you edit the template.
			</Callout>
		</div>
	{/if}

	<SplitControl label="Colors">
		{#snippet nested()}
			<SplitControl label="Accent">
				<ColorPicker
					color={$config.template_color_accent ??
						newsletterDefaults.TEMPLATE_COLOR_ACCENT}
					oninput={(val) => ($config.template_color_accent = val)}
				/>
			</SplitControl>
			<SplitControl label="Accent Text">
				<ColorPicker
					color={$config.template_color_accent_text ??
						newsletterDefaults.TEMPLATE_COLOR_ACCENT_TEXT}
					oninput={(val) => ($config.template_color_accent_text = val)}
				/>
			</SplitControl>

			<SplitControl label="Background" caption={unusedSettings.includes('color_background') ? "Not used by this theme" : undefined}>
				<ColorPicker
					color={$config.template_color_background ??
						newsletterDefaults.TEMPLATE_COLOR_BACKGROUND}
					oninput={(val) => ($config.template_color_background = val)}
				/>
			</SplitControl>

			<SplitControl label="Background Text" caption={unusedSettings.includes('color_background_text') ? "Not used by this theme" : undefined}>
				<ColorPicker
					color={$config.template_color_background_text ??
						newsletterDefaults.TEMPLATE_COLOR_BACKGROUND_TEXT}
					oninput={(val) => ($config.template_color_background_text = val)}
				/>
			</SplitControl>

			<SplitControl label="Box" caption={unusedSettings.includes('color_box') ? "Not used by this theme" : undefined}>
				<ColorPicker
					color={$config.template_color_box ??
						newsletterDefaults.TEMPLATE_COLOR_BOX}
					oninput={(val) => ($config.template_color_box = val)}
				/>
			</SplitControl>
			<SplitControl label="Box Text" caption={unusedSettings.includes('color_box_text') ? "Not used by this theme" : undefined}>
				<ColorPicker
					color={$config.template_color_box_text ??
						newsletterDefaults.TEMPLATE_COLOR_BOX_TEXT}
					oninput={(val) => ($config.template_color_box_text = val)}
				/>
			</SplitControl>
			<SplitControl label="Box shadow" caption={unusedSettings.includes('box_shadow') ? "Not used by this theme" : undefined}>
				<BoxShadowPicker
					value={$config.template_box_shadow ??
						newsletterDefaults.TEMPLATE_BOX_SHADOW}
					oninput={(val) => ($config.template_box_shadow = val)}
				/>
			</SplitControl>
			<SplitControl label="Box border" caption={unusedSettings.includes('box_border') ? "Not used by this theme" : undefined}>
				<BoxBorder />
			</SplitControl>
			<SplitControl label="Box radius" caption={unusedSettings.includes('box_radius') ? "Not used by this theme" : undefined}>
				<BoxRadius />
			</SplitControl>
		{/snippet}
	</SplitControl>
	<SplitControl label="Fonts">
		{#snippet nested()}
			<SplitControl label="Font Size" caption={unusedSettings.includes('font_size') ? "Not used by this theme" : undefined}>
				<FontSize />
			</SplitControl>
			<SplitControl label="Font Family" caption={unusedSettings.includes('font_family') ? "Not used by this theme" : undefined}>
				<TextInput
					value={$config.template_font_family ??
						newsletterDefaults.TEMPLATE_FONT_FAMILY}
					on:input={(e) => ($config.template_font_family = e.target.value)}
					block
				/>
			</SplitControl>
			<SplitControl label="Font Weight">
				<FontWeight />
			</SplitControl>

			<SplitControl label="Font Weight Heading">
				<FontWeight heading />
			</SplitControl>

			<SplitControl label="Font Line Height" caption={unusedSettings.includes('font_line_height') ? "Not used by this theme" : undefined}>
				<TextInput
					value={$config.template_font_line_height ??
						newsletterDefaults.TEMPLATE_FONT_LINE_HEIGHT}
					on:input={(e) => ($config.template_font_line_height = e.target.value)}
					block
				/>
			</SplitControl>
		{/snippet}
	</SplitControl>

	<SplitControl label="Branding" caption="Show 'Sent Privately via Hyvor Post' in the footer">
		<Switch
			checked={$config.branding}
			on:change={(e) => ($config.branding = e.target.checked)}
			disabled={!canChangeBrading}
		/>

		{#if !canChangeBrading}
			<div class="cant-branding">
				<Callout type="warning">Your license does not permit removing the branding.</Callout>
			</div>
		{/if}
	</SplitControl>

</div>

<style>
	.unused-note {
		margin-bottom: 20px;
	}
	.cant-branding {
		margin-top: 15px;
	}
</style>
