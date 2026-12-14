/** Frontend validation for sending profile inputs. Returns an error message or null. */

const EMAIL_LOCAL = /^[A-Za-z0-9!#$%&'*+/=?^_`{|}~.-]+$/;
const EMAIL = /^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/;

export function validateUsername(username: string): string | null {
	const value = username.trim();
	if (!value) return 'Enter the part before the @';
	if (value.length > 64) return 'Must be 64 characters or less';
	if (!EMAIL_LOCAL.test(value))
		return 'Contains characters that are not allowed in an email address';
	if (value.startsWith('.') || value.endsWith('.') || value.includes('..'))
		return 'Cannot start or end with a dot, or have two dots in a row';
	return null;
}

export function validateDomain(domain: unknown): string | null {
	return domain ? null : 'Select a domain';
}

export function validateEmail(email: string): string | null {
	const value = email.trim();
	if (!value) return null;
	if (value.length > 255) return 'Must be 255 characters or less';
	if (!EMAIL.test(value)) return 'Enter a valid email address';
	return null;
}

export function validateUrl(url: string): string | null {
	const value = url.trim();
	if (!value) return null;
	if (value.length > 2048) return 'URL is too long';
	try {
		const parsed = new URL(value);
		if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:')
			return 'URL must start with http:// or https://';
		if (!parsed.hostname.includes('.')) return 'Enter a valid URL, such as https://example.com';
	} catch {
		return 'Enter a valid URL, such as https://example.com';
	}
	return null;
}

export function validateMaxLength(value: string, max = 255): string | null {
	return value.length > max ? `Must be ${max} characters or less` : null;
}
