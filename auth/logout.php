<?php
// Déconnexion : on vide puis on détruit la session.
require_once __DIR__ . '/../includes/helpers.php';

$_SESSION = [];
session_destroy();

redirect('login.php');
