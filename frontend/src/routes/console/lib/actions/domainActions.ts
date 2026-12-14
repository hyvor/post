import consoleApi from '../consoleApi';
import type { Domain } from '../../types';

type VerifyDomainResponse = {
	domain: Domain;
	data: {
		debug: Record<string, string>;
	};
};

export function createDomain(domain: string) {
	return consoleApi.post<Domain>({
		endpoint: 'domains',
		data: {
			domain
		}
	});
}

export interface GetDomainsParams {
	search?: string;
	/** only domains that can be used to send emails */
	verified?: boolean;
	limit?: number;
	offset?: number;
}

export function getDomains(params: GetDomainsParams = {}) {
	return consoleApi.get<Domain[]>({
		endpoint: 'domains',
		data: {
			search: params.search || undefined,
			verified: params.verified ? 1 : undefined,
			limit: params.limit,
			offset: params.offset
		}
	});
}

export function deleteDomain(id: number) {
	return consoleApi.delete({
		endpoint: `domains/${id}`
	});
}

export function verifyDomain(id: number) {
	return consoleApi.post<VerifyDomainResponse>({
		endpoint: `domains/${id}/verify`
	});
}
