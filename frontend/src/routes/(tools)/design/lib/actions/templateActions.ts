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
	// null to get project's template
	template: string | null = null,
	// unsaved design settings, null to use the saved ones
	config: Record<string, unknown> | null = null
) {
	return consoleApi.post<PreviewResponse>({
		endpoint: 'templates/render',
		data: {
			template,
			config
		}
	});
}

export interface ThemeResponse {
	slug: string;
	name: string;
	description: string;
	unused_settings: string[];
	template: string;
}

export function getThemes() {
	return consoleApi.get<{ themes: ThemeResponse[] }>({
		endpoint: 'templates/themes'
	});
}

export function updateTemplate(template: string | null) {
	return consoleApi.patch<TemplateResponse>({
		endpoint: 'templates',
		data: {
			template
		}
	});
}
