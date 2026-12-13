import type { Newsletter } from '../../../types';

export const designConfigContext = 'email-design-config';

/** the newsletter settings edited in the Configuration tab */
export const designConfigKeys = [
	'template_color_accent',
	'template_color_accent_text',
	'template_color_background',
	'template_color_background_text',
	'template_color_box',
	'template_color_box_text',
	'template_box_shadow',
	'template_box_border',
	'template_font_size',
	'template_font_family',
	'template_font_weight',
	'template_font_weight_heading',
	'template_font_line_height',
	'template_box_radius',
	'branding'
] as const satisfies readonly (keyof Newsletter)[];

export type DesignConfig = Pick<Newsletter, (typeof designConfigKeys)[number]>;

export function configFromNewsletter(newsletter: Newsletter): DesignConfig {
	const config = {} as Record<string, unknown>;
	for (const key of designConfigKeys) {
		config[key] = newsletter[key];
	}
	return config as DesignConfig;
}

export interface Theme {
	slug: string;
	name: string;
	description: string;
	/** TemplateVariables names the theme ignores by default (e.g. box_shadow) */
	unused_settings: string[];
	template: string;
}

export const settingLabels: Record<string, string> = {
	color_accent: 'accent color',
	color_accent_text: 'accent text color',
	color_background: 'background color',
	color_background_text: 'background text color',
	color_box: 'box color',
	color_box_text: 'box text color',
	font_family: 'font family',
	font_size: 'font size',
	font_weight: 'font weight',
	font_weight_heading: 'heading font weight',
	font_line_height: 'line height',
	box_radius: 'box radius',
	box_shadow: 'box shadow',
	box_border: 'box border'
};
