# Invisible to Paid - Newsletter signup page

A self contained newsletter **landing page** for **penroses.co/newsletter**. It is
built to drive traffic to: a branded hero, what subscribers get each week, who it
is for, sample issues, an about section and an FAQ. The signup form collects a
first name and email, adds the person to FluentCRM, puts them on the **Newsletter**
list and adds the **Newsletter** tag.

## What is in here

| File | What it does |
| --- | --- |
| `index.php` | The public signup page and the form handler. |
| `inc/fluentcrm.php` | Talks to FluentCRM (adds the contact, list and tag). |
| `config.sample.php` | Template for your settings. Copy it to `config.php`. |
| `config.php` | **You create this.** Your real settings. Gitignored, never committed. |

## Setup (5 minutes)

1. **Upload** the `newsletter/` folder to your WordPress server, for example to
   `wp-content/newsletter/` or anywhere that can serve PHP. It will be reachable at
   something like `https://penroses.co/newsletter/`.

2. **Create your config** from the template:

   ```bash
   cd newsletter
   cp config.sample.php config.php
   ```

3. **Point it at WordPress.** Open `config.php` and set `wp_load_path` to the full
   path of `wp-load.php` in your WordPress install, for example:

   ```php
   'wp_load_path' => '/var/www/penroses.co/public_html/wp-load.php',
   ```

   That is all you need. In `wp` mode the page uses FluentCRM's own PHP API, so
   **no API keys are required.** With `auto_create_list_tag => true` it will create
   the "Newsletter" list and tag automatically the first time someone signs up.

4. (Optional) If you already created the list and tag in FluentCRM and want to be
   precise, set their numeric IDs in `config.php`:

   ```php
   'list_id' => 3,
   'tag_id'  => 7,
   ```

5. **Test it.** Visit the page, sign up with your own email, and confirm the
   contact appears in FluentCRM with the Newsletter list and tag attached.

## Double opt in

By default `double_optin => true`. New subscribers are created as **pending** and
get a confirmation email. They only count as subscribed once they click confirm.
This is the recommended setup for GDPR and deliverability. To subscribe people
instantly instead, set `double_optin => false`.

> Make sure double opt in is configured under
> **FluentCRM > Settings > Double Optin Settings** so the confirmation email looks right.

## Not on the same server as WordPress?

If the page cannot reach `wp-load.php` (different server), switch to REST mode in
`config.php`:

```php
'mode'          => 'rest',
'site_url'      => 'https://penroses.co',
'rest_username' => 'xxxx', // from FluentCRM > Settings > Managers > REST API
'rest_password' => 'xxxx',
'list_id'       => 3,      // set explicit IDs in rest mode
'tag_id'        => 7,
```

Create the key pair under **FluentCRM > Settings > Managers > REST API** and paste
it here. These values stay in `config.php`, which is gitignored.

## Branding

The page matches the Invisible to Paid brand spec:

- **Fonts:** Oswald (headlines / wordmark), Inter (body). Loaded from Google Fonts.
- **Colours:** navy `#0A0F1C`, white `#F3F4F6`, pink `#E94E77`, blue `#1DA1F2`, grey `#8A93A6`.
- **Wordmark:** `INVISIBLE TO PAID`, "PAID" in pink.

To tweak the look, edit the CSS variables in the `:root` block at the top of `index.php`.

## Security notes

- `config.php` is gitignored. Real credentials never get committed.
- The form has a hidden honeypot field to catch basic spam bots.
- All input is validated and escaped before output.
