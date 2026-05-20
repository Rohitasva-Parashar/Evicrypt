<?php
require_once __DIR__ . '/app.php';

$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $idProof = trim($_POST['id_proof'] ?? '');
    $plainPassword = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email address.';
        $messageType = 'error';
    } elseif (strlen($plainPassword) < 8) {
        $message = 'Use a password with at least 8 characters.';
        $messageType = 'error';
    } else {
        try {
            $conn = auth_db_connection();
            $password = password_hash($plainPassword, PASSWORD_BCRYPT);

            $stmt = $conn->prepare('INSERT INTO users (email, department, id_proof, password_hash) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $email, $department, $idProof, $password);
            $stmt->execute();

            write_custody_log('SIGNUP', 'SUCCESS', ['email' => $email, 'department' => $department]);
            redirect_to('login.php?created=1');
        } catch (mysqli_sql_exception $error) {
            write_custody_log('SIGNUP', 'ERROR', ['email' => $email, 'message' => $error->getMessage()]);
            $message = 'Signup failed. The account may already exist or the users table needs setup.';
            $messageType = 'error';
        }
    }
}

if (isset($_GET['created'])) {
    $message = 'Account created. Request an OTP to sign in.';
    $messageType = 'success';
}

render_header('Create Account');
?>
<section class="auth-page">
    <div class="auth-card">
        <p class="eyebrow">Investigator registry</p>
        <h1>Create account</h1>
        <p class="muted">Accounts are used for login, upload attribution, download records, and custody log entries.</p>

        <?php if ($message) { echo flash_message($messageType, $message); } ?>

        <form method="post" action="signup.php">
            <label for="email">Government email</label>
            <input id="email" type="email" name="email" autocomplete="email" required>

            <label for="department">Department</label>
            <input id="department" type="text" name="department" placeholder="Cyber Cell, Police, Court, Lab" required>

            <label for="id_proof">Officer or ID proof</label>
            <input id="id_proof" type="text" name="id_proof" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>

            <div class="form-actions" style="margin-top: 18px;">
                <button class="primary" type="submit">Create account</button>
                <a class="button button-secondary" href="login.php">Login</a>
            </div>
        </form>
    </div>
</section>
<?php render_footer(); ?>
