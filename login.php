<?php
require_once __DIR__ . '/app.php';

$message = '';
$messageType = 'info';
$next = $_GET['next'] ?? $_POST['next'] ?? 'dashboard.php';

if (isset($_GET['created'])) {
    $message = 'Account created. Request an OTP to sign in.';
    $messageType = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $otp = trim($_POST['otp'] ?? '');

    try {
        $conn = auth_db_connection();
        $stmt = $conn->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $otpMatches = $user && hash_equals((string) ($user['otp_code'] ?? ''), $otp);
        $otpFresh = $user && !empty($user['otp_expiry']) && time() < strtotime($user['otp_expiry']);

        if ($user && password_verify($password, $user['password_hash']) && $otpMatches && $otpFresh) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'email' => $user['email'],
                'department' => $user['department'] ?? '',
                'id_proof' => $user['id_proof'] ?? '',
            ];

            write_custody_log('LOGIN', 'SUCCESS', ['email' => $email]);
            redirect_to(preg_match('/^[A-Za-z0-9_.-]+\.php$/', $next) ? $next : 'dashboard.php');
        }

        write_custody_log('LOGIN', 'FAILED', ['email' => $email]);
        $message = 'Invalid password, OTP, or expired OTP.';
        $messageType = 'error';
    } catch (Throwable $error) {
        write_custody_log('LOGIN', 'ERROR', ['email' => $email, 'message' => $error->getMessage()]);
        $message = 'Login is unavailable: ' . $error->getMessage();
        $messageType = 'error';
    }
}

render_header('Login');
?>
<section class="auth-page">
    <div class="auth-card">
        <p class="eyebrow">Secure access</p>
        <h1>Investigator login</h1>
        <p class="muted">Use your registered email, password, and one-time code.</p>

        <?php if ($message) { echo flash_message($messageType, $message); } ?>
        <div id="otpMessage"></div>

        <form method="post" action="login.php">
            <input type="hidden" name="next" value="<?php echo e($next); ?>">

            <label for="email">Government email</label>
            <input id="email" type="email" name="email" autocomplete="email" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>

            <label for="otp">One-time password</label>
            <input id="otp" type="text" name="otp" inputmode="numeric" minlength="6" maxlength="6" required>

            <div class="form-actions" style="margin-top: 18px;">
                <button class="primary" type="submit">Login</button>
                <button class="button button-secondary" id="sendOtpButton" type="button">Send OTP</button>
            </div>
        </form>

        <p class="help-text">New user? <a href="signup.php">Create an investigator account</a>.</p>
    </div>
</section>

<script>
document.getElementById('sendOtpButton').addEventListener('click', async () => {
    const email = document.getElementById('email').value.trim();
    const target = document.getElementById('otpMessage');

    if (!email) {
        target.innerHTML = '<div class="notice notice-warning">Enter your email before requesting an OTP.</div>';
        return;
    }

    const response = await fetch('send_otp.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({email})
    });
    const text = await response.text();
    target.innerHTML = '<div class="notice ' + (response.ok ? 'notice-success' : 'notice-error') + '">' + text.replace(/[<>&]/g, c => ({'<':'&lt;','>':'&gt;','&':'&amp;'}[c])) + '</div>';
});
</script>
<?php render_footer(); ?>
