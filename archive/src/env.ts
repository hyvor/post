import { defineEnvVars } from '@sveltejs/kit/env';

export const variables = defineEnvVars({ URL_APP: { schema: (input) => input } });
