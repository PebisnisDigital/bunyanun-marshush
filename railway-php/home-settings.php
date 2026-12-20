<?php
declare(strict_types=1);
require_once __DIR__.'/home-settings-media.php';

const HOME_AREAS=[
    'banners'=>'Slider sorotan','categories'=>'Pintasan kategori','kisah'=>'Bacaan Inspiratif',
    'program'=>'Kategori Donasi','berita'=>'Program Unggulan','artikel'=>'Informasi Zakat',
    'kemitraan'=>'Kemitraan CSR','video'=>'Video Inspiratif','informasi-donatur'=>'Informasi Donatur',
    'cerita'=>'Doa-doa Orang Baik','syarat'=>'Ajakan Donasi'
];
const HOME_DEFAULT_PROGRAMS=['seribu-rupiah-untuk-lahirnya-seribu-ulama','zakat-maal'];
const HOME_MAX_SLIDES=8;
const HOME_SLIDES=[
    ['Hadiah Quran','Hadiahkan Al-Qur’an','Bantu sediakan mushaf Al-Qur’an.'],
    ['Pendidikan Santri','Mencetak 1.000 Ulama','Dukung pendidikan calon ulama.'],
    ['Sedekah Rutin','Sedekah Subuh','Bantu kebutuhan harian pesantren.'],
    ['Wakaf Pesantren','Bangun Pesantren','Bantu sediakan sarana belajar santri.']
];

function bunHomeDefault(): array {
    return [
        'opening'=>'Portal Donasi','article_mode'=>'auto','articles'=>[],'programs'=>HOME_DEFAULT_PROGRAMS,'hidden'=>[],
        'slides'=>array_map(static fn($a,$i)=>['label'=>$a[0],'title'=>$a[1],'caption'=>$a[2],'image'=>'','program'=>'','preset'=>$i], HOME_SLIDES,array_keys(HOME_SLIDES)),
        'photos'=>['opening'=>'','csr'=>'']
    ];
}
function bunHomeText(mixed $v,int $max,string $label,bool $required=false): string {
    $s=is_string($v)?trim($v):'';
    if(strlen($s)>$max*4 || !preg_match('//u',$s) || preg_match('/[\x00-\x1f\x7f]/',$s) ||
       preg_match_all('/./us',$s)>$max || ($required&&$s==='')){
        throw new DomainException("$label harus diisi dengan benar (maks. $max karakter).");
    }
    return $s;
}
function bunHomeImage(mixed $v,string $label): string {
    $url=bunHomeText($v,500,$label);
    if($url!==''&&!bunHomeMediaId($url)&&!validCover($url))throw new DomainException("$label harus berupa tautan HTTPS langsung.");
    return $url;
}
function bunHomeSlugs(mixed $values,int $limit): array {
    if(!is_array($values))return [];
    $out=[];
    foreach(array_slice($values,0,$limit) as $v){
        if($v==='')continue;
        if(!is_string($v)||!bunProgramSlug($v))throw new DomainException('Pilihan konten tidak valid.');
        if(!in_array($v,$out,true))$out[]=$v;
    }
    return $out;
}
function bunHomeNormalize(array $input): array {
    $cfg=bunHomeDefault();
    $cfg['opening']=bunHomeText($input['opening']??$cfg['opening'],55,'Judul pembuka',true);
    $cfg['article_mode']=($input['article_mode']??null)==='manual'?'manual':'auto';
    $cfg['articles']=bunHomeSlugs($input['articles']??[],8);
    $cfg['programs']=array_key_exists('programs',$input)?bunHomeSlugs($input['programs'],6):HOME_DEFAULT_PROGRAMS;
    $cfg['hidden']=array_values(array_intersect(array_keys(HOME_AREAS),is_array($input['hidden']??null)?array_filter($input['hidden'],'is_string'):[]));
    if(array_key_exists('slides',$input)){
        if(!is_array($input['slides'])||count($input['slides'])>HOME_MAX_SLIDES)throw new DomainException('Maksimal '.HOME_MAX_SLIDES.' slide.');
        $cfg['slides']=[];
        foreach(array_values($input['slides']) as $i=>$slide){
            if(!is_array($slide))throw new DomainException('Format slide tidak valid.');
            $program=$slide['program']??'';
            if(!is_string($program)||($program!==''&&!bunProgramSlug($program)))throw new DomainException('Tujuan slide tidak valid.');
            $preset=filter_var($slide['preset']??($i<count(HOME_SLIDES)?$i:-1),FILTER_VALIDATE_INT);
            if($preset===false||$preset < -1||$preset>=count(HOME_SLIDES))throw new DomainException('Gambar bawaan slide tidak valid.');
            $cfg['slides'][]=[
                'label'=>bunHomeText($slide['label']??'',36,'Label slide'),
                'title'=>bunHomeText($slide['title']??'',70,'Judul slide',true),
                'caption'=>bunHomeText($slide['caption']??'',135,'Ringkasan slide'),
                'image'=>bunHomeImage($slide['image']??'','Foto slide'),
                'program'=>$program,'preset'=>$preset
            ];
        }
    }
    $photos=is_array($input['photos']??null)?$input['photos']:[];
    foreach($cfg['photos'] as $key=>$unused)$cfg['photos'][$key]=bunHomeImage($photos[$key]??'','Foto beranda');
    return $cfg;
}
function bunHomeDecode(?string $json): array {
    $v=$json===null?null:json_decode($json,true);
    return is_array($v)?bunHomeNormalize($v):bunHomeDefault();
}
function bunHomeSettings(): array {
    return query('SELECT revision,draft,published,updated_at FROM bun_home_settings WHERE id=1')->fetch()?:[];
}
function bunHomeEligiblePrograms(): array {
    $today=(new DateTimeImmutable('today',new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    return query("SELECT id,slug,title,summary,has_image,legacy_cover,revision FROM bun_programs WHERE state='published' AND listed=1 AND (ends_on IS NULL OR ends_on>=?) ORDER BY sort_order,id DESC",[$today])->fetchAll();
}
function bunHomeEligibleArticles(): array {
    return query('SELECT slug,title,excerpt,cover_url,on_home FROM bun_articles WHERE published_at IS NOT NULL ORDER BY published_at DESC,id DESC')->fetchAll();
}
function bunHomePicked(array $map,array $slugs): array {
    $out=[];foreach($slugs as $slug)if(isset($map[$slug]))$out[]=$map[$slug];return $out;
}
function bunHomePublicData(array $cfg,bool $preview=false): array {
    $pm=array_column(bunHomeEligiblePrograms(),null,'slug');
    $am=array_column(bunHomeEligibleArticles(),null,'slug');
    $programs=[];
    foreach(bunHomePicked($pm,$cfg['programs']) as $row){
        $summary=$row['summary']?:match($row['slug']){
            'seribu-rupiah-untuk-lahirnya-seribu-ulama'=>'Pendidikan dan pembinaan santri',
            'zakat-maal'=>'Mushaf untuk santri dan masyarakat',
            default=>'Lihat tujuan dan detail program'
        };
        $programs[]=['slug'=>$row['slug'],'title'=>$row['title'],'summary'=>$summary,'image'=>bunProgramCover($row)];
    }
    $articles=$cfg['article_mode']==='manual'?bunHomePicked($am,$cfg['articles']):
        array_slice(array_values(array_filter($am,static fn($v)=>(bool)$v['on_home'])),0,8);
    $articles=array_map(static fn($v)=>['slug'=>$v['slug'],'title'=>$v['title'],'cover_url'=>$v['cover_url']],$articles);
    $slides=$cfg['slides'];
    foreach($slides as &$slide){
        if($slide['program']!==''&&!isset($pm[$slide['program']]))$slide['program']='-';
        $slide['image']=bunHomeMediaSource($slide['image'],$preview);
    }
    unset($slide);
    $photos=array_map(static fn($photo)=>bunHomeMediaSource($photo,$preview),$cfg['photos']);
    return ['opening'=>$cfg['opening'],'slides'=>$slides,'photos'=>$photos,'hidden'=>$cfg['hidden'],'programs'=>$programs,'articles'=>$articles,'articleManual'=>$cfg['article_mode']==='manual','preview'=>$preview];
}
function bunHomeRender(?array $data): never {
    $html=file_get_contents('/var/www/html/v3/index.html');
    if($html===false){http_response_code(503);exit('Beranda belum dapat dimuat.');}
    if($data!==null){
        $json=json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
        $html=str_replace('</head>','<script id="bun-home-data" type="application/json">'.$json.'</script></head>',$html);
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;exit;
}
