# Sending Profiles

A sending profile defines **who an issue is sent from** and **how it is branded**. You can create multiple sending profiles and pick one for each issue. For example, you can send your weekly digest from `news@example.com` and your product updates from `product@example.com`, each with its own name, logo, and reply address.

You can manage sending profiles at **Console &rarr; Settings &rarr; Sending Profiles**.

<!-- TODO: add a screenshot with <DocsImage> (see Import.md) -->
> **Screenshot: sending profiles list** (screenshot coming soon)

<h2 id="fields">Fields</h2>

<h3 id="sender">Sender</h3>

- **From email**: the address your issues are sent from. It has two parts: a username and one of your verified domains (see [Domains](#domains)).
- **From name**: the name subscribers see in their inbox. If it is empty, the name of your newsletter is used.

<h3 id="reply-to">Reply-to</h3>

Replies from subscribers go to this address. If you leave it empty, replies go to the from email.

<h3 id="branding">Branding</h3>

Branding is shown in the header of the email.

- **Brand name**: shown with your logo. If it is empty, the from name is used.
- **Brand URL**: the logo and the brand name link to this URL.
- **Brand logo**: an image shown in the header.

<!-- TODO: add a screenshot with <DocsImage> -->
> **Screenshot: edit sending profile modal with the live preview** (screenshot coming soon)

<h2 id="preview">Preview</h2>

When you create or edit a sending profile, the modal shows a live preview next to the form. The preview shows the sender and reply-to as an email client would, and the issue body with your branding. Use the toggle to switch between **desktop** and **mobile** views. The preview updates as you type.

The preview uses an example issue on the settings page. When you open the modal from a draft issue, it uses that issue.

<h2 id="domains">Domains</h2>

You can only send from domains that are added and verified in **Console &rarr; Domains**. In the sending profile form, pick the domain from the dropdown. It lists your first 25 verified domains, and you can search to find the others. Use the **Manage your domains** link to add or verify a domain.

If you delete a domain, all sending profiles that use it are deleted too. Issues that were using a deleted profile fall back to the system sending profile, and if the deleted profile was the default, another profile becomes the default.

<h2 id="system-and-default">System and Default profiles</h2>

- **System**: created automatically for every newsletter, and sends from a Hyvor Post address. It can be edited (name, reply-to, branding) but not deleted, so there is always a profile to send with.
- **Default**: used for new issues. Only one profile is the default. You can change it from the profile's menu. You can still pick another profile for each issue.

<h2 id="choose">Choosing a profile for an issue</h2>

In the draft editor, use **Send as** in the header to choose the profile for the issue. You can also create or edit profiles from there without leaving the editor.

<!-- TODO: add a screenshot with <DocsImage> -->
> **Screenshot: "Send as" in the draft editor** (screenshot coming soon)

<h2 id="limits">Limits</h2>

A newsletter can have up to **100** sending profiles.

<h2 id="api">API</h2>

You can manage sending profiles with the [Console API](/api-console#sending-profile).
