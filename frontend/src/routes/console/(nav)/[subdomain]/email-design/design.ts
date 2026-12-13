import type {
	ThemeResponse,
	ThemeVariableResponse
} from '../../../../(tools)/design/lib/actions/templateActions';

export type Theme = ThemeResponse;
export type ThemeVariable = ThemeVariableResponse;
export type VariableValues = Record<string, string | number>;

/** only values that differ from the theme's defaults are stored */
export function valueOf(variable: ThemeVariable, values: VariableValues) {
	return values[variable.name] ?? variable.default;
}

/** keeps values of variables that exist (with the same type) in the new theme */
export function carryOver(
	values: VariableValues,
	theme: Theme,
	from: Theme | null
): VariableValues {
	const result: VariableValues = {};
	for (const variable of theme.variables) {
		const old = from?.variables.find(
			(v) => v.name === variable.name && v.type === variable.type
		);
		if (old && variable.name in values) {
			result[variable.name] = values[variable.name];
		}
	}
	return result;
}

export function sameValues(a: VariableValues, b: VariableValues) {
	const keys = new Set([...Object.keys(a), ...Object.keys(b)]);
	for (const key of keys) {
		if (a[key] !== b[key]) return false;
	}
	return true;
}

/** email-safe font stacks */
export const emailSafeFonts: { label: string; value: string }[] = [
	{
		label: 'System default',
		value: "'SF Pro Display', -apple-system-headline, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol'"
	},
	{ label: 'Arial', value: 'Arial, Helvetica, sans-serif' },
	{ label: 'Helvetica', value: 'Helvetica, Arial, sans-serif' },
	{ label: 'Verdana', value: 'Verdana, Geneva, sans-serif' },
	{ label: 'Tahoma', value: 'Tahoma, Geneva, sans-serif' },
	{ label: 'Trebuchet MS', value: "'Trebuchet MS', Helvetica, sans-serif" },
	{ label: 'Georgia', value: 'Georgia, Times, serif' },
	{ label: 'Times New Roman', value: "'Times New Roman', Times, serif" },
	{ label: 'Palatino', value: "Palatino, 'Palatino Linotype', 'Book Antiqua', serif" },
	{ label: 'Courier New', value: "'Courier New', Courier, monospace" }
];
