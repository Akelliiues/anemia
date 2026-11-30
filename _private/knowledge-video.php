<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

const ANEMIA_VIDEO_MAX = 50 * 1024 * 1024;

function anemiaKnowledgeVideoPath(string $reference): ?string
{
    if (!preg_match('/^@upload:([a-f0-9]{32})$/D',$reference,$matches)) return null;
    $storage=getenv('ANEMIA_KNOWLEDGE_VIDEO_STORAGE') ?: dirname(__DIR__,2).'/anemia-knowledge-media-'.substr(hash('sha256',dirname(__DIR__)),0,12);
    return rtrim($storage,'/\\').DIRECTORY_SEPARATOR.$matches[1].'.mp4';
}

function anemiaKnowledgeVideoUpload(array $file): string
{
    if (($file['error']??null)!==UPLOAD_ERR_OK || ($file['size']??0)<1 || $file['size']>ANEMIA_VIDEO_MAX ||
        !is_string($file['tmp_name']??null) || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('กรุณาเลือกไฟล์ MP4 ไม่เกิน 50 MB หรือตรวจขนาดอัปโหลดที่โฮสต์รองรับ');
    }
    if (!class_exists('finfo') || (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])!=='video/mp4') {
        throw new DomainException('กรุณาเลือกไฟล์วิดีโอ MP4');
    }
    $reference='@upload:'.bin2hex(random_bytes(16));
    $path=anemiaKnowledgeVideoPath($reference);
    $dir=dirname($path);
    if ((!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) || !move_uploaded_file($file['tmp_name'],$path)) {
        throw new DomainException('บันทึกไฟล์วิดีโอไม่ได้ กรุณาตรวจพื้นที่จัดเก็บของโฮสต์');
    }
    return $reference;
}

function anemiaKnowledgeVideoClean(PDO $db,string $reference): void
{
    $path=anemiaKnowledgeVideoPath($reference);
    if (!$path) return;
    $query=$db->prepare('SELECT 1 FROM anemia_knowledge_media WHERE video_url=? LIMIT 1');
    $query->execute([$reference]);
    if (!$query->fetchColumn() && is_file($path)) @unlink($path);
}

function anemiaKnowledgeVideoStream(PDO $db,string $slot,string $edition): never
{
    $query=$db->prepare('SELECT video_url FROM anemia_knowledge_media WHERE slot=? AND edition=?');
    $query->execute([$slot,$edition]);
    $path=anemiaKnowledgeVideoPath((string)$query->fetchColumn());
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
