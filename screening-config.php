<?php
declare(strict_types=1);
define('ANEMIA_STAFF_BOOT',true);
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store');
header('Cross-Origin-Resource-Policy: same-origin');
require __DIR__.'/_private/database.php';
require __DIR__.'/_private/screening.php';
try {
    $db=anemiaDatabase(require __DIR__.'/_private/config.php');
    $row=$db->query("SELECT version_key,definition FROM anemia_form_version WHERE version_key LIKE 'screening-%' AND state='live' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $config=['version'=>1];
    if ($row) {
        $config=screeningDefinition(json_decode($row['definition'],true,32,JSON_THROW_ON_ERROR));
        $config['version']=(int)substr($row['version_key'],10);
    }
    echo 'window.screeningConfig='.json_encode($config,JSON_HEX_TAG|JSON_THROW_ON_ERROR).';';
} catch (Throwable $e) { http_response_code(503); }
