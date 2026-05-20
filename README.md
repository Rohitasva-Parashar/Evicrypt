# EviCrypt

Tamper-free digital forensics chain-of-custody website.

EviCrypt provides investigator signup/login, OTP-based 2FA, evidence upload, SHA-512 generation, working-copy storage, backup restoration, verified download, tamper detection, and a plain-text custody log for every major evidence action.

## Main Routes

- `index.html` - public entry page
- `signup.php` - investigator registration
- `login.php` - password + OTP login
- `dashboard.php` - live evidence overview
- `upload.php` - evidence intake, hash generation, backup, database storage
- `download.php` - evidence repository and integrity status
- `download_handler.php` - verified download and tamper restoration
- `audit.php` - text chain-of-custody log viewer

## Setup

1. Install PHP dependencies:

   ```bash
   composer install
   ```

2. Create a local `.env` from `.env.example` and set your database and SMTP credentials.

3. Import or adapt `database/evicrypt.sql` if your database tables are not already created.

4. Serve the project:

   ```bash
   php -S localhost:8080
   ```

The custody text log defaults to `logs/chain_of_custody.log`. Log files and `.env` are intentionally ignored by Git.
