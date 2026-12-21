<?php
/**
 * Óptica Tu Visión — Cerrar sesión
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

logout_user();
unset($_SESSION['flash']);

// Regenerar ID de sesión para evitar fijación (session fixation)
session_regenerate_id(true);

redirect(BASE_URL . '/index.php');
