<?php
/**
 * Invisible to Paid - weekly newsletter signup page.
 *
 * Serves the signup page on GET and handles the form on POST. Works with or
 * without JavaScript: JS submits via fetch and gets JSON back, a plain form
 * submit reloads the page with an inline message.
 *
 * Branding (from the Invisible to Paid brand spec):
 *   Fonts  - Oswald (headlines / wordmark), Inter (body)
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
    <meta name="description" content="A weekly letter from inside Invisible to Paid. The real behind the scenes of building and running the course, what is working, and the day to day of building a business that fits who you are.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy:      #0A0F1C;
            --navy-card: #111729;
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
        body {
            margin: 0;
            font-family: var(--font-body);
            color: var(--white);
            background: var(--navy);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        /* Subtle brand beam, echoing the carousel backgrounds. */
        .wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background:
                radial-gradient(900px 500px at 78% -8%, rgba(233, 78, 119, 0.18), transparent 60%),
                radial-gradient(800px 520px at 0% 110%, rgba(29, 161, 242, 0.14), transparent 55%);
        }
        .card {
            background: var(--navy-card);
            width: 100%;
            max-width: 560px;
            border-radius: 20px;
            padding: 40px 40px 34px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.45);
            border: 1px solid var(--line);
        }
        .wordmark {
            font-family: var(--font-head);
            font-weight: 700;
            font-size: 17px;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--white);
            margin-bottom: 26px;
        }
        .wordmark .paid { color: var(--pink); }

        .badge {
            display: inline-block;
            font-family: var(--font-head);
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: var(--pink);
            border: 1px solid rgba(233, 78, 119, 0.4);
            border-radius: 999px;
            padding: 5px 14px;
            margin-bottom: 18px;
        }
        h1 {
            font-family: var(--font-head);
            font-weight: 700;
            font-size: 46px;
            line-height: 1.04;
            text-transform: uppercase;
            margin: 0 0 16px;
            letter-spacing: 0.005em;
        }
        .pink-line {
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 18px;
            color: var(--pink);
            margin: 0 0 18px;
        }
        .lead { color: var(--grey); font-size: 16px; margin: 0 0 24px; }
        ul.inside {
            list-style: none;
            padding: 0;
            margin: 0 0 30px;
            display: grid;
            gap: 11px;
        }
        ul.inside li {
            position: relative;
            padding-left: 26px;
            color: var(--white);
            font-size: 15.5px;
        }
        ul.inside li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 9px;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--pink);
            box-shadow: 0 0 0 4px rgba(233, 78, 119, 0.16);
        }
        form { display: grid; gap: 14px; }
        .field label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 7px;
            color: var(--grey);
        }
        .field input {
            width: 100%;
            padding: 14px 16px;
            font-size: 16px;
            font-family: var(--font-body);
            border: 1.5px solid var(--line);
            border-radius: 11px;
            background: #0c1322;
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
        button {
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
        button:hover { background: var(--pink-dark); }
        button:active { transform: translateY(1px); }
        button:disabled { opacity: 0.6; cursor: default; }
        .fineprint { font-size: 13px; color: var(--grey); margin: 14px 0 0; text-align: center; }
        .note {
            border-radius: 11px;
            padding: 13px 16px;
            font-size: 15px;
            margin-bottom: 20px;
        }
        .note.error { background: rgba(233, 78, 119, 0.12); color: #ff97b4; border: 1px solid rgba(233, 78, 119, 0.4); }
        .success { text-align: center; padding: 6px 0 4px; }
        .success .check {
            width: 64px; height: 64px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: rgba(29, 161, 242, 0.16);
            display: flex; align-items: center; justify-content: center;
            font-size: 32px; color: var(--blue);
        }
        .footer-brand { margin-top: 28px; text-align: center; font-size: 13px; color: var(--grey); }
        .footer-brand a { color: var(--pink); text-decoration: none; font-weight: 600; }
        @media (max-width: 520px) {
            .card { padding: 30px 22px 26px; border-radius: 16px; }
            h1 { font-size: 36px; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <main class="card">
        <?php if ($success): ?>
            <div class="success" id="signup-success">
                <div class="wordmark">INVISIBLE TO <span class="paid">PAID</span></div>
                <div class="check">&#10003;</div>
                <h1>You're in</h1>
                <p class="lead">
                    <?php if ($config && !empty($config['double_optin'])): ?>
                        Check your inbox and click the confirmation link to lock in your spot.
                        Then watch out for it landing every week.
                    <?php else: ?>
                        Your first letter lands soon. Watch out for it every week.
                    <?php endif; ?>
                </p>
                <div class="footer-brand">
                    From Seamus &amp; Mary at <a href="https://penroses.co/invisible-to-paid">Invisible to Paid</a>
                </div>
            </div>
        <?php else: ?>
            <div class="wordmark">INVISIBLE TO <span class="paid">PAID</span></div>

            <span class="badge">The Weekly</span>

            <h1>One letter.<br>Every week.</h1>

            <p class="pink-line">The real behind the scenes of building and running Invisible to Paid.</p>

            <p class="lead">
                No fluff, no filler. Just the stuff we are actually doing as we build this thing,
                in your inbox once a week.
            </p>

            <ul class="inside">
                <li>Tips you can use that same day</li>
                <li>Behind the scenes of how we built the course</li>
                <li>How we run it week to week, what is working and what is not</li>
                <li>The honest day to day of building a business that fits who you are</li>
            </ul>

            <div class="note error" id="form-error" <?php echo $errors ? '' : 'style="display:none"'; ?>>
                <?php echo $errors ? e(implode(' ', $errors)) : ''; ?>
            </div>

            <form id="signup-form" method="post" action="">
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
                <button type="submit" id="submit-btn">Send me the weekly</button>
            </form>

            <p class="fineprint">
                No spam. One email a week. Unsubscribe any time with one click.
            </p>
        <?php endif; ?>
        </main>
    </div>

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

                fetch(window.location.href, {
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
                var card = document.querySelector('.card');
                card.innerHTML =
                    '<div class="success">' +
                        '<div class="wordmark">INVISIBLE TO <span class="paid">PAID</span></div>' +
                        '<div class="check">&#10003;</div>' +
                        '<h1>You\'re in</h1>' +
                        '<p class="lead">Check your inbox and click the confirmation link to lock in your spot. Then watch out for it landing every week.</p>' +
                        '<div class="footer-brand">From Seamus &amp; Mary at <a href="https://penroses.co/invisible-to-paid">Invisible to Paid</a></div>' +
                    '</div>';
            }
        })();
    </script>
</body>
</html>
