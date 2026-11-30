<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

const ANEMIA_THAID_ISSUER='https://imauth.bora.dopa.go.th';

function anemiaThaidDecode(string $segment): string
{
    if (!preg_match('/^[A-Za-z0-9_-]+$/D',$segment)) throw new RuntimeException('Invalid ThaID token encoding');
    $value=base64_decode(strtr($segment,'-_','+/'),true);
    if ($value===false) throw new RuntimeException('Invalid ThaID token encoding');
    return $value;
}

function anemiaThaidSubject(string $jwt,array $keys,string $client,string $nonce): string
{
    $parts=explode('.',$jwt);
    if (count($parts)!==3 || strlen($jwt)>32768) throw new RuntimeException('Invalid ThaID token');
    [$encodedHeader,$encodedClaims,$encodedSignature]=$parts;
    $header=json_decode(anemiaThaidDecode($encodedHeader),true,16,JSON_THROW_ON_ERROR);
    if (($header['alg']??null)!=='ES256' || !is_string($header['kid']??null) || isset($header['crit'])) {
        throw new RuntimeException('Unsupported ThaID signing key');
    }
    $signature=anemiaThaidDecode($encodedSignature);
    if (strlen($signature)!==64) throw new RuntimeException('Invalid ThaID signature');
    $integer=static function(string $bytes): string {
        $bytes=ltrim($bytes,"\0");
        if ($bytes==='' || ord($bytes[0])>=128) $bytes="\0".$bytes;
        return "\x02".chr(strlen($bytes)).$bytes;
    };
    $der=$integer(substr($signature,0,32)).$integer(substr($signature,32));
    $der="\x30".chr(strlen($der)).$der;
    $verified=false;
    foreach ($keys as $key) {
        if (($key['kid']??null)!==$header['kid'] || ($key['kty']??null)!=='EC' || ($key['crv']??null)!=='P-256' ||
            ($key['alg']??'ES256')!=='ES256' || ($key['use']??'sig')!=='sig' ||
            !is_string($key['x']??null) || !is_string($key['y']??null)) continue;
        $x=anemiaThaidDecode($key['x']);
        $y=anemiaThaidDecode($key['y']);
        if (strlen($x)!==32 || strlen($y)!==32) continue;
        // SubjectPublicKeyInfo for an uncompressed P-256 point.
        $spki=hex2bin('3059301306072a8648ce3d020106082a8648ce3d03010703420004').$x.$y;
        $pem="-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki),64,"\n")."-----END PUBLIC KEY-----\n";
        $verified=openssl_verify($encodedHeader.'.'.$encodedClaims,$der,$pem,OPENSSL_ALGO_SHA256)===1;
        if ($verified) break;
    }
    if (!$verified) throw new RuntimeException('Invalid ThaID signature');
    $claims=json_decode(anemiaThaidDecode($encodedClaims),true,16,JSON_THROW_ON_ERROR);
    $aud=$claims['aud']??null;
    $audiences=is_string($aud)?[$aud]:(is_array($aud)?$aud:[]);
    $now=time();
    if (($claims['iss']??null)!==ANEMIA_THAID_ISSUER || !in_array($client,$audiences,true) ||
        ((count($audiences)>1 || isset($claims['azp'])) && ($claims['azp']??null)!==$client) ||
        !is_int($claims['exp']??null) || $claims['exp']<=$now ||
        !is_int($claims['iat']??null) || $claims['iat']>$now+60 || $claims['iat']<$now-660 ||
        (isset($claims['nbf']) && (!is_int($claims['nbf']) || $claims['nbf']>$now+60)) ||
        !is_string($claims['nonce']??null) || !hash_equals($nonce,$claims['nonce']) ||
        !is_string($claims['sub']??null) || $claims['sub']==='' || strlen($claims['sub'])>255) {
        throw new RuntimeException('Invalid ThaID identity claims');
    }
    return $claims['sub'];
}
