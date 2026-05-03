// ═══════════════════════════════════════════════════════════════════════════
//  Tracker.gs — email composition, link rewriting, signature / pixel injection
// ═══════════════════════════════════════════════════════════════════════════

var Tracker = {};

// ---------------------------------------------------------------------------
// send — compose and dispatch a tracked email
//
//  opts {
//    to        : string   required  — recipient address
//    subject   : string   required
//    body      : string   required  — plain text or HTML
//    name      : string   optional  — sender display name
//    cc        : string   optional
//    bcc       : string   optional
//    signature : string   optional  — HTML snippet appended after body
//  }
//
//  Returns the emailId (UUID string) on success.
// ---------------------------------------------------------------------------
Tracker.send = function(opts) {
  const cfg = getConfig_();
  if (!cfg.scriptUrl) {
    throw new Error('Not configured. Run setup() then configure({ scriptUrl: "…" }) first.');
  }

  const emailId = Utilities.getUuid();

  // Ensure we are working with HTML
  let html = opts.body || '';
  if (!/<[a-z][\s\S]*>/i.test(html)) {
    html = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;">' +
           html.replace(/\n/g, '<br>') +
           '</div>';
  }

  // Rewrite every external link for click tracking
  html = Tracker.rewriteLinks_(html, emailId, cfg.scriptUrl);

  // Append signature block (contains hidden pixel)
  html += Tracker.buildTrackingBlock_(emailId, cfg.scriptUrl, opts.signature || null);

  GmailApp.sendEmail(opts.to, opts.subject, '', {
    htmlBody: html,
    name:     opts.name  || '',
    cc:       opts.cc    || undefined,
    bcc:      opts.bcc   || undefined,
  });

  DataStore.logEmail(emailId, opts.to, opts.subject);
  return emailId;
};

// ---------------------------------------------------------------------------
// rewriteLinks_ — replace every href="http(s)://…" with a tracking redirect
// ---------------------------------------------------------------------------
Tracker.rewriteLinks_ = function(html, emailId, scriptUrl) {
  return html.replace(/href="(https?:\/\/[^"#][^"]*)"/gi, function(_, url) {
    // Never double-wrap our own tracking links
    if (url.indexOf(scriptUrl) === 0) return 'href="' + url + '"';
    const tracked =
      scriptUrl +
      '?t=c&id=' + encodeURIComponent(emailId) +
      '&u='      + encodeURIComponent(url);
    return 'href="' + tracked + '"';
  });
};

// ---------------------------------------------------------------------------
// buildTrackingBlock_ — appends an invisible div that holds the tracking pixel
//   and, optionally, the user's custom email signature.
// ---------------------------------------------------------------------------
Tracker.buildTrackingBlock_ = function(emailId, scriptUrl, customSignature) {
  const pixelUrl = scriptUrl + '?t=o&id=' + encodeURIComponent(emailId);

  // Pixel attributes chosen for maximum invisibility across email clients:
  //   • display:none        — hides in most clients
  //   • width/height 1px    — minimal footprint if display:none is ignored
  //   • opacity:0           — invisible even if rendered
  //   • max-height/width    — belt-and-suspenders for Outlook
  //   • mso-hide:all        — Outlook-specific hide
  const pixel =
    '<img src="' + pixelUrl + '" ' +
    'width="1" height="1" border="0" ' +
    'style="display:none;width:1px;height:1px;max-height:1px;max-width:1px;' +
           'opacity:0;overflow:hidden;mso-hide:all;" ' +
    'alt="" />';

  if (customSignature) {
    // Pixel is stitched silently onto the end of the user's signature HTML
    return customSignature + pixel;
  }

  // No signature — wrap pixel in a hidden container so some finicky clients
  // don't accidentally render blank space.
  return (
    '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;" aria-hidden="true">' +
    pixel +
    '</div>'
  );
};

// ---------------------------------------------------------------------------
// getSignatureHtml — builds a professional HTML email signature that embeds
//   the tracking pixel invisibly.  Use this when you want a real signature
//   to appear in the email.  Customize userInfo with your own details.
//
//  userInfo {
//    name    : string
//    title   : string
//    company : string
//    email   : string
//    phone   : string
//    website : string
//  }
//
//  Example usage inside sendTrackedEmail():
//    opts.signature = Tracker.getSignatureHtml(emailId, cfg.scriptUrl, {
//      name:    'Jane Smith',
//      title:   'Head of Growth',
//      company: 'Acme Inc.',
//      email:   'jane@acme.com',
//      phone:   '+1 (555) 123-4567',
//      website: 'https://acme.com',
//    });
// ---------------------------------------------------------------------------
Tracker.getSignatureHtml = function(emailId, scriptUrl, userInfo) {
  const u          = userInfo || {};
  const pixelUrl   = scriptUrl + '?t=o&id=' + encodeURIComponent(emailId);
  const baseStyle  = 'font-family:Arial,sans-serif;font-size:13px;color:#555555;';
  const linkStyle  = 'color:#4a86c8;text-decoration:none;';

  let sig =
    '<div style="' + baseStyle + 'padding-top:16px;margin-top:16px;' +
    'border-top:2px solid #e8e8e8;">';

  if (u.name)    sig += '<div style="font-weight:bold;color:#222222;font-size:14px;">' + u.name    + '</div>';
  if (u.title)   sig += '<div>'                                                         + u.title   + '</div>';
  if (u.company) sig += '<div>'                                                         + u.company + '</div>';
  if (u.email || u.phone) sig += '<div style="margin-top:6px;">';
  if (u.email)   sig += '<a href="mailto:' + u.email + '" style="' + linkStyle + '">' + u.email + '</a>';
  if (u.email && u.phone) sig += '&nbsp;&nbsp;|&nbsp;&nbsp;';
  if (u.phone)   sig += u.phone;
  if (u.email || u.phone) sig += '</div>';
  if (u.website) sig += '<div><a href="' + u.website + '" style="' + linkStyle + '">' + u.website + '</a></div>';

  // Hidden tracking pixel — invisible to all recipients
  sig +=
    '<img src="' + pixelUrl + '" ' +
    'width="1" height="1" border="0" ' +
    'style="display:none;width:1px;height:1px;opacity:0;mso-hide:all;" ' +
    'alt="" />';

  sig += '</div>';
  return sig;
};
