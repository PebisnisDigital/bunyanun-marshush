<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
try { checkDatabase(); echo '{"ok":true}'; }
catch (Throwable $e) {http_response_code(503); echo '{"ok":false}';}
