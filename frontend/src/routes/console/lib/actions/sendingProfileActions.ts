import consoleApi from '../consoleApi';
import type { SendingProfile } from '../../types';

export function getSendingProfilees() {
	return consoleApi.get<SendingProfile[]>({
		endpoint: 'sending-profiles'
	});
}

export interface createSendingProfileParams {
	domain_id: number;
	from_email: string;
	from_name: string | null;
	reply_to_email: string | null;
	brand_name: string | null;
	brand_logo: string | null;
	brand_url: string | null;
}

export function createSendingProfile(params: createSendingProfileParams): Promise<SendingProfile> {
	return consoleApi.post<SendingProfile>({
		endpoint: 'sending-profiles',
		data: params
	});
}

export interface UpdateSendingProfileParams {
	domain_id?: number;
	from_email?: string;
	from_name?: string;
	reply_to_email?: string;
	brand_name?: string;
	brand_logo?: string;
	brand_url?: string;
	is_default?: boolean;
}

export function updateSendingProfile(
	id: number,
	params: UpdateSendingProfileParams
): Promise<SendingProfile> {
	return consoleApi.patch<SendingProfile>({
		endpoint: `sending-profiles/${id}`,
		data: params
	});
}

export function deleteSendingProfile(id: number) {
	return consoleApi.delete<SendingProfile[]>({
		endpoint: `sending-profiles/${id}`
	});
}

export interface PreviewSendingProfileParams {
	/** null to preview sample content */
	issue_id: number | null;
	sample_content: 'simple';
	sending_profile: {
		from_email: string;
		from_name: string | null;
		reply_to_email: string | null;
		brand_name: string | null;
		brand_logo: string | null;
		brand_url: string | null;
	};
}

/** renders the email template with the given (can be unsaved) sending profile */
export function previewSendingProfile(params: PreviewSendingProfileParams) {
	return consoleApi.post<{ html: string }>({
		endpoint: 'templates/render',
		data: params
	});
}
