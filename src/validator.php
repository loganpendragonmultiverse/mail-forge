<?php
declare(strict_types=1);

function mf_validate_email(string $input, ?int $userId = null): array {
    $original=trim($input);$normalized=strtolower($original);$reasons=[];
    $details=['deep_verification'=>'not_enabled','mailbox_status'=>'not_tested','plus_alias'=>false,'provider_type'=>'unknown','spf_status'=>'not_found','dmarc_status'=>'not_found'];
    [$local, $ascii, $error, $domainLower] = mf_email_parts($original);
    if ($error !== null) return mf_invalid_result($original, $local === null ? $normalized : $local.'@'.$ascii, $details, $error);
    $normalized = $local.'@'.$ascii;
    if($ascii!==$domainLower){$details['international_domain']=true;$details['unicode_domain']=$domainLower;$details['ascii_domain']=$ascii;}else{$details['international_domain']=false;}
    $plusAt=strpos($local,'+');$baseLocal=$plusAt===false?$local:substr($local,0,$plusAt);if($plusAt!==false){$details['plus_alias']=true;$details['base_address']=$baseLocal.'@'.$ascii;$reasons[]='plus_address';}
    if(ctype_digit(str_replace(['.','_','-'],'',$baseLocal))&&preg_match('/\d/',$baseLocal))$reasons[]='numeric_local_part';
    if(in_array($baseLocal,mf_role_names(),true))$reasons[]='role_address';
    if(isset(mf_disposable_domains()[$ascii]))$reasons[]='disposable_domain';
    $details['provider_type']=mf_provider_type($ascii);
    $typos=mf_typo_domains();if(isset($typos[$ascii])){$reasons[]='possible_domain_typo';$details['suggested_domain']=$typos[$ascii];}
    $cache=mf_domain_cache($ascii);if(!$cache){$cache=mf_resolve_domain($ascii);mf_store_domain_cache($ascii,$cache);}
    $details=array_merge($details,$cache['details']);$reasons=array_values(array_unique(array_merge($reasons,$cache['reasons'])));
    if(in_array('domain_not_found',$reasons,true)||in_array('null_mx',$reasons,true)||in_array('no_mail_service',$reasons,true))$status='invalid';
    elseif(in_array('dns_temporary_failure',$reasons,true))$status='unknown';
    elseif(array_intersect($reasons,['role_address','disposable_domain','possible_domain_typo','numeric_local_part']))$status='risky';
    else{$status='clean';$reasons[]='syntax_and_mail_domain_passed';}
    return ['original'=>$original,'normalized'=>$normalized,'status'=>$status,'reasons'=>array_values(array_unique($reasons)),'details'=>$details,'checked_at'=>gmdate('c')];
}

function mf_email_parts(string $input): array {
    $original = trim($input);
    if ($original === '' || strlen($original) > 320 || substr_count($original, '@') !== 1) {
        return [null, null, 'invalid_syntax', null];
    }
    [$originalLocal, $originalDomain] = explode('@', $original, 2);
    $domain = mb_strtolower(trim($originalDomain));
    $ascii = function_exists('idn_to_ascii') ? idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) : $domain;
    if (!$ascii || $originalLocal === '' || strlen($originalLocal) > 64) {
        return [null, null, 'invalid_domain_name', $domain];
    }
    $ascii = strtolower(rtrim($ascii, '.'));
    $local = strtolower($originalLocal);
    $error = filter_var($local.'@'.$ascii, FILTER_VALIDATE_EMAIL) ? null : 'invalid_syntax';
    return [$local, $ascii, $error, $domain];
}

function mf_invalid_result(string $original,string $normalized,array $details,string $reason): array {return ['original'=>$original,'normalized'=>$normalized,'status'=>'invalid','reasons'=>[$reason],'details'=>$details,'checked_at'=>gmdate('c')];}

function mf_resolve_domain(string $domain): array {
    $details=['domain'=>$domain,'mx_hosts'=>[],'spf_status'=>'not_found','dmarc_status'=>'not_found'];$reasons=[];$mx=@dns_get_record($domain,DNS_MX);
    if($mx===false)return ['reasons'=>['dns_temporary_failure'],'details'=>$details];
    if($mx){usort($mx,fn($a,$b)=>($a['pri']??0)<=>($b['pri']??0));foreach($mx as$r){$target=rtrim((string)($r['target']??''),'.');if($target==='')$reasons[]='null_mx';else$details['mx_hosts'][]=['host'=>$target,'priority'=>(int)($r['pri']??0)];}if($details['mx_hosts'])$reasons[]='mx_present';}
    else{$a=@dns_get_record($domain,DNS_A|DNS_AAAA);if($a===false)return ['reasons'=>['dns_temporary_failure'],'details'=>$details];if(!$a)$reasons[]='domain_not_found';else$reasons[]='no_mail_service';}
    $txt=@dns_get_record($domain,DNS_TXT);if(is_array($txt)){foreach($txt as$r){$value=(string)($r['txt']??implode('',$r['entries']??[]));if(str_starts_with(strtolower($value),'v=spf1')){$details['spf_status']='published';$details['spf_record']=$value;$reasons[]='spf_published';break;}}}
    $dmarc=@dns_get_record('_dmarc.'.$domain,DNS_TXT);if(is_array($dmarc)){foreach($dmarc as$r){$value=(string)($r['txt']??implode('',$r['entries']??[]));if(str_starts_with(strtolower($value),'v=dmarc1')){$details['dmarc_status']='published';$details['dmarc_record']=$value;$reasons[]='dmarc_published';break;}}}
    return ['reasons'=>array_values(array_unique($reasons)),'details'=>$details];
}

function mf_domain_cache(string $domain): ?array {try{$s=mf_db()->prepare('SELECT result_json FROM domain_cache WHERE domain=? AND expires_at>UTC_TIMESTAMP()');$s->execute([$domain]);$r=$s->fetch();return$r?json_decode($r['result_json'],true):null;}catch(Throwable){return null;}}
function mf_store_domain_cache(string $domain,array $result): void {try{mf_db()->prepare('INSERT INTO domain_cache(domain,result_json,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 24 HOUR)) ON DUPLICATE KEY UPDATE result_json=VALUES(result_json),expires_at=VALUES(expires_at),updated_at=UTC_TIMESTAMP()')->execute([$domain,json_encode($result)]);}catch(Throwable){}}
function mf_provider_type(string $domain): string {$consumer=['gmail.com','googlemail.com','yahoo.com','ymail.com','outlook.com','hotmail.com','live.com','msn.com','icloud.com','me.com','mac.com','aol.com','proton.me','protonmail.com','gmx.com','gmx.net','mail.com','zoho.com','fastmail.com'];if(in_array($domain,$consumer,true))return'consumer_mail';if(preg_match('/\.(edu|ac\.[a-z]{2})$/',$domain))return'education';if(preg_match('/\.(gov|mil|gov\.[a-z]{2})$/',$domain))return'government';return'custom_domain';}
function mf_role_names(): array {return['abuse','admin','accounts','billing','careers','compliance','contact','customerservice','hello','help','hostmaster','hr','info','jobs','legal','marketing','media','no-reply','noreply','office','orders','postmaster','press','privacy','recruiting','sales','security','support','team','webmaster'];}
function mf_typo_domains(): array {return['gamil.com'=>'gmail.com','gmial.com'=>'gmail.com','gmai.com'=>'gmail.com','gmail.co'=>'gmail.com','gmail.con'=>'gmail.com','gmail.cm'=>'gmail.com','gnail.com'=>'gmail.com','yaho.com'=>'yahoo.com','yahooo.com'=>'yahoo.com','yahoo.co'=>'yahoo.com','yahho.com'=>'yahoo.com','hotmal.com'=>'hotmail.com','hotmial.com'=>'hotmail.com','hotmai.com'=>'hotmail.com','outlok.com'=>'outlook.com','outllok.com'=>'outlook.com','outlook.co'=>'outlook.com','iclod.com'=>'icloud.com','icoud.com'=>'icloud.com','protonmai.com'=>'protonmail.com'];}
function mf_disposable_domains(): array {static$set;if($set)return$set;$domains=['10minutemail.com','10minutemail.net','20minutemail.com','33mail.com','discard.email','discardmail.com','dispostable.com','emailondeck.com','fakeinbox.com','getairmail.com','getnada.com','guerrillamail.com','guerrillamail.net','guerrillamail.org','inboxkitten.com','maildrop.cc','mailinator.com','mailnesia.com','mintemail.com','mohmal.com','mytemp.email','sharklasers.com','spamgourmet.com','temp-mail.org','tempail.com','tempmail.com','tempmail.net','throwawaymail.com','trashmail.com','trashmail.net','yopmail.com','yopmail.fr','yopmail.net'];$set=array_fill_keys($domains,true);return$set;}
