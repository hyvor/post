import { writable } from 'svelte/store';
import { type Issue } from '../../../../../types';

export const draftIssueStore = writable<Issue>({} as Issue);
export const draftIssueEditingStore = writable<Issue>({} as Issue);

export const draftErrorsStore = writable({} as Record<keyof Issue, string>);
export const draftPreviewKey = writable(0);
// true from the moment an edit happens until the preview is refreshed
export const draftPreviewPending = writable(false);
export const draftSendableSubscribersCountStore = writable({
	count: 0,
	loading: true
});

export function initDraftStores(issue: Issue) {
	draftIssueStore.set(issue);
	draftIssueEditingStore.set({ ...issue });
}
