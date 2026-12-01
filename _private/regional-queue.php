<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function anemiaRegionalQueue(PDO $db,int $region,string $province,string $kind,string $state,int $page,bool $hasLine,bool $failedOnly=false): array
{
    if ($region<1 || $region>13 || !preg_match('/^[0-9]{2}$/D',$province) || ($failedOnly && !$hasLine)) return [];
    $params=[$region,$province];
    $where=['p.region=?','p.code=?'];
    if ($failedOnly) $where[]="d.status='failed'";
    if ($kind!=='') {
        $where[]='q.request_kind=?';
        $params[]=$kind;
    }
    if ($state!=='') {
        $where[]='q.state=?';
        $params[]=$state;
    }
    $lineSelect=$hasLine?'d.status':'NULL';
    $lineJoin=$hasLine?'LEFT JOIN anemia_line_delivery d ON d.receipt=q.receipt':'';
    $offset=(max(1,min(1000,$page))-1)*25;
    $query=$db->prepare("SELECT q.receipt,q.submitted_at,q.request_kind,q.state,q.facility,f.code,
            h.name AS hospital,h.code AS hospital_code,$lineSelect AS line_status
        FROM anemia_contact_queue q
        JOIN anemia_network_facility f ON f.facility_key=q.facility_key
        JOIN anemia_province p ON p.code=LEFT(f.district,2)
        LEFT JOIN anemia_network_facility h ON h.code=CASE WHEN f.kind='hospital' THEN f.code
            ELSE ".anemiaEffectiveHub('f')." END AND h.kind='hospital'
        $lineJoin
        WHERE ".implode(' AND ',$where)."
        ORDER BY q.submitted_at DESC,q.receipt DESC LIMIT 26 OFFSET $offset");
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function anemiaRegionalQueueSummary(PDO $db,int $region,bool $hasLine): array
{
    if ($region<1 || $region>13) return [];
    $failed=$hasLine?"SUM(d.status='failed')":'0';
    $lineJoin=$hasLine?'LEFT JOIN anemia_line_delivery d ON d.receipt=q.receipt':'';
    $statement=$db->prepare("SELECT p.code, COUNT(*) AS pending, COALESCE($failed,0) AS line_failed
        FROM anemia_contact_queue q
        JOIN anemia_network_facility f ON f.facility_key=q.facility_key
        JOIN anemia_province p ON p.code=LEFT(f.district,2)
        $lineJoin
        WHERE p.region=? AND q.state='pending' GROUP BY p.code");
    $statement->execute([$region]);
    return array_column($statement->fetchAll(PDO::FETCH_ASSOC),null,'code');
}
