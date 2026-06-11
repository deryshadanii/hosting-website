<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

session_unset();
session_destroy();

header("Location: " . BASE_URL . "/auth/login.php?success=" . urlencode("Logout berhasil."));
exit;
