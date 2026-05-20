<?php
require_once __DIR__ . '/app.php';

write_custody_log('LOGOUT', 'SUCCESS');
$_SESSION = [];
session_destroy();
redirect_to('login.php');
