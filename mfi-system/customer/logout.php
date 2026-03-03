<?php
session_start();
unset($_SESSION['client_id'], $_SESSION['client_code'], $_SESSION['client_first_name'], $_SESSION['client_last_name']);
header('Location: index.php');
exit;
