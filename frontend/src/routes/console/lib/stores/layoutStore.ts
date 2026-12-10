import { writable } from 'svelte/store';

/**
 * When true, the console navigation is hidden and the page takes the full screen
 * (used by the issue editor)
 */
export const fullscreenEditorStore = writable(false);
