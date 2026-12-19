<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/database.php';
if (setting('DB_HOST') === '') exit(1);
for($i=0;$i<24;$i++){
    try {
        db()->exec(file_get_contents(__DIR__.'/schema.sql'));
        checkDatabase(); echo "MySQL schema ready\n"; exit(0);
    } catch (Throwable $e) {sleep(3);}
}
fwrite(STDERR,"MySQL schema not available\n"); exit(1);
