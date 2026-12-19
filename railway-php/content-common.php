<?php
declare(strict_types=1);
function esc(mixed $value): string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function analyticsSettings(): array {
    return query('SELECT enabled,ga_id FROM bun_analytics_settings WHERE id=1')->fetch() ?: ['enabled'=>0,'ga_id'=>null];
}
function validCover(string $url): bool {
    if ($url === '') return true;
    $u = parse_url($url);
    return strlen($url)<=1000 && filter_var($url,FILTER_VALIDATE_URL) && ($u['scheme']??'')==='https' && !isset($u['user'],$u['pass']) && !isset($u['user']) && !isset($u['pass']);
}
function timeWib(?string $v): string {
    return $v ? (new DateTimeImmutable($v,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i').' WIB' : '–';
}
