import consoleApi from '../../../../console/lib/consoleApi';
import type { TemplateResponse } from '../../types';

// Define a custom type for the preview response
interface PreviewResponse {
	html: string;
}

export function getDefaultTemplate(): Promise<TemplateResponse> {
	return fetch('api/public/template/default').then((response) => {
		if (response.ok) {
			return response.json();
		}
		throw new Error('Failed to fetch default template');
	});
}

export function previewTemplateFromVariable(template: string, variables: string) {
	return fetch('api/public/template/with', {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json',
			Accept: 'application/json'
		},
		body: JSON.stringify({
			template,
			variables
		})
	}).then((response) => {
		if (response.ok) {
			return response.json();
		}
		throw new Error('Failed to fetch template preview');
	});
}

export function retrieveContentHtml(content: string) {
	return fetch('api/public/template/content', {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json',
			Accept: 'application/json'
		},
		body: JSON.stringify({
			content
		})
	}).then((response) => {
		if (response.ok) {
			return response.json();
		}
		throw new Error('Failed to fetch content html');
	});
}

export function getTemplate() {
	return consoleApi.get<TemplateResponse>({
		endpoint: 'templates'
	});
}

export function renderTemplate(
	// null to use the saved template
	template: string | null = null,
	// null to use the saved theme and variables
	theme: string | null = null,
	themeVariables: Record<string, unknown> | null = null
) {
	return consoleApi.post<PreviewResponse>({
		endpoint: 'templates/render',
		data: {
			template,
			theme,
			theme_variables: themeVariables
		}
	});
}

export type ThemeVariableType = 'color' | 'box_shadow' | 'number' | 'text' | 'enum';

export interface ThemeVariableResponse {
	name: string;
	type: ThemeVariableType;
	label: string;
	description: string;
	default: string | number;
	// number
	min?: number;
	max?: number;
	step?: number;
	display?: 'slider' | 'input';
	unit?: string | null;
	// text
	text_type?: 'text' | 'font';
	// enum
	options?: string[];
}

export interface ThemeResponse {
	slug: string;
	name: string;
	description: string;
	variables: ThemeVariableResponse[];
	template: string;
}

export function getThemes() {
	return consoleApi.get<{ themes: ThemeResponse[] }>({
		endpoint: 'templates/themes'
	});
}

export function updateTemplate(
	template: string | null,
	theme?: string,
	themeVariables?: Record<string, string | number>
) {
	return consoleApi.patch<TemplateResponse>({
		endpoint: 'templates',
		data: {
			template,
			theme,
			theme_variables: themeVariables
		}
	});
}

export interface AiEditResponse {
	message: string;
	template: string;
	theme_variables: Record<string, string | number>;
}

/** asks the AI to edit the (unsaved) template and theme variables. Nothing is saved. */
export function aiEditTemplate(
	message: string,
	template: string,
	theme: string,
	themeVariables: Record<string, string | number>
) {
	return consoleApi.post<AiEditResponse>({
		endpoint: 'templates/ai',
		data: {
			message,
			template,
			theme,
			theme_variables: themeVariables
		}
	});
}
