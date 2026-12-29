<?php
session_start();

unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['customer_phone']);
unset($_SESSION['customer_email']);

header("Location: index.php?msg=logout_success");
exit;
