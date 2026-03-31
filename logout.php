<?php
// logout.php
require_once 'config/session.php';
session_destroy();
header('Location: /oficina_ac/login.php');
exit;
