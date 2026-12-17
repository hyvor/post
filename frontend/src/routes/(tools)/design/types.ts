export interface TemplateResponse {
	template: string;
	variables: Record<string, any>;
	theme?: string;
	theme_variables?: Record<string, string | number>;
}

export interface TemplateTestClass {
	template: string;
	variables: string;
}
