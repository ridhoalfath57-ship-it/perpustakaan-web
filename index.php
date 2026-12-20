<?php
require_once __DIR__ . '/config/helpers.php';
arahkan(empty($_SESSION['user']) ? 'auth/login.php' : 'pages/dashboard.php');
