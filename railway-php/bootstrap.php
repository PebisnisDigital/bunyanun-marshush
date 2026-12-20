<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/database.php';
require __DIR__.'/programs.php';
if (setting('DB_HOST') === '') exit(1);
for($i=0;$i<24;$i++){
    try {
        foreach (explode(';',file_get_contents(__DIR__.'/schema.sql')) as $sql) if(trim($sql)!=='') db()->exec($sql);
        bunProgramSeed();
        checkDatabase(); echo "MySQL schema ready\n"; exit(0);
    } catch (Throwable $e) {sleep(3);}
}
fwrite(STDERR,"MySQL schema not available\n"); exit(1);
