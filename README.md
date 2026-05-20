# EviCrypt

Tamper-free digital forensics chain of custody project.

EviCrypt is a PHP-based evidence upload and download prototype with OTP email verification and SHA-512 file integrity checks.

## Setup

1. Install PHP dependencies:

   ```bash
   composer install
   ```

2. Configure environment variables using `.env.example` as a reference.

   The app reads database and SMTP settings from environment variables:

   ```text
   DB_HOST
   DB_USER
   DB_PASSWORD
   DB_DATABASE
   SMTP_HOST
   SMTP_USERNAME
   SMTP_PASSWORD
   SMTP_PORT
   SMTP_FROM_EMAIL
   SMTP_FROM_NAME
   ```

3. Serve the project with your local PHP server or web server.
