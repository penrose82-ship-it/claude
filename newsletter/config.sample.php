<?php
/**
 * Invisible to Paid - Newsletter signup config (SAMPLE)
 *
 * Copy this file to config.php and fill in the values for your server.
 * config.php is gitignored so your real settings never get committed.
 *
 *   cp config.sample.php config.php
 */

return [

    /*
     * How to talk to FluentCRM.
     *
     *   'wp'   - Recommended. The page bootstraps WordPress and uses FluentCRM's
     *            built in PHP API. No API keys needed. Use this when the page
     *            lives on the same server as the WordPress / FluentCRM install.
     *
     *   'rest' - Fallback. The page calls the FluentCRM REST API over HTTPS with
     *            a username and password. Use this only if the page is NOT on the
     *            same server as WordPress.
     */
    'mode' => 'wp',

    /* ---- WP mode settings ---- */

    // Absolute path to wp-load.php in your WordPress install.
    // e.g. '/var/www/penroses.co/public_html/wp-load.php'
    'wp_load_path' => '/path/to/your/wordpress/wp-load.php',

    /* ---- REST mode settings (only used when mode = 'rest') ---- */

    'site_url'      => 'https://penroses.co',
    // FluentCRM > Settings > Managers > REST API  (create a key pair)
    'rest_username' => '',
    'rest_password' => '',

    /* ---- The list and tag every signup gets added to ---- */

    // If you already know the numeric IDs in FluentCRM, set them here. This is
    // the most reliable option. Leave as null to look up / create by slug below.
    'list_id'  => null,
    'tag_id'   => null,

    // Used to find (or, in wp mode, auto create) the list and tag when no ID is set.
    'list_title' => 'Newsletter',
    'list_slug'  => 'newsletter',
    'tag_title'  => 'Newsletter',
    'tag_slug'   => 'newsletter',

    // wp mode only: create the list/tag automatically if they do not exist yet.
    'auto_create_list_tag' => true,

    /* ---- Behaviour ---- */

    // Double opt in: subscriber is created as "pending" and sent a confirmation
    // email. They only count as subscribed once they click confirm. Recommended
    // for GDPR and deliverability. Set false to subscribe immediately.
    'double_optin' => true,

    // Optional. Full URL to send people to after a successful signup. Leave blank
    // to show the built in thank you message on the same page.
    'redirect_after' => '',
];
