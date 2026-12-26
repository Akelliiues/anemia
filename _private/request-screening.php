<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

// Version 1 matches assessmentBands and the ten questions in assessment-questions.js.
// A missing version means no screening was attached. A null score means incomplete answers.
function requestScreeningSnapshot(array $data): ?array
{
    if (!isset($data['screening'])) return null;
    $screening = $data['screening'];
    if (!is_array($screening) || ($screening['version'] ?? null) !== 1 || !array_key_exists('score', $screening)) {
        throw new InvalidArgumentException('Invalid screening version or missing score');
    }
    $score = $screening['score'];
    if ($score !== null && (!is_int($score) || $score < 0 || $score > 31)) {
        throw new InvalidArgumentException('Invalid screening score');
    }
    return ['version'=>1, 'score'=>$score];
}

function requestScreeningRisk(int $score): array
{
    return match (true) {
        $score >= 14 => ['level'=>'high', 'label'=>'สูง'],
        $score >= 10 => ['level'=>'medium', 'label'=>'ปานกลาง'],
        default => ['level'=>'low', 'label'=>'ต่ำ'],
    };
}

function requestScreeningDetails(array $row): array
{
    if ((int)($row['screening_version'] ?? 0) !== 1) {
        return ['summary'=>'ไม่มีผลคัดกรองแนบกับคำขอนี้', 'criteria'=>''];
    }
    $score = $row['screening_score'] ?? null;
    $summary = 'ข้อมูลคัดกรองไม่ครบ · ยังสรุปคะแนนรวมและระดับความเสี่ยงไม่ได้';
    if ($score !== null) {
        $score = (int)$score;
        $risk = requestScreeningRisk($score)['label'];
        $summary = "ผลคัดกรองเบื้องต้น · คะแนนรวม $score คะแนน · ความเสี่ยง$risk";
    }
    return [
        'summary'=>$summary,
        'criteria'=>'เกณฑ์คะแนนฉบับทดลอง · ต่ำ 0–9 · ปานกลาง 10–13 · สูง 14 ขึ้นไป',
    ];
}
