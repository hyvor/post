/**
 * Sending durations are ISO 8601 durations. Keep in sync with
 * backend/src/Service/Issue/SendingDuration.php
 */
export const SENDING_DURATIONS = [
	'PT15M',
	'PT30M',
	'PT1H',
	'PT3H',
	'PT6H',
	'PT12H',
	'P1D',
	'P2D',
	'P3D'
] as const;

export const DEFAULT_SENDING_DURATION = 'PT1H';

export function sendingDurationToSeconds(duration: string): number {
	const m = duration.match(/^P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/);
	if (!m) return 0;
	const [, d, h, min, s] = m.map((v) => (v ? parseInt(v) : 0));
	return d * 86400 + h * 3600 + min * 60 + s;
}
