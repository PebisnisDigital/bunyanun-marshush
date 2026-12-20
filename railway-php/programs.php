<?php
declare(strict_types=1);

const BUN_PROGRAM_IMAGES=['image/jpeg','image/png','image/webp','image/avif'];
const BUN_PROGRAM_STATUS=['draft'=>'Draf','published'=>'Terbit','archived'=>'Arsip'];

function bunProgramSlug(string $value): bool {
    return strlen($value)<=115 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$value)===1;
}
function bunPublishedProgram(string $slug,bool $lock=false): ?array {
    if(!bunProgramSlug($slug)) return null;
    return query("SELECT p.* FROM bun_programs p WHERE p.slug=? AND p.state='published'".($lock?' FOR UPDATE':''),[$slug])->fetch()?:null;
}
function bunProgramsPublicList(): array {
    return query("SELECT p.* FROM bun_programs p WHERE state='published' AND listed=1 ORDER BY sort_order,id DESC")->fetchAll();
}
function bunProgramCover(array $p): ?string {
    if(!empty($p['has_image'])) return '/program-media/'.(int)$p['id'].'?v='.(int)$p['revision'];
    $legacy=$p['legacy_cover']??'';
    return in_array($legacy,['/v3/migrasi/ulama.webp','/v3/migrasi/quran.webp'],true)?$legacy:null;
}
function bunProgramAmounts(): array {
    return array_column(query("SELECT l.program_id,SUM(d.amount) AS amount FROM bun_donation_program_links l JOIN bun_donations d ON d.id=l.donation_id WHERE d.status='verified' GROUP BY l.program_id")->fetchAll(),'amount','program_id');
}
function bunProgramAmount(array $row,array $amounts): int {
    // Legacy snapshot is shown separately until transactions are verified here.
    return (int)($amounts[(int)$row['id']]??$row['legacy_collected']??0);
}
function bunProgramSeed(): void {
    foreach(require __DIR__.'/program-seed.php' as $item)
        query("INSERT INTO bun_programs (slug,title,body,legacy_cover,legacy_collected,sort_order,listed,state) VALUES (?,?,?,?,?,?,?,'published') ON DUPLICATE KEY UPDATE slug=VALUES(slug)",$item);
}
function bunProgramAccepts(array $p): bool {
    return empty($p['ends_on'])||$p['ends_on']>=(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
}
