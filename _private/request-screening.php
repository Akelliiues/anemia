<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

// Version 1 matches assessmentBands and the ten questions in assessment-questions.js.
// A missing version means no screening was attached. A null score means incomplete answers.
function screeningRules(int $version): array
{
    if ($version===1) return ['medium'=>10,'high'=>14,'max'=>31];
    global $db;
    static $known=[];
    if (!isset($known[$version])) {
        $query=$db->prepare("SELECT definition FROM anemia_form_version WHERE version_key=? AND state IN ('live','archived')");
        $query->execute(["screening-$version"]);
        $definition=$query->fetchColumn();
        if (!$definition) throw new InvalidArgumentException('Invalid screening version');
        $known[$version]=json_decode($definition,true,32,JSON_THROW_ON_ERROR);
    }
    return $known[$version];
}

function requestScreeningSnapshot(array $data): ?array
{
    if (!isset($data['screening'])) return null;
    $screening = $data['screening'];
    if (!is_array($screening) || !is_int($screening['version']??null) || !array_key_exists('score', $screening)) {
        throw new InvalidArgumentException('Invalid screening version or missing score');
    }
    $rules=screeningRules($screening['version']);
    $score = $screening['score'];
    if ($score !== null && (!is_int($score) || $score < 0 || $score > $rules['max'])) {
        throw new InvalidArgumentException('Invalid screening score');
    }
    return ['version'=>$screening['version'], 'score'=>$score];
}

function requestScreeningRisk(int $score,int $version=1): array
{
    $rules=screeningRules($version);
    return match (true) {
        $score >= $rules['high'] => ['level'=>'high', 'label'=>'สูง'],
        $score >= $rules['medium'] => ['level'=>'medium', 'label'=>'ปานกลาง'],
        default => ['level'=>'low', 'label'=>'ต่ำ'],
    };
}

function requestScreeningDetails(array $row): array
{
    $version=(int)($row['screening_version']??0);
    if (!$version) {
        return ['summary'=>'ไม่มีผลคัดกรองแนบกับคำขอนี้', 'criteria'=>''];
    }
    $rules=screeningRules($version);
    $score = $row['screening_score'] ?? null;
    $summary = 'ข้อมูลคัดกรองไม่ครบ · ยังสรุปคะแนนรวมและระดับความเสี่ยงไม่ได้';
    if ($score !== null) {
        $score = (int)$score;
        $risk = requestScreeningRisk($score,$version)['label'];
        $summary = "ผลคัดกรองเบื้องต้น · คะแนนรวม $score คะแนน · ความเสี่ยง$risk";
    }
    return [
        'summary'=>$summary,
        'criteria'=>"เกณฑ์ V$version · ต่ำ 0–".($rules['medium']-1)." · ปานกลาง ".$rules['medium']."–".($rules['high']-1)." · สูง ".$rules['high']." ขึ้นไป",
    ];
}
