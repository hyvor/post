export interface AppConfig {
	hyvor: {
		instance: string;
	};

	app: {
		default_email_domain: string;
		archive_url: string;
		api_keys: {
			scopes: string[];
		};
	};

	compliance: {
		bounce_rate_warning: number;
		bounce_rate_error: number;
		complaint_rate_warning: number;
		complaint_rate_error: number;
	};

	newsletter_defaults: {
		FORM_COLOR_LIGHT_TEXT: string;
		FORM_COLOR_LIGHT_ACCENT: string;
		FORM_COLOR_LIGHT_ACCENT_TEXT: string;
		FORM_COLOR_LIGHT_INPUT: string;
		FORM_COLOR_LIGHT_INPUT_TEXT: string;
		FORM_LIGHT_INPUT_BOX_SHADOW: string;
		FORM_LIGHT_INPUT_BORDER: string;
		FORM_LIGHT_BORDER_RADIUS: string;

		FORM_COLOR_DARK_TEXT: string;
		FORM_COLOR_DARK_ACCENT: string;
		FORM_COLOR_DARK_ACCENT_TEXT: string;
		FORM_COLOR_DARK_INPUT: string;
		FORM_COLOR_DARK_INPUT_TEXT: string;
		FORM_DARK_INPUT_BOX_SHADOW: string;
		FORM_DARK_INPUT_BORDER: string;
		FORM_DARK_BORDER_RADIUS: string;

		TEMPLATE_LANG: string;
		TEMPLATE_COLOR_ACCENT: string;
		TEMPLATE_COLOR_ACCENT_TEXT: string;
		TEMPLATE_COLOR_BACKGROUND: string;
		TEMPLATE_COLOR_BACKGROUND_TEXT: string;
		TEMPLATE_COLOR_BOX: string;
		TEMPLATE_COLOR_BOX_TEXT: string;
		TEMPLATE_BOX_RADIUS: string;
		TEMPLATE_BOX_SHADOW: string;
		TEMPLATE_BOX_BORDER: string;
		TEMPLATE_FONT_FAMILY: string;
		TEMPLATE_FONT_SIZE: string;
		TEMPLATE_FONT_WEIGHT: string;
		TEMPLATE_FONT_WEIGHT_HEADING: string;
		TEMPLATE_FONT_COLOR_ON_BACKGROUND: string;
		TEMPLATE_FONT_COLOR_ON_BOX: string;
		TEMPLATE_FONT_LINE_HEIGHT: string;
	};
}

export type NewsletterMeta = {
	unsubscribe_text: string | null;
	branding: boolean;

	template_color_accent: string | null;
	template_color_accent_text: string | null;
	template_color_background: string | null;
	template_color_background_text: string | null;
	template_color_box: string | null;
	template_color_box_text: string | null;
	template_box_shadow: string | null;
	template_box_border: string | null;
	template_font_family: string | null;
	template_font_size: string | null;
	template_font_weight: string | null;
	template_font_weight_heading: string | null;
	template_font_line_height: string | null;
	template_box_radius: string | null;

	form_width: number | null;
	form_custom_css: string | null;

	form_title: string | null;
	form_description: string | null;
	form_footer_text: string | null;
	form_button_text: string | null;
	form_success_message: string | null;

	form_color_light_text: string | null;
	form_color_light_text_light: string | null;
	form_color_light_accent: string | null;
	form_color_light_accent_text: string | null;
	form_color_light_input: string | null;
	form_color_light_input_text: string | null;
	form_light_input_box_shadow: string | null;
	form_light_input_border: string | null;
	form_light_border_radius: string | null;

	form_color_dark_text: string | null;
	form_color_dark_text_light: string | null;
	form_color_dark_accent: string | null;
	form_color_dark_accent_text: string | null;
	form_color_dark_input: string | null;
	form_color_dark_input_text: string | null;
	form_dark_input_box_shadow: string | null;
	form_dark_input_border: string | null;
	form_dark_border_radius: string | null;
};

export type UserMini = {
	name: string;
	username: string | null;
	picture_url: string | null;
};

export type UserRole = 'owner' | 'admin';

export type User = {
	id: number;
	role: UserRole;
	created_at: number;
	user: UserMini;
};

export type NewsletterList = {
	role: UserRole;
	newsletter: Newsletter;
};

export type Newsletter = {
	id: number;
	subdomain: string;
	created_at: number;
	name: string;
	language_code: string | null;
	is_rtl: boolean;

	metadata: {
		// set when newsletter is created via Hyvor Blogs integration
		hyvor_blogs_integration?: 'true';
	} & Record<string, string>;
} & NewsletterMeta;

export type NewsletterPermissions = {
	can_change_branding: boolean;
};

export interface SubscriberMetadataDefinition {
	id: number;
	created_at: number;
	key: string;
	name: string;
	type: 'text';
}

interface StatsType {
	total: number;
	last_30_days: number;
}

export interface NewsletterStats {
	subscribers: StatsType;
	issues: StatsType;
	bounced_rate: StatsType;
	complained_rate: StatsType;
}

export type List = {
	id: number;
	created_at: number;
	name: string;
	description: string | null;
	subscribers_count: number;
	subscribers_count_last_30d: number;
};

export type NewsletterSubscriberStatus = 'subscribed' | 'pending';
export type NewsletterSubscriberSource = 'console' | 'form' | 'import';

export type Subscriber = {
	id: number;
	email: string;
	status: NewsletterSubscriberStatus;
	list_ids: number[];
	source: NewsletterSubscriberSource;
	subscribed_at: number;
	metadata: Record<string, string>;
};

export type IssueStatus = 'draft' | 'scheduled' | 'sending' | 'failed' | 'sent';

export type Issue = {
	id: number;
	uuid: string;
	created_at: number;
	updated_at: number;
	subject: string;
	content: string;
	sending_profile_id: number | null; // null when the profile was deleted after sending
	status: IssueStatus;
	lists: number[];
	scheduled_at: number | null;
	sending_at: number | null;
	sent_at: number | null;

	total_sends: number;
	opened_sends: number;
	clicked_sends: number;

	sendable_subscribers_count: number;

	// snapshot of the sending profile, set when the issue is sent
	sending_profile_snapshot: {
		from_email: string;
		from_name: string | null;
		reply_to_email: string | null;
		brand_name: string | null;
		brand_logo: string | null;
		brand_url: string | null;
	} | null;

	delivered_rate: number | null;
	bounce_rate: number | null;
	unsubscribe_rate: number | null;
	complaint_rate: number | null;
};

export type IssueStats = Record<'draft' | 'scheduled' | 'sending' | 'sent', number>;

export type SendStatus = 'pending' | 'sent' | 'failed';
export type SendType = 'all' | 'unsubscribed' | 'bounced' | 'complained';

export interface IssueSend {
	id: number;
	created_at: number;
	subscriber: Subscriber | null;
	email: string;
	status: SendStatus;
	sent_at: number | null;
	failed_at: number | null;
	delivered_at: number | null;
	unsubscribed_at: number | null;
	bounced_at: number | null;
	hard_bounce: boolean;
	complained_at: number | null;
}

export type RelayDomainStatus = 'pending' | 'active' | 'warning' | 'suspended';

export type Domain = {
	id: number;
	domain: string;
	dkim_public_key: string;
	dkim_txt_name: string;
	dkim_txt_value: string;
	relay_status: RelayDomainStatus;
	relay_last_checked_at: number | null;
	relay_error_message: string | null;
};

export type ExportStatus = 'pending' | 'completed' | 'failed';

export type Export = {
	id: number;
	created_at: number;
	status: ExportStatus;
	url: string | null;
	error_message: string | null;
};

export type SendingProfile = {
	id: number;
	created_at: number;
	domain_id: number | null;
	from_email: string;
	from_name: string | null;
	reply_to_email: string | null;
	brand_name: string | null;
	brand_logo: string | null;
	brand_url: string | null;
	is_default: boolean;
	is_system: boolean;
};

export type MediaFolder = 'issue_images' | 'newsletter_images' | 'import' | 'export';

export type Media = {
	id: number;
	created_at: number;
	folder: MediaFolder;
	url: string;
	extension: string;
	size: number;
};

export type ImportStatus =
	| 'requires_input'
	| 'pending_approval'
	| 'importing'
	| 'failed'
	| 'completed';

export type Import = {
	id: number;
	created_at: number;
	status: ImportStatus;
	fields: Record<string, string | null> | null;
	csv_fields: string[] | null;
	imported_subscribers: number | null;
	warnings: string | null;
	error_message: string | null;
};

export type ImportLimits = {
	daily_limit_exceeded: boolean;
	monthly_limit_exceeded: boolean;
};

export type ApiKey = {
	id: number;
	name: string;
	scopes: string[];
	key?: string;
	created_at: number;
	is_enabled: boolean;
	last_accessed_at?: number;
};
