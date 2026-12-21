<script lang="ts">
	import { Callout } from '@hyvor/design/components';
</script>

# Signup Form API

Embedding Hyvor Post's [built-in signup](./form) form is cool. Know what's even cooler? Building your own. With one public HTTP endpoint, you can create a signup form that matches your site pixel by pixel, in any framework, or let an AI assistant write it for you.

<h2 id="subscribe">Subscribe</h2>

```
POST https://post.hyvor.com/api/public/form/subscribe
```

- No authentication is needed, and CORS is enabled for all origins, so you can call it directly from the browser.
- Send a JSON body (`Content-Type: application/json`). The response is JSON.
- Subscriptions use **double opt-in**. A new subscriber is created with the `pending` status and gets an email with a confirmation link. They are subscribed only after they click it.

**Request**

```ts
interface Request {
    newsletter_subdomain: string;
    email: string;
    // lists to subscribe to. If not set, the subscriber is added to all lists.
    lists?: string[];
}
```

`newsletter_subdomain` is your newsletter's subdomain. You can find it at **Console &rarr; Settings &rarr; Newsletter &rarr; Newsletter Subdomain**.

`lists` is an array of list names. You can find them at **Console &rarr; Home**. If a list does not exist, the request fails with a `422` error.

**Response**

A successful request always returns an empty JSON object, whether the email is new or already subscribed:

```json
{}
```

- **New email**: a `pending` subscriber is created and a confirmation email is sent.
- **Existing email**: nothing changes right away. A confirmation email is sent, and the given lists are added to the subscriber only after they click the link. Existing subscribers are not removed from their lists. If they are already subscribed to all the given lists, no email is sent.

<Callout type="info">
	Always show a message like "Check your inbox to confirm your subscription" after a successful
	request. The subscriber is not active until they confirm.
</Callout>

<h2 id="errors">Errors</h2>

Failed requests return a non-2xx status code and a JSON body with a `message`:

```json
{ "message": "Newsletter not found" }
```

- `422`: validation failed. Invalid email, missing or unknown `lists`, or newsletter not found.
- `429`: rate limit exceeded. See the `Retry-After` header.

The `message` is safe to show to your users.

<h2 id="rate-limits">Rate limits</h2>

- **30 requests per minute** per IP address.
- **2 requests per minute** and **6 requests per hour** for the same email address.

Responses include `X-RateLimit-Limit`, `X-RateLimit-Remaining`, and `X-RateLimit-Reset` (seconds until the window resets) headers. When a limit is exceeded, we return `429` with a `Retry-After` header (in seconds). Handle this in your UI, for example by disabling the button and showing a countdown.

<h2 id="example">Example: a custom form</h2>

```html
<form id="signup">
    <input type="email" name="email" placeholder="you@example.com" required />
    <button type="submit">Subscribe</button>
    <p id="message"></p>
</form>

<script>
    const ENDPOINT = "https://post.hyvor.com/api/public/form/subscribe";
    const SUBDOMAIN = "your-subdomain";

    document.getElementById("signup").addEventListener("submit", async (e) => {
        e.preventDefault();
        const message = document.getElementById("message");

        const res = await fetch(ENDPOINT, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                newsletter_subdomain: SUBDOMAIN,
                email: new FormData(e.target).get("email"),
                lists: ["Weekly Updates"],
            }),
        });
        const data = await res.json();

        message.textContent = res.ok
            ? "Check your inbox to confirm your subscription."
            : data.message;
    });
</script>
```

<h2 id="more">Need more automation?</h2>

This API is best for custom signup forms with double opt-in. If you need more automation, such as adding subscribers without confirmation, setting metadata, or managing lists, see the [Console API](/docs/api-console#create-update-subscriber).
