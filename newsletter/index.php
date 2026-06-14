<?php
/**
 * Invisible to Paid - weekly newsletter landing page.
 *
 * Lives at penroses.co/newsletter. Serves the page on GET and handles the
 * signup form on POST. Works with or without JavaScript: JS submits via fetch
 * and gets JSON back, a plain form submit reloads the page with a message.
 *
 * Branding (from the Invisible to Paid brand spec):
 *   Fonts   - Oswald (headlines / wordmark), Inter (body)
 *   Colours - navy #0A0F1C, white #F3F4F6, pink #E94E77, blue #1DA1F2, grey #8A93A6
 */

require __DIR__ . '/inc/fluentcrm.php';

$configFile = __DIR__ . '/config.php';
$config     = file_exists($configFile) ? require $configFile : null;

$errors  = [];
$success = false;

// Values to repopulate the form if there is an error.
$firstName = '';
$email     = '';

function i2p_wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xrw    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return strpos($accept, 'application/json') !== false
        || strtolower($xrw) === 'xmlhttprequest';
}

function i2p_respond_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $honeypot  = trim($_POST['website'] ?? ''); // spam trap, must stay empty

    if ($honeypot !== '') {
        // Looks like a bot. Pretend it worked, do nothing.
        if (i2p_wants_json()) {
            i2p_respond_json(['ok' => true]);
        }
        $success = true;
    } else {
        if ($firstName === '') {
            $errors[] = 'Please tell us your first name.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (!$config) {
            $errors[] = 'The signup form is not set up yet. Please check back soon.';
        }

        if (!$errors) {
            try {
                i2p_subscribe($config, [
                    'email'      => $email,
                    'first_name' => $firstName,
                    'last_name'  => '',
                ]);
                $success = true;
            } catch (Throwable $e) {
                error_log('[i2p-newsletter] ' . $e->getMessage());
                $errors[] = $e->getMessage();
            }
        }

        if (i2p_wants_json()) {
            if ($success) {
                i2p_respond_json(['ok' => true]);
            }
            i2p_respond_json(['ok' => false, 'errors' => $errors], 422);
        }

        if ($success && $config && !empty($config['redirect_after'])) {
            header('Location: ' . $config['redirect_after']);
            exit;
        }
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>The Weekly | Invisible to Paid</title>
    <meta name="description" content="A free weekly letter from inside Invisible to Paid. The real behind the scenes of building and running our coaching business: the tips, the wins, the messy bits, and what is actually working right now.">

    <meta property="og:title" content="The Weekly | Invisible to Paid">
    <meta property="og:description" content="A free weekly letter from inside Invisible to Paid. The real behind the scenes of building and running a business that fits who you are.">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy:      #0A0F1C;
            --navy-card: #111729;
            --navy-soft: #0c1322;
            --white:     #F3F4F6;
            --pink:      #E94E77;
            --pink-dark: #d23a66;
            --blue:      #1DA1F2;
            --grey:      #8A93A6;
            --line:      rgba(243, 244, 246, 0.10);
            --font-head: 'Oswald', 'Arial Narrow', Impact, sans-serif;
            --font-body: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: var(--font-body);
            color: var(--white);
            background: var(--navy);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--pink); }

        .container { max-width: 680px; margin: 0 auto; padding: 0 22px; }

        /* ---- Top bar ---- */
        .topbar { padding: 26px 0; text-align: center; }
        .wordmark {
            font-family: var(--font-head);
            font-weight: 700;
            font-size: 18px;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--white);
        }
        .wordmark .paid { color: var(--pink); }

        /* ---- Hero ---- */
        .hero {
            text-align: center;
            padding: 30px 0 56px;
            background:
                radial-gradient(900px 480px at 78% -10%, rgba(233, 78, 119, 0.20), transparent 60%),
                radial-gradient(820px 520px at 0% 108%, rgba(29, 161, 242, 0.14), transparent 55%);
        }
        .badge {
            display: inline-block;
            font-family: var(--font-head);
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--pink);
            border: 1px solid rgba(233, 78, 119, 0.4);
            border-radius: 999px;
            padding: 6px 16px;
            margin-bottom: 22px;
        }
        h1 {
            font-family: var(--font-head);
            font-weight: 700;
            font-size: 54px;
            line-height: 1.02;
            text-transform: uppercase;
            margin: 0 0 18px;
        }
        h1 .accent { color: var(--pink); }
        .pink-line {
            font-weight: 600;
            font-size: 19px;
            color: var(--white);
            max-width: 540px;
            margin: 0 auto 14px;
        }
        .lead { color: var(--grey); font-size: 16.5px; max-width: 520px; margin: 0 auto 30px; }

        /* ---- Signup card ---- */
        .signup-card {
            background: var(--navy-card);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 26px 24px 22px;
            max-width: 440px;
            margin: 0 auto;
            text-align: left;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.4);
        }
        form { display: grid; gap: 13px; }
        .field label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 6px;
            color: var(--grey);
        }
        .field input {
            width: 100%;
            padding: 14px 16px;
            font-size: 16px;
            font-family: var(--font-body);
            border: 1.5px solid var(--line);
            border-radius: 11px;
            background: var(--navy-soft);
            color: var(--white);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .field input::placeholder { color: #586079; }
        .field input:focus {
            outline: none;
            border-color: var(--pink);
            box-shadow: 0 0 0 3px rgba(233, 78, 119, 0.22);
        }
        .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
        button.cta {
            margin-top: 4px;
            padding: 15px 20px;
            font-family: var(--font-head);
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #fff;
            background: var(--pink);
            border: none;
            border-radius: 11px;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.05s ease;
        }
        button.cta:hover { background: var(--pink-dark); }
        button.cta:active { transform: translateY(1px); }
        button.cta:disabled { opacity: 0.6; cursor: default; }
        .fineprint { font-size: 12.5px; color: var(--grey); margin: 12px 0 0; text-align: center; }
        .note {
            border-radius: 11px;
            padding: 12px 15px;
            font-size: 14.5px;
            margin-bottom: 14px;
        }
        .note.error { background: rgba(233, 78, 119, 0.12); color: #ff97b4; border: 1px solid rgba(233, 78, 119, 0.4); }

        /* ---- Content sections ---- */
        .section { padding: 54px 0; border-top: 1px solid var(--line); }
        .kicker {
            font-family: var(--font-head);
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: var(--pink);
            margin: 0 0 12px;
        }
        h2 {
            font-family: var(--font-head);
            font-weight: 700;
            font-size: 34px;
            line-height: 1.08;
            text-transform: uppercase;
            margin: 0 0 26px;
        }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .item {
            background: var(--navy-card);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 20px 20px;
        }
        .item h3 {
            font-family: var(--font-body);
            font-size: 16px;
            font-weight: 600;
            margin: 0 0 6px;
            color: var(--white);
        }
        .item p { margin: 0; color: var(--grey); font-size: 14.5px; }
        .item .dot {
            display: inline-block;
            width: 10px; height: 10px;
            border-radius: 50%;
            background: var(--pink);
            box-shadow: 0 0 0 4px rgba(233, 78, 119, 0.16);
            margin-bottom: 14px;
        }

        .checks { list-style: none; padding: 0; margin: 0; display: grid; gap: 13px; }
        .checks li { position: relative; padding-left: 32px; font-size: 16px; }
        .checks li::before {
            content: "\2713";
            position: absolute;
            left: 0; top: -1px;
            width: 22px; height: 22px;
            border-radius: 50%;
            background: rgba(29, 161, 242, 0.16);
            color: var(--blue);
            font-size: 13px;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }

        .teaser {
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 15px 18px;
            margin-bottom: 12px;
            background: var(--navy-card);
        }
        .teaser .meta { font-size: 12px; color: var(--grey); letter-spacing: 0.03em; margin-bottom: 4px; }
        .teaser .subj { font-size: 16px; font-weight: 600; color: var(--white); }

        .about p { color: var(--grey); font-size: 16px; margin: 0 0 16px; }
        .about strong { color: var(--white); }

        .faq-q { font-size: 16.5px; font-weight: 600; color: var(--white); margin: 22px 0 5px; }
        .faq-q:first-of-type { margin-top: 0; }
        .faq-a { color: var(--grey); font-size: 15.5px; margin: 0; }

        .final {
            text-align: center;
            background:
                radial-gradient(700px 360px at 50% 120%, rgba(233, 78, 119, 0.18), transparent 60%);
        }
        .final h2 { margin-bottom: 14px; }
        .final p { color: var(--grey); max-width: 460px; margin: 0 auto 26px; font-size: 16.5px; }
        a.cta-button {
            display: inline-block;
            text-decoration: none;
            padding: 16px 34px;
            font-family: var(--font-head);
            font-weight: 600;
            font-size: 17px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #fff;
            background: var(--pink);
            border-radius: 11px;
            transition: background 0.15s ease, transform 0.05s ease;
        }
        a.cta-button:hover { background: var(--pink-dark); }
        a.cta-button:active { transform: translateY(1px); }

        footer { padding: 40px 0 48px; text-align: center; border-top: 1px solid var(--line); }
        footer .wordmark { font-size: 15px; }
        footer p { color: var(--grey); font-size: 13px; margin: 12px 0 0; }
        footer a { text-decoration: none; }

        /* ---- Success state ---- */
        .success-wrap { min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 40px 22px; }
        .success {
            text-align: center;
            background: var(--navy-card);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 44px 36px;
            max-width: 480px;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.4);
        }
        .success .check {
            width: 66px; height: 66px;
            margin: 14px auto 20px;
            border-radius: 50%;
            background: rgba(29, 161, 242, 0.16);
            display: flex; align-items: center; justify-content: center;
            font-size: 32px; color: var(--blue);
        }
        .success h1 { font-size: 40px; margin-bottom: 12px; }
        .success p { color: var(--grey); margin: 0 0 6px; }
        .footer-brand { margin-top: 24px; font-size: 13px; color: var(--grey); }

        @media (max-width: 560px) {
            h1 { font-size: 40px; }
            h2 { font-size: 28px; }
            .grid { grid-template-columns: 1fr; }
            .section { padding: 44px 0; }
        }
    </style>
</head>
<body>
<?php if ($success): ?>
    <div class="success-wrap">
        <div class="success">
            <div class="wordmark">INVISIBLE TO <span class="paid">PAID</span></div>
            <div class="check">&#10003;</div>
            <h1>You're in</h1>
            <?php if ($config && !empty($config['double_optin'])): ?>
                <p>Check your inbox and click the confirmation link to lock in your spot.</p>
                <p>Then watch out for The Weekly landing every week.</p>
            <?php else: ?>
                <p>Your first letter lands soon. Watch out for The Weekly every week.</p>
            <?php endif; ?>
            <div class="footer-brand">
                From Seamus &amp; Mary at <a href="https://penroses.co/invisible-to-paid">Invisible to Paid</a>
            </div>
        </div>
    </div>
<?php else: ?>
<div id="page">

    <div class="topbar">
        <div class="container">
            <div class="wordmark">INVISIBLE TO <span class="paid">PAID</span></div>
        </div>
    </div>

    <!-- HERO -->
    <header class="hero" id="signup">
        <div class="container">
            <span class="badge">The Weekly</span>
            <h1>From invisible<br>to <span class="accent">paid</span>.</h1>
            <p class="pink-line">A free weekly letter from inside our coaching business.</p>
            <p class="lead">
                Every week we pull back the curtain on what we are actually doing: the tips,
                the wins, the messy bits, and what is genuinely working right now. No fluff,
                no filler, no pitch. Just the real how.
            </p>

            <div class="signup-card">
                <div class="note error" id="form-error" <?php echo $errors ? '' : 'style="display:none"'; ?>>
                    <?php echo $errors ? e(implode(' ', $errors)) : ''; ?>
                </div>
                <form id="signup-form" method="post" action="#signup">
                    <div class="field">
                        <label for="first_name">First name</label>
                        <input type="text" id="first_name" name="first_name" autocomplete="given-name"
                               placeholder="Your first name"
                               value="<?php echo e($firstName); ?>" required>
                    </div>
                    <div class="field">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" autocomplete="email"
                               placeholder="you@example.com"
                               value="<?php echo e($email); ?>" required>
                    </div>
                    <div class="hp" aria-hidden="true">
                        <label for="website">Leave this empty</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <button type="submit" class="cta" id="submit-btn">Send me the weekly</button>
                </form>
                <p class="fineprint">Free. One email a week. Unsubscribe any time with one click.</p>
            </div>
        </div>
    </header>

    <!-- WHAT YOU GET -->
    <section class="section">
        <div class="container">
            <p class="kicker">What lands in your inbox</p>
            <h2>What you get every week</h2>
            <div class="grid">
                <div class="item">
                    <span class="dot"></span>
                    <h3>Tips you can use today</h3>
                    <p>One practical idea per issue that you can put to work the same day. Small, sharp, doable.</p>
                </div>
                <div class="item">
                    <span class="dot"></span>
                    <h3>Behind the scenes of the course</h3>
                    <p>How we actually built Invisible to Paid, the decisions, the rebuilds, and the bits we got wrong.</p>
                </div>
                <div class="item">
                    <span class="dot"></span>
                    <h3>What is working right now</h3>
                    <p>The content, the offers, the conversations. What is bringing clients in this week, and what flopped.</p>
                </div>
                <div class="item">
                    <span class="dot"></span>
                    <h3>The honest day to day</h3>
                    <p>The real life of building a business that fits who you are. The wins and the messy middle, both.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- WHO IT'S FOR -->
    <section class="section">
        <div class="container">
            <p class="kicker">Is this for you</p>
            <h2>Written for people building something of their own</h2>
            <ul class="checks">
                <li>You are building a coaching, creator or online business and you want it to actually pay.</li>
                <li>You are tired of feeling invisible while people with half your skill quietly get booked out.</li>
                <li>You want the real how, not recycled motivation and hype.</li>
                <li>You would rather learn from people doing it in real time than from a polished case study.</li>
            </ul>
        </div>
    </section>

    <!-- SAMPLE ISSUES -->
    <section class="section">
        <div class="container">
            <p class="kicker">A taste of it</p>
            <h2>What a typical issue looks like</h2>
            <div class="teaser">
                <div class="meta">The Weekly &middot; Invisible to Paid</div>
                <div class="subj">How we filled our first cohort without spending a penny on ads</div>
            </div>
            <div class="teaser">
                <div class="meta">The Weekly &middot; Invisible to Paid</div>
                <div class="subj">The one post that brought in three clients in a week</div>
            </div>
            <div class="teaser">
                <div class="meta">The Weekly &middot; Invisible to Paid</div>
                <div class="subj">Rebuilding module four after the feedback we did not want to hear</div>
            </div>
            <div class="teaser">
                <div class="meta">The Weekly &middot; Invisible to Paid</div>
                <div class="subj">Why your niche being too vague is costing you clients</div>
            </div>
        </div>
    </section>

    <!-- WHO'S WRITING -->
    <section class="section about">
        <div class="container">
            <p class="kicker">Who is writing</p>
            <h2>Seamus &amp; Mary Penrose</h2>
            <p>
                We run <strong>Invisible to Paid</strong>, where we help people build a business that
                actually fits who they are. We have spent years on stages, a lot of money on our own
                learning, and plenty of expensive lessons figuring out what really moves the needle.
            </p>
            <p>
                The Weekly is where we share it as it happens, in plain language, from one person to
                another. No guru act. Just what we are doing and what we are learning, every week.
            </p>
        </div>
    </section>

    <!-- FAQ -->
    <section class="section">
        <div class="container">
            <p class="kicker">The quick questions</p>
            <h2>Good to know</h2>
            <p class="faq-q">How much does it cost?</p>
            <p class="faq-a">Nothing. The Weekly is completely free.</p>
            <p class="faq-q">How often will you email me?</p>
            <p class="faq-a">Once a week. That is the whole point. One good letter, not a flood.</p>
            <p class="faq-q">Will you spam me or sell my details?</p>
            <p class="faq-a">Never. One email a week, and you can unsubscribe with one click any time.</p>
            <p class="faq-q">Do I need to buy the course?</p>
            <p class="faq-a">No. The Weekly stands on its own. If you ever want the full thing, Invisible to Paid is there, but there is zero pressure.</p>
        </div>
    </section>

    <!-- FINAL CTA -->
    <section class="section final">
        <div class="container">
            <h2>Ready for the weekly?</h2>
            <p>Drop your name and email and your first letter is on its way.</p>
            <a class="cta-button" href="#signup">Sign me up</a>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="wordmark">INVISIBLE TO <span class="paid">PAID</span></div>
            <p>&copy; <?php echo date('Y'); ?> Invisible to Paid &middot; <a href="https://penroses.co">penroses.co</a></p>
        </div>
    </footer>

</div>
<?php endif; ?>

    <script>
        (function () {
            var form = document.getElementById('signup-form');
            if (!form) return;

            var errorBox = document.getElementById('form-error');
            var button = document.getElementById('submit-btn');

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                errorBox.style.display = 'none';
                button.disabled = true;
                button.textContent = 'Signing you up...';

                fetch(window.location.pathname, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: new FormData(form)
                })
                .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
                .then(function (result) {
                    if (result.ok && result.data.ok) {
                        showSuccess();
                    } else {
                        var msg = (result.data.errors || ['Something went wrong. Please try again.']).join(' ');
                        errorBox.textContent = msg;
                        errorBox.style.display = 'block';
                        button.disabled = false;
                        button.textContent = 'Send me the weekly';
                    }
                })
                .catch(function () {
                    errorBox.textContent = 'Could not connect. Please try again.';
                    errorBox.style.display = 'block';
                    button.disabled = false;
                    button.textContent = 'Send me the weekly';
                });
            });

            function showSuccess() {
                var page = document.getElementById('page');
                window.scrollTo({ top: 0, behavior: 'smooth' });
                page.innerHTML =
                    '<div class="success-wrap"><div class="success">' +
                        '<div class="wordmark">INVISIBLE TO <span class="paid">PAID</span></div>' +
                        '<div class="check">&#10003;</div>' +
                        '<h1>You\'re in</h1>' +
                        '<p>Check your inbox and click the confirmation link to lock in your spot.</p>' +
                        '<p>Then watch out for The Weekly landing every week.</p>' +
                        '<div class="footer-brand">From Seamus &amp; Mary at <a href="https://penroses.co/invisible-to-paid">Invisible to Paid</a></div>' +
                    '</div></div>';
            }
        })();
    </script>
</body>
</html>
