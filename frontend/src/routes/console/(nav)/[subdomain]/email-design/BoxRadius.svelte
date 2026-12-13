<script lang="ts">
	import { Slider } from '@hyvor/design/components';
	import { getAppConfig } from '../../../lib/stores/consoleStore';
	import { getContext } from 'svelte';
	import type { Writable } from 'svelte/store';
	import { designConfigContext, type DesignConfig } from './design';

	const config = getContext<Writable<DesignConfig>>(designConfigContext);
	const newsletterDefaults = getAppConfig().newsletter_defaults;
	const startValue = parseInt(
		$config.template_box_radius ?? newsletterDefaults.TEMPLATE_BOX_RADIUS
	);
</script>

<Slider
	min={0}
	max={30}
	step={1}
	value={startValue}
	onchange={(val: number) => ($config.template_box_radius = val + 'px')}
/>
