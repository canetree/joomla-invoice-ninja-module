# Client Invoices for Invoice Ninja (mod_ctc_invoiceninja_invoices)

Displays the logged-in Joomla user’s invoices from a self-hosted Invoice Ninja v5 instance. Includes filters and an optional “Email me a secure portal link” button.

## Requirements
- Joomla 5 (or 4), PHP 8.1+
- cURL PHP extension
- Invoice Ninja v5 self-hosted URL + API token
- Client contact email in Invoice Ninja must match the Joomla user’s email (or store client_id in a custom user field)

## Install
1. Extensions → Install → Upload the ZIP.
2. Create the module, assign it to a position/page (access = Registered).

## Configure
- API Base URL: e.g. `https://inv.canetree.com`
- API Token: Create in Invoice Ninja → Settings → Account Management.
- Mapping Mode:
  - Email (default): match by Joomla user email.
  - Custom field: set a Joomla user custom field (e.g. `ninja_client_id`) to the exact Invoice Ninja `client_id`.
- Per-page, Include paid, Status filter, Hide zero-balance, Cache TTL
- Enable magic link: shows a button that emails a secure portal link to the user.
- Upgrade to Pro for: custom field mapping, include paid/status filters, magic link, more.

## How it works
- Resolves the Invoice Ninja client_id for the logged-in user (email or custom field).
- Fetches invoices with `client_id` scope only.
- Renders number, date, due, status, balance, with a View/Pay link via the invitation token.

## Security
- API calls are server-side; token is never exposed.
- Module never fetches global invoices; always scoped by client_id.
- Use HTTPS. Consider restricting your Ninja admin `/login` path by IP and redirecting root `/` → `/client/login`.

## Troubleshooting
- “No invoices found”: ensure the Joomla user email equals the Invoice Ninja client contact email, and that invoice is Sent (has an invitation).
- “Unable to load invoices”: verify API Base URL, token, and PHP cURL.
- Magic link not received: check Ninja mail settings (SMTP), and spam folder.

## Disclaimer
- This module is a third-party integration developed by Cane Tree Corp and is not affiliated with or endorsed by the Invoice Ninja project or its developers.

## License and Support
- GPLv3. No warranty.
- Community support via GitHub issues (add your repo link).
