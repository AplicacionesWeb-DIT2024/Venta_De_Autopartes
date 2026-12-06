<?php
// Vercel monta la función en /api, pero Laravel debe ver las rutas completas, por lo que se requiere index.php desde /public
$_SERVER['SCRIPT_NAME'] = '/index.php';

require __DIR__ . '/../public/index.php';