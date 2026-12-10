import type { LayoutServerLoad } from './$types';
import { URL_APP } from '$app/env/private';

export const load: LayoutServerLoad = async ({ request }) => {
	const host = request.headers.get('host') || '';
	const subdomain = host.split('.')[0];

	return { subdomain, config: { app_url: URL_APP } };
};
