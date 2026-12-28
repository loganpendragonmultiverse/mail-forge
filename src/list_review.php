<?php
declare(strict_types=1);

// Both passes parse the submitted input. Only a short-lived receipt is kept in the session.
function mf_list_plan(array $user): array {
    $tier=(string)($_POST['verification_tier']??'');
    if(!in_array($tier,['hygiene','full'],true))throw new InvalidArgumentException('Choose Simple or Advanced.');
    $balance=(int)$user[$tier==='full'?'verification_credits':'credits'];
    $paste=trim((string)($_POST['pasted_emails']??''));
    $mapped=(string)($_POST['email_column']??'auto');
    $labels=[];$selected=0;$counts=[];$display=[];$sourceRows=0;$ignored=0;$scanned=0;$blank=0;
    $add=static function(string $text) use (&$counts,&$display,&$sourceRows,&$ignored,&$scanned,&$blank) {
        ++$scanned;
        $text=trim($text);
        if($text===''){++$blank;return;}
        if(!str_contains($text,'@')){++$ignored;return;}
        if(!mb_check_encoding($text,'UTF-8')||mb_strlen($text)>320)throw new InvalidArgumentException('Check the address column for unusually long entries or non-UTF-8 text. Save a UTF-8 copy and try again.');
        $key=mb_strtolower($text);++$sourceRows;
        $counts[$key]=($counts[$key]??0)+1;$display[$key]??=$text;
        if(count($counts)>50000)throw new InvalidArgumentException('Split the list into jobs of at most 50,000 unique addresses.');
    };
    if($paste!==''){
        if(strlen($paste)>5*1024*1024)throw new InvalidArgumentException('Pasted lists are limited to 5 MB. Choose a file instead.');
        $kind='paste';$name='Pasted list · '.gmdate('Y-m-d H:i').' UTC';
        $digest=hash('sha256',$paste);
        foreach(preg_split('/[\s,;]+/u',$paste,-1,PREG_SPLIT_NO_EMPTY)?:[] as $cell)$add(trim($cell," \t\n\r\0\x0B<>\"'"));
    } else {
        $file=$_FILES['list']??[];
        if(($file['error']??-1)!==UPLOAD_ERR_OK)throw new InvalidArgumentException('Choose a readable, nonempty CSV, TXT or XLSX file up to 10 MB.');
        if((int)$file['size']>10*1024*1024)throw new InvalidArgumentException('The upload limit is 10 MB.');
        $path=$file['tmp_name'];$name=$file['name'];$kind=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        if(!in_array($kind,['csv','txt','xlsx'],true))throw new InvalidArgumentException('Choose CSV, TXT or XLSX.');
        $digest=hash_file('sha256',$path);
        if($kind==='xlsx'){
            $cells=mf_xlsx_cells($path,true);
            foreach($cells as [$col,$value]){
                if(!isset($labels[$col]))$labels[$col]='Column '.$col.(preg_match('/^[A-Za-z0-9 _.-]{1,42}$/D',$value)?' · '.$value:'');
            }
            $selected=$mapped==='auto'?'all':$mapped;
            if($selected!=='all'&&!isset($labels[$selected]))throw new InvalidArgumentException('Choose a column from this workbook.');
            $labels=['all'=>'All populated columns']+$labels;
            foreach($cells as [$col,$value])if($selected==='all'||$selected===$col)$add($value);
        } else {
            $fh=fopen($path,'rb');if(!$fh)throw new InvalidArgumentException('Unable to open the selected file.');
            try{
                if($kind==='txt'){
                    while(($line=fgets($fh))!==false)$add(preg_replace('/^\xEF\xBB\xBF/','',$line));
                } else {
                    $first=fgetcsv($fh,0,',','"','\\');
                    if(!$first)throw new InvalidArgumentException('The CSV is empty. Choose a file with an address column.');
                    $first[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$first[0]);
                    if(count($first)>16384)throw new InvalidArgumentException('Export only the columns you need.');
                    foreach($first as $n=>$v){
                        $v=trim((string)$v);
                        $labels[$n]='Column '.($n+1).(preg_match('/^[A-Za-z0-9 _.-]{1,42}$/D',$v)?' · '.$v:'');
                        if($mapped==='auto'&&preg_match('/^e[-_ ]?mail(?:[ _-]?address)?$/iD',$v)){$selected=$n;$mapped=(string)$n;}
                    }
                    if($mapped!=='auto')$selected=ctype_digit($mapped)?(int)$mapped:-1;
                    if(!isset($labels[$selected]))throw new InvalidArgumentException('Choose a column in the current file.');
                    $add((string)($first[$selected]??''));
                    while(($row=fgetcsv($fh,0,',','"','\\'))!==false)$add((string)($row[$selected]??''));
                }
            }finally{fclose($fh);}
        }
    }
    $unique=count($counts);$duplicates=$sourceRows-$unique;
    $fingerprint=hash('sha256',serialize([(int)$user['id'],$kind,$tier,$selected,$digest,$balance,$unique,$sourceRows]));
    return compact('counts','display','sourceRows','name','unique','duplicates','tier','labels','selected','balance','kind','fingerprint','scanned','ignored','blank');
}

function mf_list_receipt(array $plan,string $token,bool $preview):array {
    $now=time();
    $receipts=&$_SESSION['mf_list_previews'];$receipts??=[];
    foreach($receipts as $k=>$v)if($v['until']<$now)unset($receipts[$k]);
    if(!preg_match('/^[a-f0-9]{32,64}$/D',$token))throw new InvalidArgumentException('Refresh Check emails to start a new preview.');
    $booked=$_SESSION['job_request_tokens'][$token]??0;
    if($booked && $booked>$now-3600)throw new InvalidArgumentException('This request was already submitted. Check your dashboard before retrying.');
    if($preview){
        unset($receipts[$token]);
        while(count($receipts)>=12)array_shift($receipts);
        if($plan['unique']>0&&$plan['unique']<=$plan['balance'])$receipts[$token]=['until'=>$now+900,'fingerprint'=>$plan['fingerprint']];
        return array_intersect_key($plan,array_flip(['unique','duplicates','sourceRows','labels','selected','tier','balance','kind','scanned','ignored','blank']));
    }
    $saved=$receipts[$token]??null;unset($receipts[$token]);
    if(!$saved||!hash_equals($saved['fingerprint'],$plan['fingerprint']))throw new InvalidArgumentException('Your preview expired or the list, column, balance or check type changed. Review the cost again. No new credits were used.');
    return [];
}
