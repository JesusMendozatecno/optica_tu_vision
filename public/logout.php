<?php
/**
 * Óptica Tu Visión — Cerrar sesión
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

logout_user();

// Regenerar ID de sesión para evitar fijación (session fixation)
session_regenerate_id(true);

flash_set('success', t('success_logout'));
redirect(BASE_URL . '/index.php');
