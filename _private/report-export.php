<?php
declare(strict_types=1);

if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function anemiaReportDownload(string $format,string $filename,iterable $rows): never
{
    if ($format==='csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.$filename.'.csv"');
        $output=fopen('php://output','w');
        fwrite($output,"\xef\xbb\xbf");
        foreach ($rows as $row) fputcsv($output,$row,',','"','');
        exit;
    }
    $xml=static fn(string $value): string=>htmlspecialchars(
        preg_replace('/[^\x09\x0A\x0D\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',$value)??'',
        ENT_XML1|ENT_QUOTES,'UTF-8'
    );
    $sheet='<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
    foreach ($rows as $row) {
        $sheet.='<row>';
        foreach ($row as $value) {
            $sheet.=is_int($value)||is_float($value)
                ?'<c><v>'.$value.'</v></c>'
                :'<c t="inlineStr"><is><t xml:space="preserve">'.$xml((string)$value).'</t></is></c>';
        }
        $sheet.='</row>';
    }
    $files=[
        '[Content_Types].xml'=>'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
        '_rels/.rels'=>'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml'=>'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="รายงาน" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels'=>'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
        'xl/worksheets/sheet1.xml'=>$sheet.'</sheetData></worksheet>',
    ];
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$filename.'.xlsx"');
    // Write a ZIP container with stored entries so shared hosts do not need ext-zip.
    $directory='';
    $offset=0;
    foreach ($files as $path=>$contents) {
        $crc=crc32($contents);
        $size=strlen($contents);
        $pathLength=strlen($path);
        $header=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,33,$crc,$size,$size,$pathLength,0);
        $directory.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,33,$crc,$size,$size,$pathLength,0,0,0,0,0,$offset).$path;
        echo $header,$path,$contents;
        $offset+=strlen($header)+$pathLength+$size;
    }
    echo $directory,pack('VvvvvVVv',0x06054b50,0,0,count($files),count($files),strlen($directory),$offset,0);
    exit;
}
