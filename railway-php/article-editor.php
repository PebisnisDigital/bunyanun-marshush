<?php
declare(strict_types=1);

function bunSlug(string $text): string {
    $ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text);
    return trim(substr(preg_replace('/[^a-z0-9]+/','-',strtolower($ascii===false?'':$ascii)),0,115),'-');
}
function bunLength(string $text): int { return preg_match_all('/./us',$text) ?: 0; }
function bunWords(string $text): array { return preg_split('/[^\p{L}\p{N}]+/u',trim($text),-1,PREG_SPLIT_NO_EMPTY) ?: []; }
function bunHas(string $text,string $keyword): bool {
    return $keyword!==''&&preg_match('~(?:^|[^\p{L}\p{N}])'.preg_quote($keyword,'~').'(?:$|[^\p{L}\p{N}])~iu',implode(' ',bunWords($text)))===1;
}
function bunLink(string $url,bool $image=false): bool {
    if(strlen($url)>1000||preg_match('~[\x00-\x20\x7f\\\\]~',$url))return false;
    if(!$image&&preg_match('~^/(?!/)~',$url))return true;
    $u=parse_url($url);
    return (bool)($u&&filter_var($url,FILTER_VALIDATE_URL)&&($u['scheme']??null)==='https'&&!isset($u['user'])&&!isset($u['pass']));
}
function bunInline(string $text): string {
    $chunks=preg_split('~(!?\[[^\]\n]{1,200}\]\([^\s)]+\)|\*\*[^*\n]+\*\*|\*[^*\n]+\*|__[^_\n]+__)~u',$text,-1,PREG_SPLIT_DELIM_CAPTURE)?:[$text];
    $out='';
    foreach($chunks as $part) {
        if(preg_match('~^(!?)\[([^\]]+)\]\(([^\s)]+)\)$~u',$part,$m)&&bunLink($m[3],$m[1]==='!')){
            $out.=$m[1]==='!'?'<img loading="lazy" referrerpolicy="no-referrer" src="'.esc($m[3]).'" alt="'.esc($m[2]).'">':'<a href="'.esc($m[3]).'" rel="noopener noreferrer">'.esc($m[2]).'</a>';
        }elseif(str_starts_with($part,'**')&&str_ends_with($part,'**')&&strlen($part)>4){$out.='<strong>'.esc(substr($part,2,-2)).'</strong>';}
        elseif(str_starts_with($part,'__')&&str_ends_with($part,'__')&&strlen($part)>4){$out.='<u>'.esc(substr($part,2,-2)).'</u>';}
        elseif(str_starts_with($part,'*')&&str_ends_with($part,'*')&&strlen($part)>2){$out.='<em>'.esc(substr($part,1,-1)).'</em>';}
        else {$out.=esc($part);}
    }
    return $out;
}
function bunArticleHtml(string $body,bool $formatted): string {
    if(!$formatted)return '<div class="paragraphs">'.nl2br(esc($body)).'</div>';
    $lines=preg_split('/\R/u',$body)?:[$body]; $out='';$list='';$paragraph=[];
    $flush=function() use (&$out,&$paragraph,&$list):void {
        if($list!==''){$out.='</'.$list.'>';$list='';}
        if($paragraph){$out.='<p>'.implode('<br>',array_map('bunInline',$paragraph)).'</p>';$paragraph=[];}
    };
    for($i=0;$i<count($lines);$i++){
        $line=trim($lines[$i]);
        if($line===''){$flush();continue;}
        if(str_starts_with($line,'|')&&isset($lines[$i+1])&&preg_match('~^\s*\|(?:\s*:?-{3,}:?\s*\|)+\s*$~',$lines[$i+1])){
            $flush();$cells=fn($s)=>explode('|',trim(trim($s),'|'));$out.='<div class="article-table"><table><thead><tr>';
            foreach($cells($line) as $cell)$out.='<th scope="col">'.bunInline(trim($cell)).'</th>';
            $out.='</tr></thead><tbody>';$i++;
            while(isset($lines[$i+1])&&str_starts_with(trim($lines[$i+1]),'|')){
                $out.='<tr>';foreach($cells($lines[++$i]) as $cell)$out.='<td>'.bunInline(trim($cell)).'</td>';$out.='</tr>';
            }
            $out.='</tbody></table></div>';continue;
        }
        if(preg_match('/^(#{2,4})\s+(.+)$/u',$line,$m)){$flush();$tag='h'.strlen($m[1]);$out.='<'.$tag.'>'.bunInline($m[2]).'</'.$tag.'>';continue;}
        if(preg_match('/^>\s+(.+)$/u',$line,$m)){$flush();$out.='<blockquote>'.bunInline($m[1]).'</blockquote>';continue;}
        if(preg_match('/^([-*]|\d+\.)\s+(.+)$/u',$line,$m)){
            $tag=ctype_digit($m[1][0])?'ol':'ul';if($list!==$tag){$flush();$out.='<'.$tag.'>';$list=$tag;}
            $out.='<li>'.bunInline($m[2]).'</li>';continue;
        }
        if($list!=='')$flush();$paragraph[]=$line;
    }
    $flush();return $out;
}
function bunSeo(array $p): array {
    $title=trim($p['title']??'');$seo=trim($p['seo_title']??'')?:$title;$body=trim($p['body']??'');
    $keyword=implode(' ',bunWords($p['focus_keyword']??''));$desc=trim($p['excerpt']??'');$slug=$p['slug']??'';
    $paragraphs=array_values(array_filter(array_map('trim',preg_split('/\R\s*\R/u',$body)?:[])));
    $plain=preg_replace('~!?\[([^\]]+)\]\([^\s)]+\)~u','$1',$body)??$body;
    $words=count(bunWords($plain));$intro=$paragraphs[0]??'';
    $formatted=!empty($p['formatted']);$bad=0;$h2=0;$last=1;$headings=0;$links=0;$internal=0;$labeled=0;$images=0;$alts=0;
    if($formatted){
      preg_match_all('/^(#{2,4})\s+.+$/mu',$body,$hm);
      foreach($hm[1] as $h){$n=strlen($h);$headings++;if($n===2)$h2++;if($n>$last+1)$bad++;$last=$n;}
      preg_match_all('~(!?)\[([^\]\n]{0,200})\]\(([^\s)]+)\)~u',$body,$lm,PREG_SET_ORDER);
      foreach($lm as $m){
        $image=$m[1]==='!';if(!bunLink($m[3],$image))continue;
        if($image){$images++;$alts+=(int)(trim($m[2])!=='');continue;}
        $links++;$internal+=(int)(str_starts_with($m[3],'/')||strcasecmp((string)parse_url($m[3],PHP_URL_HOST),(string)($p['host']??''))===0);
        $labeled+=(int)(!preg_match('~^(?:https?:|klik(?: di sini)?$|di sini$|link$)~i',trim($m[2]))&&trim($m[2])!=='');
      }
    }
    if(!empty($p['cover'])){$images++;$alts+=(int)(trim($p['cover_alt']??'')!=='');}
    $long=count(array_filter($paragraphs,fn($v)=>count(bunWords($v))>120));
    $checks=[];$add=function(string $group,string $label,int $max,int $earned,string $tip)use(&$checks){$checks[]=compact('group','label','max','earned','tip');};
    $add('Kata kunci','Frasa fokus tersedia',4,$keyword!==''?4:0,'Isi satu frasa utama sesuai topik pembaca.');
    $add('Kata kunci','Kata kunci di judul',6,bunHas($title,$keyword)?6:0,'Pakai frasa utama di judul jika terdengar alami.');
    $add('Kata kunci','Kata kunci di pembuka',5,bunHas($intro,$keyword)?5:0,'Perkenalkan topik sejak paragraf pertama.');
    $add('Kata kunci','Kata kunci di isi',5,bunHas($plain,$keyword)?5:0,'Bahas topiknya tanpa mengulang frasa secara berlebihan.');
    $n=bunLength($seo.' | Bunyanun Marshush');
    $add('Judul SEO','Judul pencarian tersedia',5,$seo!==''?5:0,'Isi judul artikel atau judul SEO khusus.');
    $add('Judul SEO','Panjang judul',5,$seo===''?0:($n>=25&&$n<=70?5:3),'Panjang judul yang disarankan: 25–70 karakter, termasuk nama situs.');
    $n=bunLength($desc);
    $add('Deskripsi','Ringkasan unik',5,$n>0?5:0,'Tulis ringkasan yang menjelaskan manfaat artikel.');
    $add('Deskripsi','Panjang deskripsi',5,$n===0?0:($n>=70&&$n<=165?5:3),'Gunakan 70–165 karakter sebagai panduan.');
    $add('URL','Slug deskriptif',5,$slug!==''&&strlen($slug)<=100?5:($slug!==''?3:0),'Gunakan alamat singkat dan jelas. URL lama tidak berubah.');
    $add('URL','Kata kunci di slug',5,bunHas($slug,$keyword)?5:0,'Masukkan frasa yang relevan saat membuat URL baru.');
    $add('Struktur','Subjudul H2',8,$h2>0?8:($words>0&&$words<=120?4:0),'Bagi artikel panjang dengan subjudul H2.');
    $add('Struktur','Urutan subjudul',7,$words>0&&$bad===0?7:0,'Gunakan H2 sebelum H3 dan H4.');
    $add('Keterbacaan','Isi tersedia',5,$words>0?5:0,'Tulis jawaban yang bermanfaat. Google tidak menetapkan jumlah kata minimum.');
    $add('Keterbacaan','Pembagian paragraf',5,$words===0?0:($words<=120||count($paragraphs)>=2?5:2),'Pisahkan gagasan dengan baris kosong.');
    $add('Keterbacaan','Paragraf mudah dipindai',5,$words===0?0:($long===0?5:($long<count($paragraphs)?3:0)),'Pertimbangkan memecah paragraf di atas 120 kata.');
    $add('Tautan','Tautan internal',5,$internal>0?5:0,'Tautkan artikel atau program Bunyanun yang terkait.');
    $add('Tautan','Teks tautan jelas',5,$links>0?(int)round(5*$labeled/$links):0,'Jelaskan tujuan tautan, bukan sekadar “klik di sini”.');
    $add('Gambar','Media pendukung',4,$images>0?4:0,'Tambahkan foto jika memperjelas isi.');
    $add('Gambar','Deskripsi gambar',6,$images>0?(int)round(6*$alts/$images):0,'Isi alt text yang menjelaskan gambar.');
    $score=array_sum(array_column($checks,'earned'));
    $summary=$desc?:trim(preg_replace('/\s+/u',' ',$plain)??$plain);
    if(bunLength($summary)>165)$summary=implode('',array_slice(preg_split('//u',$summary,-1,PREG_SPLIT_NO_EMPTY)?:[],0,162)).'…';
    return ['score'=>$title!==''||$words>0||$keyword!==''?$score:null,'checks'=>$checks,'stats'=>['words'=>$words,'headings'=>$headings,'internal'=>$internal,'images'=>$images],
        'preview'=>['title'=>$seo,'summary'=>$summary,'slug'=>$slug]];
}
