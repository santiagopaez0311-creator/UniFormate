<?php
// GET reportes.php?tipo=precios|empresas|consultas&formato=json|csv|pdf  (solo Administrador)
require_once __DIR__ . '/../../Config/helpers.php';
require_once __DIR__ . '/../ReporteController.php';
ReporteController::manejar($pdo);