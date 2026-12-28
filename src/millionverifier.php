<?php
declare(strict_types=1);

function mf_full_verification_enabled(): bool {
    return trim((string)mf_config('MILLIONVERIFIER_API_KEY','')) !== '';
}

function mf_mv_request(string $url, array $options = []): array|string {
    $parts=parse_url($url);$host=strtolower((string)($parts['host']??''));
    if(($parts['scheme']??'')!=='https'||!in_array($host,['api.millionverifier.com','bulkapi.millionverifier.com'],true))throw new RuntimeException('Verification provider URL rejected.');
    $ch=curl_init($url);$base=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>65,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'MailForge/'.MF_VERSION];
    curl_setopt_array($ch,$options+$base);$raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
    if($raw===false||$code<200||$code>=300)throw new RuntimeException('Verification provider request failed'.($code?' (HTTP '.$code.')':'.').' '.mb_substr($error,0,160));
    if(strlen((string)$raw)>25*1024*1024)throw new RuntimeException('Verification provider response exceeded the safety limit.');
    $json=json_decode((string)$raw,true);return is_array($json)?$json:(string)$raw;
}

function mf_mv_single(string $email): array {
    if(!mf_full_verification_enabled())throw new RuntimeException('Full verification is temporarily unavailable.');
    $query=http_build_query(['api'=>(string)mf_config('MILLIONVERIFIER_API_KEY'),'email'=>$email,'timeout'=>10]);
    $data=mf_mv_request('https://api.millionverifier.com/api/v3/?'.$query);
    if(!is_array($data)||!array_key_exists('result',$data))throw new RuntimeException('Verification provider returned an unreadable result.');
    if(!empty($data['error']))throw new RuntimeException('Verification provider error: '.mb_substr((string)$data['error'],0,160));
    return $data;
}

function mf_mv_credits(): ?int {
    if(!mf_full_verification_enabled())return null;
    try{$data=mf_mv_request('https://api.millionverifier.com/api/v3/credits?'.http_build_query(['api'=>(string)mf_config('MILLIONVERIFIER_API_KEY')]));if(!is_array($data))return null;foreach(['credits','credit','balance']as$key)if(isset($data[$key])&&is_numeric($data[$key]))return(int)$data[$key];}catch(Throwable $e){error_log('[MailForge Provider] credit check: '.$e->getMessage());}return null;
}

function mf_mv_merge(array $local,array $provider): array {
    $result=strtolower(trim((string)($provider['result']??'unknown')));$sub=strtolower(trim((string)($provider['subresult']??'')));
    $local['details']['verification_tier']='full';$local['details']['mailbox_status']=$result;$local['details']['mailbox_subresult']=$sub?:'none';
    $local['details']['catch_all']=$result==='catch_all';$local['details']['provider_role']=filter_var($provider['role']??false,FILTER_VALIDATE_BOOLEAN);$local['details']['provider_free']=filter_var($provider['free']??false,FILTER_VALIDATE_BOOLEAN);
    $local['details']['provider_result_code']=isset($provider['resultcode'])?(int)$provider['resultcode']:null;
    $local['details']['provider_quality']=trim((string)($provider['quality']??''));
    if(!empty($provider['didyoumean']))$local['details']['provider_suggestion']=(string)$provider['didyoumean'];
    if($local['details']['provider_role']&&!in_array('role_address',$local['reasons'],true))$local['reasons'][]='role_address';
    $reason=['ok'=>'mailbox_accepted','catch_all'=>'catch_all_domain','invalid'=>'mailbox_rejected','unknown'=>'mailbox_inconclusive','disposable'=>'provider_disposable'][$result]??'mailbox_inconclusive';
    if(!in_array($reason,$local['reasons'],true))$local['reasons'][]=$reason;
    if($result==='invalid')$local['status']='invalid';elseif(in_array($result,['catch_all','disposable'],true)&&$local['status']!=='invalid')$local['status']='risky';elseif(!in_array($result,['ok','invalid','catch_all','disposable'],true)&&$local['status']==='clean')$local['status']='unknown';
    return $local;
}

function mf_mv_record_usage(int$userId,string$email,array$provider,?int$jobId=null,?int$resultId=null,?int$itemId=null): void {
    mf_db()->prepare('INSERT INTO provider_usage(user_id,job_id,result_id,job_item_id,email_hash,provider_result,provider_subresult,provider_credits,execution_ms) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$userId,$jobId,$resultId,$itemId,hash('sha256',mb_strtolower($email).(string)mf_config('APP_KEY')),(string)($provider['result']??''),(string)($provider['subresult']??''),isset($provider['credits'])?(int)$provider['credits']:null,isset($provider['executiontime'])?(int)round((float)$provider['executiontime']*1000):null]);
}

function mf_mv_bulk_upload(array$job,array$items): string {
    $path=tempnam(sys_get_temp_dir(),'mf-mv-');if($path===false)throw new RuntimeException('Could not prepare provider batch.');
    try{$out=fopen($path,'wb');fputcsv($out,['email']);foreach($items as$item)fputcsv($out,[$item['original_email']]);fclose($out);$post=['key'=>(string)mf_config('MILLIONVERIFIER_API_KEY'),'remove_duplicates'=>'1','file_contents'=>new CURLFile($path,'text/csv','mailforge-job-'.$job['id'].'.csv')];$data=mf_mv_request('https://bulkapi.millionverifier.com/bulkapi/v2/upload',[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$post]);if(!is_array($data))throw new RuntimeException('Provider upload returned an unreadable response.');$id=(string)($data['file_id']??$data['fileid']??$data['id']??'');if($id===''&&isset($data['data'])&&is_array($data['data']))$id=(string)($data['data']['file_id']??$data['data']['id']??'');if($id==='')throw new RuntimeException('Provider upload did not return a file id.');return$id;}finally{if(is_file($path))unlink($path);}
}

function mf_mv_bulk_info(string$fileId): array {
    $data=mf_mv_request('https://bulkapi.millionverifier.com/bulkapi/v2/fileinfo?'.http_build_query(['key'=>(string)mf_config('MILLIONVERIFIER_API_KEY'),'file_id'=>$fileId]));if(!is_array($data))throw new RuntimeException('Provider status response was unreadable.');return$data;
}

function mf_mv_bulk_download(string$fileId): string {
    $raw=mf_mv_request('https://bulkapi.millionverifier.com/bulkapi/v2/download?'.http_build_query(['key'=>(string)mf_config('MILLIONVERIFIER_API_KEY'),'file_id'=>$fileId,'filter'=>'all']));if(!is_string($raw))throw new RuntimeException('Provider report response was unreadable.');return$raw;
}

function mf_mv_bulk_rows(string$csv): array {
    $stream=fopen('php://temp','w+b');fwrite($stream,$csv);rewind($stream);$header=fgetcsv($stream);if(!$header){fclose($stream);throw new RuntimeException('Provider report was empty.');}$keys=array_map(fn($v)=>strtolower(preg_replace('/[^a-z0-9]+/','_',trim((string)$v))??''),$header);$rows=[];while(($values=fgetcsv($stream))!==false){$row=[];foreach($keys as$i=>$key)$row[$key]=$values[$i]??'';$email=mb_strtolower(trim((string)($row['email']??$row['email_address']??$row['address']??'')));if($email==='')continue;$rows[$email]=['result'=>$row['result']??$row['status']??'unknown','resultcode'=>$row['resultcode']??$row['result_code']??null,'subresult'=>$row['subresult']??$row['sub_result']??'','free'=>$row['free']??false,'role'=>$row['role']??false,'didyoumean'=>$row['didyoumean']??$row['did_you_mean']??''];}fclose($stream);return$rows;
}
