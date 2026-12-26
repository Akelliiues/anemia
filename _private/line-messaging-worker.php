<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
define('ANEMIA_STAFF_BOOT',true);
require __DIR__.'/database.php';
require __DIR__.'/network.php';
require __DIR__.'/service-settings.php';
require __DIR__.'/line-messaging.php';

try {
    $config=require __DIR__.'/config.php';
    $db=anemiaDatabase($config);
    initializeAnemia($db,$config);
    if ((int)$db->query("SELECT GET_LOCK(CONCAT('anemia-line-',SHA1(DATABASE())),0)")->fetchColumn()!==1) exit;
    anemiaDeliverLine($db);
} catch (Throwable $error) {
    fwrite(STDERR,'Anemia LINE worker failed ('.get_class($error).')'.PHP_EOL);
    exit(1);
}
