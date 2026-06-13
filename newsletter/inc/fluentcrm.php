<?php
/**
 * FluentCRM subscribe helpers for the Invisible to Paid newsletter.
 *
 * Public entry point: i2p_subscribe($config, $data)
 *   $data = ['email' => ..., 'first_name' => ..., 'last_name' => ...]
 * Returns true on success. Throws RuntimeException with a friendly message on failure.
 */

/**
 * Route to the right backend based on config mode.
 */
function i2p_subscribe(array $config, array $data)
{
    $mode = $config['mode'] ?? 'wp';

    if ($mode === 'rest') {
        return i2p_subscribe_rest($config, $data);
    }

    return i2p_subscribe_wp($config, $data);
}

/**
 * Add the subscriber using FluentCRM's PHP API by bootstrapping WordPress.
 * No API keys required.
 */
function i2p_subscribe_wp(array $config, array $data)
{
    if (!function_exists('FluentCrmApi')) {
        $wpLoad = $config['wp_load_path'] ?? '';
        if (!$wpLoad || !file_exists($wpLoad)) {
            throw new RuntimeException('Server is not configured correctly (WordPress not found).');
        }
        // Bootstrap WordPress so FluentCRM's functions are available.
        require_once $wpLoad;
    }

    if (!function_exists('FluentCrmApi')) {
        throw new RuntimeException('FluentCRM is not active on this site.');
    }

    $listId = i2p_resolve_list_id($config);
    $tagId  = i2p_resolve_tag_id($config);

    $payload = [
        'email'      => $data['email'],
        'first_name' => $data['first_name'],
        'last_name'  => $data['last_name'],
        'source'     => 'Newsletter signup page',
        'status'     => !empty($config['double_optin']) ? 'pending' : 'subscribed',
    ];

    if ($listId) {
        $payload['lists'] = [$listId];
    }
    if ($tagId) {
        $payload['tags'] = [$tagId];
    }

    $contactApi = FluentCrmApi('contacts');
    $contact    = $contactApi->createOrUpdate($payload);

    if (!$contact) {
        throw new RuntimeException('We could not save your details. Please try again.');
    }

    // Make sure list/tag are attached even if the contact already existed.
    if ($listId && method_exists($contact, 'attachLists')) {
        $contact->attachLists([$listId]);
    }
    if ($tagId && method_exists($contact, 'attachTags')) {
        $contact->attachTags([$tagId]);
    }

    // Fire the double opt in confirmation email for anyone not yet subscribed.
    if (!empty($config['double_optin'])
        && isset($contact->status)
        && $contact->status !== 'subscribed'
        && method_exists($contact, 'sendDoubleOptinEmail')) {
        $contact->sendDoubleOptinEmail();
    }

    return true;
}

/**
 * Resolve the FluentCRM list ID from config, creating it if allowed.
 */
function i2p_resolve_list_id(array $config)
{
    if (!empty($config['list_id'])) {
        return (int) $config['list_id'];
    }

    if (!class_exists('\FluentCrm\App\Models\Lists')) {
        return null;
    }

    $slug  = $config['list_slug'] ?? 'newsletter';
    $title = $config['list_title'] ?? 'Newsletter';

    $list = \FluentCrm\App\Models\Lists::where('slug', $slug)->first();
    if (!$list && !empty($config['auto_create_list_tag'])) {
        $list = \FluentCrm\App\Models\Lists::create(['title' => $title, 'slug' => $slug]);
    }

    return $list ? (int) $list->id : null;
}

/**
 * Resolve the FluentCRM tag ID from config, creating it if allowed.
 */
function i2p_resolve_tag_id(array $config)
{
    if (!empty($config['tag_id'])) {
        return (int) $config['tag_id'];
    }

    if (!class_exists('\FluentCrm\App\Models\Tag')) {
        return null;
    }

    $slug  = $config['tag_slug'] ?? 'newsletter';
    $title = $config['tag_title'] ?? 'Newsletter';

    $tag = \FluentCrm\App\Models\Tag::where('slug', $slug)->first();
    if (!$tag && !empty($config['auto_create_list_tag'])) {
        $tag = \FluentCrm\App\Models\Tag::create(['title' => $title, 'slug' => $slug]);
    }

    return $tag ? (int) $tag->id : null;
}

/**
 * Add the subscriber over the FluentCRM REST API (no WordPress bootstrap).
 */
function i2p_subscribe_rest(array $config, array $data)
{
    $siteUrl  = rtrim($config['site_url'] ?? '', '/');
    $username = $config['rest_username'] ?? '';
    $password = $config['rest_password'] ?? '';

    if (!$siteUrl || !$username || !$password) {
        throw new RuntimeException('Server is not configured correctly (missing REST credentials).');
    }

    $endpoint = $siteUrl . '/wp-json/fluent-crm/v2/subscribers';

    $payload = [
        'email'      => $data['email'],
        'first_name' => $data['first_name'],
        'last_name'  => $data['last_name'],
        'source'     => 'Newsletter signup page',
        'status'     => !empty($config['double_optin']) ? 'pending' : 'subscribed',
    ];

    if (!empty($config['list_id'])) {
        $payload['lists'] = [(int) $config['list_id']];
    }
    if (!empty($config['tag_id'])) {
        $payload['tags'] = [(int) $config['tag_id']];
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_USERPWD        => $username . ':' . $password,
        CURLOPT_TIMEOUT        => 15,
    ]);

    $response = curl_exec($ch);
    $status   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('Could not reach the mailing list service: ' . $error);
    }

    if ($status < 200 || $status >= 300) {
        throw new RuntimeException('The mailing list service rejected the request (HTTP ' . $status . ').');
    }

    return true;
}
