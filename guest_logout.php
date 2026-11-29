<?php
require 'config/db.php';
require 'includes/functions.php';

unset($_SESSION['guest_account_id'], $_SESSION['guest_account_name']);
redirect('index.php');
