<?php
declare(strict_types=1);

/** The account is the workspace boundary for imports, suppression rules and downloads. */
function mf_exclusions(int $userId): array {
    $q=mf_db()->prepare('SELECT address, reason, source, changed_at FROM list_suppressions WHERE user_id=? ORDER BY changed_at DESC');
    $q->execute([$userId]);
    $rules=[];
    foreach ($q as $row) $rules[$row['address']]=$row;
    return $rules;
}

function mf_import_plan(array $user): array {
    $plan=mf_list_plan($user);
    $rules=mf_exclusions((int)$user['id']);
    $prior=mf_db()->prepare('SELECT id FROM jobs WHERE user_id=? AND expires_at>UTC_TIMESTAMP() ORDER BY id DESC LIMIT 1');
    $prior->execute([$user['id']]);
    $baseline=(int)$prior->fetchColumn();
    $previous=[];
    if ($baseline) {
        $q=mf_db()->prepare('SELECT original_email, duplicate_count FROM job_items WHERE job_id=?');
        $q->execute([$baseline]);
        foreach ($q as $row) $previous[mb_strtolower($row['original_email'])]=(int)$row['duplicate_count'];
    }
    $changes=['previousJob'=>$baseline,'added'=>0,'removed'=>count(array_diff_key($previous,$plan['counts'])),
        'changed'=>0,'unchanged'=>0,'suppressed'=>0,'newlyExcluded'=>0,'excludedRows'=>0,'reasons'=>[]];
    foreach ($plan['counts'] as $key=>$n) {
        if (isset($rules[$key])) {
            ++$changes['suppressed'];
            if (isset($previous[$key])) ++$changes['newlyExcluded'];
            $changes['excludedRows']+=$n;
            $reason=$rules[$key]['reason'];
            $changes['reasons'][$reason]=($changes['reasons'][$reason]??0)+1;
            unset($plan['counts'][$key],$plan['display'][$key]);
        } elseif (!isset($previous[$key])) ++$changes['added'];
        elseif ($previous[$key]!==$n) ++$changes['changed'];
        else ++$changes['unchanged'];
    }
    $plan['changes']=$changes;
    $plan['unique']=count($plan['counts']);
    $plan['sourceRows']-=$changes['excludedRows'];
    $plan['duplicates']=$plan['sourceRows']-$plan['unique'];
    $plan['fingerprint']=hash('sha256',serialize([$plan['fingerprint'],$baseline,$plan['counts']]));
    return $plan;
}

function mf_manage_exclusions(array $user): never {
    $id=(int)$user['id'];
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        mf_verify_csrf();
        $address=mb_strtolower(trim((string)($_POST['address']??'')));
        $reason=trim((string)($_POST['reason']??''));
        $source=trim((string)($_POST['source']??''));
        $restore=isset($_POST['restore']);
        if (!str_contains($address,'@') || mb_strlen($address)>320 || preg_match('/[\s\x00-\x1F]/u',$address)
            || (!$restore && ($source==='' || mb_strlen($source)>80 || $reason==='' || mb_strlen($reason)>160))
            || ($restore && ($_POST['reviewed']??'')!=='yes')) {
            mf_flash('error','Check the address and source or confirm restoration.');
            mf_redirect('/suppression/');
        }
        $db=mf_db();
        $db->beginTransaction();
        try {
            $db->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$id]);
            if ($restore) {
                $db->prepare('DELETE FROM list_suppressions WHERE user_id=? AND address=? AND revision=?')
                    ->execute([$id,$address,(string)($_POST['restore']??'')]);
            } else {
                $db->prepare('INSERT INTO list_suppressions(user_id,address,reason,source,revision) VALUES(?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE reason=VALUES(reason),source=VALUES(source),revision=VALUES(revision),changed_at=UTC_TIMESTAMP()')
                    ->execute([$id,$address,$reason,$source,bin2hex(random_bytes(16))]);
            }
            $db->commit();
        } catch (Throwable $e) { $db->rollBack(); throw $e; }
        mf_redirect('/suppression/');
    }
    $q=mf_db()->prepare('SELECT * FROM list_suppressions WHERE user_id=? ORDER BY changed_at DESC');
    $q->execute([$id]);
    ob_start(); ?>
    <section class="page-head"><p class="kicker">YOUR ACCOUNT</p><h1>Suppressed addresses</h1>
    <p>Skip these addresses in future bulk checks and CSV downloads, including earlier jobs. Matching ignores case. Single checks are separate.</p>
    <form method="post"><input type="hidden" name="_csrf" value="<?=mf_e(mf_csrf())?>">
    <label>Address <input required name="address" maxlength="320"></label>
    <label>Reason <input required name="reason" maxlength="160" placeholder="Unsubscribed"></label>
    <label>Source <input required name="source" maxlength="80" placeholder="Support ticket"></label>
    <button class="button">Suppress address</button></form>
    <p><a href="/validate/">Review a list</a></p>
    <?php foreach ($q as $row): ?>
    <details><summary><?=mf_e($row['address'])?> · <?=mf_e($row['reason'])?></summary>
    <p><?=mf_e($row['source'])?> · <?=mf_e($row['changed_at'])?> UTC</p>
    <form method="post"><input type="hidden" name="_csrf" value="<?=mf_e(mf_csrf())?>">
    <input type="hidden" name="address" value="<?=mf_e($row['address'])?>">
    <label><input type="checkbox" name="reviewed" value="yes" required> I reviewed the source and confirmed permission to restore this address.</label>
    <button type="submit" name="restore" value="<?=mf_e($row['revision'])?>">Restore address</button></form></details>
    <?php endforeach; ?></section><?php
    mf_render('Suppressed addresses',ob_get_clean());exit;
}

function mf_export_decision(array $row, array $rules, string $filter): string {
    foreach (['original_email','normalized_email'] as $k) {
        $key=mb_strtolower(trim((string)($row[$k]??'')));
        if (isset($rules[$key])) return 'Suppressed';
    }
    return ($filter==='all'||$filter===$row['status'])?'Included':'Outside filter';
}

function mf_export_review(array $user,int $id): never {
    header('Cache-Control: no-store');
    $filter=(string)($_GET['filter']??'all');
    $choices=['all','clean','risky','invalid','unknown'];
    if (!in_array($filter,$choices,true)) { http_response_code(400); exit; }
    $q=mf_db()->prepare('SELECT id FROM jobs WHERE user_id=? AND id=?');
    $q->execute([$user['id'],$id]);
    if (!$q->fetchColumn()) { http_response_code(404);exit; }
    $rules=mf_exclusions((int)$user['id']);
    $q=mf_db()->prepare('SELECT original_email,normalized_email,status,duplicate_count FROM job_items WHERE job_id=? ORDER BY id');
    $q->execute([$id]);
    $counts=['Included'=>0,'Suppressed'=>0,'Outside filter'=>0];
    $offset=max(0,(int)($_GET['start']??0));$index=0;$rows=[];
    foreach ($q as $row) {
        $decision=mf_export_decision($row,$rules,$filter);
        ++$counts[$decision];
        if ($index++>=$offset && count($rows)<100) $rows[]=[$row,$decision];
    }
    if (isset($_GET['receipt'])) {
        header('Content-Disposition: attachment; filename="job-'.$id.'-review.json"');
        mf_json(['job'=>$id,'filter'=>$filter,'reviewedUtc'=>gmdate('c'),'counts'=>$counts]);
    }
    ob_start(); ?>
    <section class="page-head"><h1>Review job #<?=$id?></h1>
    <form method="get"><label>CSV filter <select name="filter">
    <?php foreach($choices as $choice): ?><option <?=$choice===$filter?'selected':''?>><?=$choice?></option><?php endforeach; ?>
    </select></label><button>Preview</button></form>
    <p><?=$counts['Included']?> included · <?=$counts['Suppressed']?> suppressed · <?=$counts['Outside filter']?> outside filter</p>
    <p><a href="/jobs/<?=$id?>/download/?filter=<?=$filter?>">Download CSV</a> · <a href="?filter=<?=$filter?>&amp;receipt=1">Summary receipt</a> · <a href="/suppression/">Manage suppressions</a></p>
    <p>Downloads recheck the current rules. Each matching address appears once.</p>
    <?php foreach ($rows as [$row,$decision]): ?>
    <p><?=mf_e($row['original_email'])?> · <?=mf_e($row['status'])?> · <?=max(0,(int)$row['duplicate_count']-1)?> duplicates · <?=$decision?>
    <?php if ($decision==='Suppressed'): ?> · <?=mf_e(($rules[mb_strtolower($row['original_email'])]??$rules[mb_strtolower((string)$row['normalized_email'])])['reason'])?><?php endif; ?></p>
    <?php endforeach; ?>
    <?php if ($offset>0): ?><a href="?filter=<?=$filter?>&amp;start=<?=max(0,$offset-100)?>">Previous</a><?php endif; ?>
    <?php if ($index>$offset+100): ?><a href="?filter=<?=$filter?>&amp;start=<?=$offset+100?>">Next</a><?php endif; ?>
    </section><?php
    mf_render('Review export',ob_get_clean());exit;
}
