<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

const ANEMIA_VIDEO_MAX = 50 * 1024 * 1024;

function anemiaKnowledgeVideoRoots(): array
{
    $default=getenv('ANEMIA_KNOWLEDGE_VIDEO_STORAGE') ?: dirname(__DIR__,2).'/anemia-knowledge-media-'.substr(hash('sha256',dirname(__DIR__)),0,12);
    $extra=json_decode(getenv('ANEMIA_KNOWLEDGE_VIDEO_ROOTS') ?: '{}',true);
    $roots=['default'=>$default,'inside'=>__DIR__.'/knowledge-media'];
    foreach (is_array($extra)?$extra:[] as $key=>$path) {
        if (is_string($key) && preg_match('/^[a-z][a-z0-9_-]{0,31}$/D',$key) && is_string($path) && !isset($roots[$key])) $roots[$key]=$path;
    }
    return $roots;
}

function anemiaKnowledgeVideoRoot(string $path,bool $create=false): ?string
{
    if (!preg_match('~^(?:/|[a-zA-Z]:[/\\\\])~D',$path)) return null;
    $webRoot=realpath($_SERVER['DOCUMENT_ROOT']??'') ?: dirname(__DIR__);
    $appRoot=realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    $normalize=static function(string $value): string {
        $value=rtrim(str_replace('\\','/',$value),'/').'/';
        return DIRECTORY_SEPARATOR==='\\'?strtolower($value):$value;
    };
    $isPrivate=static function(string $value)use($normalize,$webRoot,$appRoot): bool {
        return !str_starts_with($normalize($value),$normalize($webRoot)) && !str_starts_with($normalize($value),$normalize($appRoot));
    };
    $resolved=realpath($path);
    if ($resolved===false && $create) {
        $parent=realpath(dirname($path));
        $name=basename($path);
        if ($parent===false || !preg_match('/^[a-zA-Z0-9_.-]+$/D',$name) || in_array($name,['.','..'],true) ||
            !$isPrivate($parent.DIRECTORY_SEPARATOR.$name)) return null;
        @mkdir($path,0700);
        $resolved=realpath($path);
    }
    return $resolved!==false && is_dir($resolved) && $isPrivate($resolved)?$resolved:null;
}

function anemiaKnowledgeVideoDirectory(string $key,string $path,bool $create): ?string
{
    if ($key!=='inside') return anemiaKnowledgeVideoRoot($path,$create && $key==='default');
    if (!is_file(__DIR__.'/.htaccess') || is_link($path)) return null;
    if ($create && !is_dir($path)) @mkdir($path,0700);
    $resolved=realpath($path);
    return $resolved===__DIR__.DIRECTORY_SEPARATOR.'knowledge-media' && is_dir($resolved)?$resolved:null;
}

function anemiaKnowledgeVideoStorageKey(PDO $db): string
{
    return (string)($db->query('SELECT storage_key FROM anemia_knowledge_video_storage WHERE id=1')->fetchColumn() ?: 'default');
}

function anemiaKnowledgeVideoSaveStorage(PDO $db,mixed $key): void
{
    $roots=anemiaKnowledgeVideoRoots();
    if (!is_string($key) || !in_array($key,['inside','default'],true)) throw new DomainException('กรุณาเลือกตำแหน่งจัดเก็บวิดีโอ');
    $dir=anemiaKnowledgeVideoDirectory($key,$roots[$key],true);
    if ($dir===null || !is_writable($dir)) throw new DomainException('พื้นที่จัดเก็บนี้ยังไม่พร้อมเขียนไฟล์');
    $db->prepare('INSERT INTO anemia_knowledge_video_storage(id,storage_key) VALUES (1,?) ON DUPLICATE KEY UPDATE storage_key=VALUES(storage_key)')->execute([$key]);
}

function anemiaKnowledgeVideoPath(string $reference,?PDO $db=null,bool $write=false): ?string
{
    if (!preg_match('/^@upload:([a-f0-9]{32})$/D',$reference,$matches)) return null;
    // A valid reference is enough for callers that only distinguish uploads from URLs.
    if ($db===null) return $matches[1].'.mp4';
    $roots=anemiaKnowledgeVideoRoots();
    $key=anemiaKnowledgeVideoStorageKey($db);
    $keys=$write?[$key]:array_unique([$key,...array_keys($roots)]);
    foreach ($keys as $candidate) {
        if (!isset($roots[$candidate])) continue;
        $dir=anemiaKnowledgeVideoDirectory($candidate,$roots[$candidate],$write);
        if ($dir===null) continue;
        $path=$dir.DIRECTORY_SEPARATOR.$matches[1].'.mp4';
        if ($write ? is_writable($dir) : (is_file($path) && !is_link($path))) return $path;
    }
    return null;
}

function anemiaKnowledgeVideoUpload(PDO $db,array $file): string
{
    if (($file['error']??null)!==UPLOAD_ERR_OK || ($file['size']??0)<1 || $file['size']>ANEMIA_VIDEO_MAX ||
        !is_string($file['tmp_name']??null) || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('กรุณาเลือกไฟล์ MP4 ไม่เกิน 50 MB หรือตรวจขนาดอัปโหลดที่โฮสต์รองรับ');
    }
    if (!class_exists('finfo') || (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])!=='video/mp4') {
        throw new DomainException('กรุณาเลือกไฟล์วิดีโอ MP4');
    }
    $reference='@upload:'.bin2hex(random_bytes(16));
    $path=anemiaKnowledgeVideoPath($reference,$db,true);
    if ($path===null || !move_uploaded_file($file['tmp_name'],$path)) {
        throw new DomainException('บันทึกไฟล์วิดีโอไม่ได้ กรุณาตรวจพื้นที่จัดเก็บของโฮสต์');
    }
    return $reference;
}

function anemiaKnowledgeVideoClean(PDO $db,string $reference): void
{
    $path=anemiaKnowledgeVideoPath($reference,$db);
    if (!$path) return;
    $query=$db->prepare('SELECT 1 FROM anemia_knowledge_media WHERE video_url=? LIMIT 1');
    $query->execute([$reference]);
    if (!$query->fetchColumn() && is_file($path)) @unlink($path);
}

function anemiaKnowledgeVideoStream(PDO $db,string $slot,string $edition): never
{
    $query=$db->prepare('SELECT video_url FROM anemia_knowledge_media WHERE slot=? AND edition=?');
    $query->execute([$slot,$edition]);
    $path=anemiaKnowledgeVideoPath((string)$query->fetchColumn(),$db);
    $file=$path?@fopen($path,'rb'):false;
    if (!$file) { http_response_code(404); exit; }
    $size=(int)fstat($file)['size'];
    $first=0;
    $last=$size-1;
    header('Content-Type: video/mp4');
    header('Accept-Ranges: bytes');
    header('Cache-Control: '.($edition==='draft'?'private, no-store':'public, max-age=30'));
    $range=$_SERVER['HTTP_RANGE']??'';
    if ($range!=='') {
        if (!preg_match('/^bytes=(\d*)-(\d*)$/D',$range,$match) || ($match[1]==='' && $match[2]==='')) {
            http_response_code(416); header("Content-Range: bytes */$size"); exit;
        }
        if ($match[1]==='') $first=max(0,$size-(int)$match[2]);
        else {
            $first=(int)$match[1];
            if ($match[2]!=='') $last=min($last,(int)$match[2]);
        }
        if ($first>$last) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $first-$last/$size");
    }
    $remaining=$last-$first+1;
    header('Content-Length: '.$remaining);
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        fseek($file,$first);
        while ($remaining>0 && !connection_aborted()) {
            $chunk=fread($file,min(65536,$remaining));
            if ($chunk===false || $chunk==='') break;
            echo $chunk;
            $remaining-=strlen($chunk);
        }
    }
    fclose($file);
    exit;
}
