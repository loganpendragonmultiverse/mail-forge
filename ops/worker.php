<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/validator.php';
require __DIR__.'/../src/millionverifier.php';

function mf_provider_status(array$data): string {foreach(['status','file_status','state']as$key)if(isset($data[$key])&&is_scalar($data[$key]))return strtolower((string)$data[$key]);foreach($data as$value)if(is_array($value)){$found=mf_provider_status($value);if($found!=='')return$found;}return'';}
function mf_finish_job(PDO$db,array$job): void {$s=$db->prepare("SELECT COUNT(*) total,SUM(status='clean') clean_rows,SUM(status='risky') risky_rows,SUM(status='invalid') invalid_rows,SUM(status IN ('unknown','failed')) unknown_rows,SUM(status NOT IN ('queued','processing')) processed FROM job_items WHERE job_id=?");$s->execute([$job['id']]);$c=$s->fetch();$done=(int)$c['processed']===(int)$c['total'];$summary=$done?json_encode(mf_job_summary((int)$job['id'])):null;$db->prepare('UPDATE jobs SET processed_rows=?,clean_rows=?,risky_rows=?,invalid_rows=?,unknown_rows=?,status=?,summary_json=COALESCE(?,summary_json),completed_at=IF(?,UTC_TIMESTAMP(),NULL) WHERE id=?')->execute([(int)$c['processed'],(int)$c['clean_rows'],(int)$c['risky_rows'],(int)$c['invalid_rows'],(int)$c['unknown_rows'],$done?'complete':'processing',$summary,$done?1:0,$job['id']]);if($done){$s=$db->prepare('SELECT * FROM jobs WHERE id=?');$s->execute([$job['id']]);$complete=$s->fetch();if($complete)mf_queue_job_notifications($complete);}}

$db=mf_db();
$job=$db->query("SELECT * FROM jobs WHERE status IN ('queued','processing') ORDER BY created_at LIMIT 1")->fetch();
if($job){
    $db->prepare('UPDATE jobs SET status="processing" WHERE id=?')->execute([$job['id']]);
    if(($job['verification_tier']??'hygiene')==='full'){
        try{
            if(empty($job['provider_file_id'])){$s=$db->prepare('SELECT id,original_email FROM job_items WHERE job_id=? ORDER BY id');$s->execute([$job['id']]);$items=$s->fetchAll();$fileId=mf_mv_bulk_upload($job,$items);$db->prepare('UPDATE jobs SET provider_file_id=?,provider_status="in_progress",provider_checked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$fileId,$job['id']]);}
            else{$info=mf_mv_bulk_info((string)$job['provider_file_id']);$status=mf_provider_status($info);$db->prepare('UPDATE jobs SET provider_status=?,provider_checked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$status?:'in_progress',$job['id']]);if(in_array($status,['finished','complete','completed'],true)){$rows=mf_mv_bulk_rows(mf_mv_bulk_download((string)$job['provider_file_id']));$s=$db->prepare('SELECT * FROM job_items WHERE job_id=? AND status IN ("queued","processing") ORDER BY id');$s->execute([$job['id']]);foreach($s->fetchAll()as$item){$local=mf_validate_email((string)$item['original_email'],(int)$job['user_id']);$provider=$rows[mb_strtolower((string)$item['original_email'])]??['result'=>'unknown','subresult'=>'provider_report_missing'];$r=mf_mv_merge($local,$provider);$db->prepare('UPDATE job_items SET normalized_email=?,status=?,reason_codes=?,details=?,checked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$r['normalized'],$r['status'],json_encode($r['reasons']),json_encode($r['details']),$item['id']]);mf_mv_record_usage((int)$job['user_id'],$r['normalized']?:$item['original_email'],$provider,(int)$job['id'],null,(int)$item['id']);}mf_finish_job($db,$job);}elseif(in_array($status,['canceled','cancelled','failed'],true))throw new RuntimeException('Provider ended the batch with status '.$status.'.');}
        }catch(Throwable$e){error_log('[MailForge Full Worker] '.$e->getMessage());$db->prepare('UPDATE jobs SET error_message=?,provider_checked_at=UTC_TIMESTAMP() WHERE id=?')->execute([mb_substr($e->getMessage(),0,500),$job['id']]);}
    }else{
        $s=$db->prepare('SELECT * FROM job_items WHERE job_id=? AND status="queued" ORDER BY id LIMIT 250');$s->execute([$job['id']]);$items=$s->fetchAll();
        foreach($items as$item){try{$db->prepare('UPDATE job_items SET status="processing" WHERE id=? AND status="queued"')->execute([$item['id']]);$r=mf_validate_email($item['original_email'],(int)$job['user_id']);$r['details']['verification_tier']='hygiene';$db->prepare('UPDATE job_items SET normalized_email=?,status=?,reason_codes=?,details=?,checked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$r['normalized'],$r['status'],json_encode($r['reasons']),json_encode($r['details']),$item['id']]);}catch(Throwable$e){error_log('[MailForge Worker] '.$e->getMessage());$db->prepare('UPDATE job_items SET status="failed",reason_codes=? WHERE id=?')->execute([json_encode(['worker_error']),$item['id']]);}}
        mf_finish_job($db,$job);
    }
}
$delivery=$db->query("SELECT * FROM webhook_deliveries WHERE status='queued' AND attempts<3 AND next_attempt_at<=UTC_TIMESTAMP() ORDER BY created_at LIMIT 1")->fetch();if($delivery)mf_deliver_webhook($delivery);
