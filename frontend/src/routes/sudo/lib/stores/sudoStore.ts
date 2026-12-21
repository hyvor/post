import { writable } from 'svelte/store';
import type { SubscriberImport, SudoConfig, Issue, Newsletter, SudoStats } from '../../types';

export const configStore = writable<SudoConfig>();
export const statsStore = writable<SudoStats>({
	pending_imports: 0
});
export const subscriberImportStore = writable<SubscriberImport[]>([]);
export const newsletterStore = writable<Newsletter[]>([]);
export const issueStore = writable<Issue[]>([]);

subscriberImportStore.subscribe((imports) => {
	statsStore.update((stats) => ({
		...stats,
		pending_imports: imports.filter((i) => i.status === 'pending_approval').length
	}));
});
