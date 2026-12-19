<script lang="ts">
	import {
		ActionList,
		ActionListItem,
		BoxShadowPicker,
		Button,
		ColorPicker,
		Dropdown,
		Slider,
		TextInput
	} from '@hyvor/design/components';
	import IconCaretDown from '@hyvor/icons/IconCaretDown';
	import { emailSafeFonts, type ThemeVariable } from './design';

	interface Props {
		variable: ThemeVariable;
		/** undefined = theme default */
		value: string | number | undefined;
		/** null resets to the default */
		onchange: (value: string | number | null) => void;
	}

	let { variable, value, onchange }: Props = $props();

	const current = $derived(value ?? variable.default);
	let dropdown = $state(false);

	function set(v: string | number) {
		if (typeof v === 'number') v = roundToStep(v);
		onchange(v === variable.default ? null : v);
	}

	/** steps like 0.1 produce floating point noise (1.4000000000000001) */
	function roundToStep(n: number) {
		const decimals = (String(variable.step ?? 1).split('.')[1] ?? '').length;
		return Number(n.toFixed(decimals));
	}

	const fontLabel = $derived(emailSafeFonts.find((f) => f.value === current)?.label ?? 'Custom');
</script>

{#if variable.type === 'color'}
	<ColorPicker color={String(current)} oninput={(v) => set(v)} />
{:else if variable.type === 'box_shadow'}
	<BoxShadowPicker value={String(current)} oninput={(v) => set(v)} />
{:else if variable.type === 'number'}
	{#if variable.display === 'input'}
		<TextInput
			type="number"
			value={String(current)}
			min={variable.min}
			max={variable.max}
			step={variable.step}
			on:input={(e) => {
				const n = parseFloat(e.target.value);
				if (!isNaN(n)) set(n);
			}}
			block
		/>
	{:else}
		<Slider
			min={variable.min ?? 0}
			max={variable.max ?? 100}
			step={variable.step ?? 1}
			value={Number(current)}
			valueFormat={(v: number) => roundToStep(v) + (variable.unit ?? '')}
			onchange={(v: number) => set(v)}
		/>
	{/if}
{:else if variable.type === 'enum'}
	<Dropdown bind:show={dropdown} width={200} position="top" align="center">
		{#snippet trigger()}
			<Button color="input">
				<span class="cap">{current}</span>
				{#snippet end()}
					<IconCaretDown />
				{/snippet}
			</Button>
		{/snippet}
		{#snippet content()}
			<ActionList selection="single" selectionAlign="end">
				{#each variable.options ?? [] as option}
					<ActionListItem
						onselect={() => {
							set(option);
							dropdown = false;
						}}
						selected={current === option}
					>
						<span class="cap">{option}</span>
					</ActionListItem>
				{/each}
			</ActionList>
		{/snippet}
	</Dropdown>
{:else if variable.text_type === 'font'}
	<Dropdown bind:show={dropdown} width={260} position="bottom" align="start">
		{#snippet trigger()}
			<Button color="input" block>
				<span style="font-family:{current}">{fontLabel}</span>
				{#snippet end()}
					<IconCaretDown />
				{/snippet}
			</Button>
		{/snippet}
		{#snippet content()}
			<ActionList selection="single" selectionAlign="end">
				{#each emailSafeFonts as font}
					<ActionListItem
						onselect={() => {
							set(font.value);
							dropdown = false;
						}}
						selected={current === font.value}
					>
						<span style="font-family:{font.value}">{font.label}</span>
					</ActionListItem>
				{/each}
			</ActionList>
		{/snippet}
	</Dropdown>
{:else}
	<TextInput
		value={String(current)}
		on:input={(e) => e.target.value && set(e.target.value)}
		block
	/>
{/if}

<style>
	.cap {
		text-transform: capitalize;
	}
</style>
