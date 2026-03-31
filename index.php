<?php
// index.php - Redireciona para login ou dashboard
require_once 'config/session.php';
if (autenticado()) {
    header('Location: /oficina_ac/pages/dashboard.php');
} else {
    header('Location: /oficina_ac/login.php');
}
exit;
