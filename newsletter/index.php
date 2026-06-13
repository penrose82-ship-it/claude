<?php
/**
 * Invisible to Paid - weekly newsletter signup page.
 *
 * Serves the signup page on GET and handles the form on POST. Works with or
 * without JavaScript: JS submits via fetch and gets JSON back, a plain form
 * submit reloads the page with an inline message.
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
    <meta name="description" content="A weekly letter from inside Invisible to Paid. Behind the scenes of building and running the course, what is working, and the day to day of building a business that fits who you are.">
    <style>
        :root {
            --ink: #1f2230;
            --muted: #5c6070;
            --cream: #faf7f2;
            --card: #ffffff;
            --accent: #e8604c;
            --accent-dark: #c94a37;
            --line: #ece6dd;
            --red: #e35d5b;
            --yellow: #f2b13c;
            --blue: #4d8bd6;
            --green: #5aa977;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: var(--ink);
            background: var(--cream);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        .wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 20px;
        }
        .card {
            background: var(--card);
            width: 100%;
            max-width: 560px;
            border-radius: 22px;
            padding: 44px 40px 38px;
            box-shadow: 0 20px 60px rgba(31, 34, 48, 0.10);
            border: 1px solid var(--line);
        }
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--accent-dark);
            margin-bottom: 18px;
        }
        .dots { display: inline-flex; gap: 4px; }
        .dots span { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
        .dots .r { background: var(--red); }
        .dots .y { background: var(--yellow); }
        .dots .b { background: var(--blue); }
        .dots .g { background: var(--green); }
        h1 {
            font-size: 30px;
            line-height: 1.2;
            margin: 0 0 14px;
            letter-spacing: -0.02em;
        }
        .lead { color: var(--muted); font-size: 17px; margin: 0 0 22px; }
        ul.inside {
            list-style: none;
            padding: 0;
            margin: 0 0 28px;
            display: grid;
            gap: 10px;
        }
        ul.inside li {
            position: relative;
            padding-left: 28px;
            color: var(--ink);
            font-size: 15.5px;
        }
        ul.inside li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 7px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: rgba(232, 96, 76, 0.14);
            box-shadow: inset 0 0 0 4px var(--accent);
        }
        form { display: grid; gap: 14px; }
        .field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--ink);
        }
        .field input {
            width: 100%;
            padding: 14px 16px;
            font-size: 16px;
            border: 1.5px solid var(--line);
            border-radius: 12px;
            background: #fff;
            color: var(--ink);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .field input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(232, 96, 76, 0.15);
        }
        .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
        button {
            margin-top: 4px;
            padding: 15px 20px;
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            background: var(--accent);
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.05s ease;
        }
        button:hover { background: var(--accent-dark); }
        button:active { transform: translateY(1px); }
        button:disabled { opacity: 0.6; cursor: default; }
        .fineprint { font-size: 13px; color: var(--muted); margin: 14px 0 0; text-align: center; }
        .note {
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 15px;
            margin-bottom: 20px;
        }
        .note.error { background: #fdecea; color: #b23a2a; border: 1px solid #f5c9c2; }
        .success {
            text-align: center;
            padding: 8px 0 4px;
        }
        .success .check {
            width: 64px; height: 64px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: rgba(90, 169, 119, 0.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 32px; color: var(--green);
        }
        .success h1 { margin-bottom: 10px; }
        .footer-brand { margin-top: 26px; text-align: center; font-size: 13px; color: var(--muted); }
        .footer-brand a { color: var(--accent-dark); text-decoration: none; font-weight: 600; }
        @media (max-width: 520px) {
            .card { padding: 32px 22px 28px; border-radius: 18px; }
            h1 { font-size: 25px; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <main class="card">
        <?php if ($success): ?>
            <div class="success" id="signup-success">
                <div class="check">&#10003;</div>
                <h1>You are in.</h1>
                <p class="lead">
                    <?php if ($config && !empty($config['double_optin'])): ?>
                        Check your inbox and click the confirmation link to lock in your spot.
                        Then keep an eye out every week.
                    <?php else: ?>
                        Your first letter lands soon. Keep an eye on your inbox every week.
                    <?php endif; ?>
                </p>
                <div class="footer-brand">
                    From Mary at <a href="https://penroses.co/invisible-to-paid">Invisible to Paid</a>
                </div>
            </div>
        <?php else: ?>
            <div class="eyebrow">
                <span class="dots"><span class="r"></span><span class="y"></span><span class="b"></span><span class="g"></span></span>
                The Weekly &middot; Invisible to Paid
            </div>

            <h1>The behind the scenes of building a business that fits who you are.</h1>

            <p class="lead">
                One letter a week from Mary. Real, useful, no fluff. The stuff we are
                actually doing as we build and run Invisible to Paid.
            </p>

            <ul class="inside">
                <li>Tips you can use that same day</li>
                <li>Behind the scenes of how we built the course</li>
                <li>How we run it week to week, what is working and what is not</li>
                <li>The honest day to day of building this thing</li>
            </ul>

            <div class="note error" id="form-error" <?php echo $errors ? '' : 'style="display:none"'; ?>>
                <?php echo $errors ? e(implode(' ', $errors)) : ''; ?>
            </div>

            <form id="signup-form" method="post" action="">
                <div class="field">
                    <label for="first_name">First name</label>
                    <input type="text" id="first_name" name="first_name" autocomplete="given-name"
                           value="<?php echo e($firstName); ?>" required>
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" autocomplete="email"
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
                        '<div class="check">&#10003;</div>' +
                        '<h1>You are in.</h1>' +
                        '<p class="lead">Check your inbox and click the confirmation link to lock in your spot. Then keep an eye out every week.</p>' +
                        '<div class="footer-brand">From Mary at <a href="https://penroses.co/invisible-to-paid">Invisible to Paid</a></div>' +
                    '</div>';
            }
        })();
    </script>
</body>
</html>
