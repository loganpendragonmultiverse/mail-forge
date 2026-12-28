<?php
declare(strict_types=1);

function mf_free_tools(): array {
    static $cache;
    return $cache ??= [
        'email-syntax-checker' => [
            'title' => 'Email syntax checker',
            'description' => 'Check the structure of one email address, including its local part and domain format.',
            'about' => 'Paste the address itself, without a display name. The checker applies the format rules used by Mail Forge. A valid format says nothing about whether someone owns the mailbox.',
            'article' => ['fix-email-addresses-at-signup', 'Catch email typos at signup'],
        ],
        'email-typo-checker' => [
            'title' => 'Email typo checker',
            'description' => 'Look for common spelling mistakes in popular email domains.',
            'about' => 'Try an address ending in gamil.com to see how a suggestion works. Mail Forge uses a list of known misspellings and leaves the final choice with you. Verify a correction against the original record or with the person who entered it.',
            'article' => ['email-domain-typo-suggestions', 'When to act on a typo suggestion'],
        ],
        'disposable-email-checker' => [
            'title' => 'Disposable email checker',
            'description' => 'Compare an email address’s domain with the Mail Forge list of temporary email providers.',
            'about' => 'A match is a reason to consider how long you need the address to work. A domain absent from the list may still offer temporary inboxes, and providers can change domains.',
            'article' => ['disposable-email-addresses', 'How to handle a disposable address'],
        ],
        'role-based-email-checker' => [
            'title' => 'Role-based email checker',
            'description' => 'Flag common shared mailbox names such as billing, sales, and support.',
            'about' => 'Shared addresses can be the right destination for receipts and requests. Use the result alongside the purpose of the message and how the address was collected.',
            'article' => ['role-based-email-addresses', 'When shared inboxes belong on a list'],
        ],
        'duplicate-email-remover' => [
            'title' => 'Duplicate email remover',
            'description' => 'Remove case-insensitive duplicates from a pasted list of addresses in your browser.',
            'about' => 'Paste one address per line. The tool trims surrounding spaces, keeps the first spelling it encounters, and preserves plus tags and dots. It treats each nonblank line as a value, so paste the address column by itself.',
            'article' => ['duplicate-email-addresses-and-plus-aliases', 'How to handle duplicate addresses and aliases'],
        ],
        'mx-record-lookup' => [
            'title' => 'MX record lookup',
            'description' => 'See the public mail exchangers and their priorities for a domain.',
            'about' => 'Lower numbers are preferred. A null MX declares that the domain does not accept email. When no MX is published, SMTP may try the domain’s address records. A listed destination gives no evidence that a particular mailbox exists.',
            'article' => ['move-mx-records-to-new-provider', 'Plan an MX change'],
        ],
        'spf-record-checker' => [
            'title' => 'SPF record checker',
            'description' => 'Find SPF policies published in the public DNS TXT records for a domain.',
            'about' => 'Use the envelope sender domain from a test message or your provider’s setup instructions. Multiple SPF policies at the same name can cause an SPF error. This lookup displays the record without evaluating its authorization for a sending IP.',
            'article' => ['merge-two-spf-records', 'Resolve multiple SPF policies'],
        ],
        'dmarc-record-checker' => [
            'title' => 'DMARC record checker',
            'description' => 'Find the DMARC TXT record published directly for a domain.',
            'about' => 'Enter the domain from the visible From address. The lookup checks its own _dmarc label. A parent policy may still apply when no record appears here. Use message headers to investigate alignment for a specific send.',
            'article' => ['start-reading-dmarc-aggregate-reports', 'Read your first DMARC aggregate report'],
        ],
        'dkim-record-checker' => [
            'title' => 'DKIM record checker',
            'description' => 'Find a public DKIM key using its signing domain and selector.',
            'about' => 'Open a message’s DKIM-Signature header and look for d= (the signing domain) and s= (the selector), or get both values from your provider. This lookup can follow DNS aliases. Confirming that a specific message passes DKIM requires testing the message and its signature.',
            'article' => ['find-dkim-selector', 'Find the DKIM selector in a message'],
        ],
    ] + json_decode(file_get_contents(__DIR__.'/catalog.json'),true,32,JSON_THROW_ON_ERROR);
}

function mf_utility_form(array $tool): void {
    $id=$tool['id']; ?>
    <form id="utility" data-tool="<?=$id?>" class="panel" autocomplete="off">
      <p class="fine">Processed in this browser. Your input stays on this device.<?php if($id>=46&&$id<=55):?> Use up to 500,000 characters.<?php endif;?></p>
      <?php if(in_array($id,[14,22,66,67,68,72,73])): ?><label>Open a local file (up to 5 MB)<input id="local-file" type="file" accept="<?=match($id){14,73=>'.csv',22=>'.xml',72=>'.vcf',default=>'.eml'}?>"></label><?php endif; ?>
      <?php foreach($tool['fields'] as $field):
        $required=str_contains($field,'optional')?'':'required';
        $label=match($field){'List'=>'Addresses separated by lines, commas, spaces or semicolons','Headers'=>'Raw message headers',default=>ltrim(explode(':',$field)[0],'#=')};?>
        <label><?=mf_e($label)?>
        <?php if(str_contains($field,':')): ?>
          <select data-field><?php foreach(explode(',',explode(':',$field)[1]) as $v): ?><option><?=mf_e($v)?></option><?php endforeach;?></select>
        <?php elseif($field[0]==='#'): ?>
          <input data-field type="number" min="0" step="<?=($id>=56&&$id<=64)?'any':'1'?>"  value="<?=in_array($id,[8,44])?'0':($id===6?'100':'')?>" required>
        <?php elseif($field[0]==='='): ?>
          <input type="text" data-field <?=$required?> spellcheck="false" autocapitalize="none">
        <?php else: ?>
          <textarea data-field rows="<?=count($tool['fields'])>1?5:9?>" spellcheck="false" <?=$required?>></textarea>
        <?php endif;?></label>
      <?php endforeach;?>
      <div class="mf-actions"><button type="submit" class="button primary"><?=mf_e($tool['action'])?></button><button type="reset" class="button">Clear</button></div>
      <p id="notice" role="status"></p>
      <div id="results" hidden>
       <div id="preview"></div>
       <label>Result<textarea readonly rows="7" id="answer" spellcheck="false"></textarea></label>
       <div class="mf-actions"><button type="button" class="button" id="copy">Copy</button><button type="button" class="button" id="save">Download <?=match($id){15,72=>'CSV',73=>'VCF',47,49,50,51,54,55,68=>'HTML',default=>'text'}?></button></div>
      </div>
      <noscript>Enable JavaScript for browser processing.</noscript>
    </form>
    <script defer src="/assets/<?=$id>45?'extras.js?v=89':'library.js?v=54b'?>"></script>
    <?php
}
function mf_sections(): array {
    return [
      'Address checks'=>['Check one address'=>[-1,-2,-3,-4]],
      'List preparation'=>['Extract and import'=>[1,14,15,11,12],'Clean and compare'=>[-5,3,4,10,7],'Organize a list'=>[2,13,6,8,9,5]],
      'DNS and domains'=>['Mail routing'=>[-6,29,30],'Authentication records'=>[-7,-8,-9],'Brand indicators'=>[25,26],'Transport policies'=>[27,76,28,77],'DNS administration'=>[78,80]],
      'Email authentication'=>['SPF policies'=>[16,17,18,19],'DMARC policies and reports'=>[20,21,22,79],'DKIM signatures'=>[24,23]],
      'Delivery troubleshooting'=>['Bounces and error codes'=>[32,33,34],'Headers and delivery time'=>[31,35,36,37]],
      'Email marketing'=>['Write and preview'=>[41,42,43,44,45],'Campaign metrics'=>[38,39,40,60,61],'Budget and scheduling'=>[56,57,64],'Subscriber projections'=>[58,59],'Experiments and tracking'=>[62,63,65]],
      'Email design'=>['Preview and accessibility'=>[46,52,53],'Signatures and components'=>[47,48,54,55],'HTML and CSS'=>[49,50,51]],
      'Files and conversion'=>['Saved messages'=>[66,67,68],'Text decoding'=>[69,70,71],'Contact files'=>[72,73],'Header utilities'=>[74,75]]
    ];
}
function mf_indexed(): array {
    static $items=null;if($items!==null)return $items;
    $items=[];
    foreach(mf_free_tools() as $k=>$t)$items[$t['id']??(-count($items)-1)]=[$k,$t];
    return $items;
}
function mf_free_tools_hub(): string {
    $groups=mf_sections();$items=mf_indexed();
    $hints=['Syntax, typos, disposable and shared inboxes','CSV, duplicates, suppression and formatting','MX, SPF, DKIM, DMARC and transport records','Build policies, inspect keys and read reports','Bounce messages, SMTP errors and headers','Campaign planning, subject lines, metrics and A/B tests','HTML previews, signatures, buttons and accessibility','EML, CSV, vCard, headers and encoded text'];
    ob_start(); ?>
    <link rel="stylesheet" href="/assets/tool-directory.css?v=1">
    <div class="editorial-library mf-dir">
      <header class="editorial-intro">
        <h1>Free email and DNS tools</h1>
        <p>Search all <?=count($items)?> tools or open a category. No account or credits required.</p>
      </header>
      <div class="mf-search" hidden>
       <label for="find-tool">Find a tool</label>
       <div><input type="search" id="find-tool" placeholder="Try duplicates, SPF or bounce"><button type="button" id="reset-find">Clear</button></div>
       <span id="matches" role="status"></span>
      </div>
      <nav class="mf-short" aria-label="Quick links">
        <?php foreach([-5=>'Remove duplicates',-6=>'Look up MX',31=>'Read headers',32=>'Explain a bounce'] as $id=>$label):?>
          <a href="/free-tools/<?=$items[$id][0]?>/"><?=$label?></a>
        <?php endforeach;?>
      </nav>
      <?php $j=0;foreach($groups as $name=>$sections): $key=strtolower(str_replace(' ','-',$name));?>
       <details class="mf-group" id="<?=$key?>">
        <summary><span><strong><?=$name?></strong><small><?=$hints[$j++]?></small></span><b><?=count(array_merge(...array_values($sections)))?></b></summary>
        <?php foreach($sections as $section=>$ids):?>
         <section>
          <h2><?=$section?></h2>
          <div class="mf-options">
           <?php foreach($ids as $id): [$k,$t]=$items[$id];?>
            <a class="mf-option" href="/free-tools/<?=$k?>/"><strong><?=mf_e($t['title'])?></strong><span><?=mf_e($t['description'])?></span></a>
           <?php endforeach;?>
          </div>
         </section>
        <?php endforeach;?>
       </details>
      <?php endforeach;?>
      <p>Need a report for a full list? <a href="/pricing/">Compare Simple and Advanced checks</a></p>
      <script defer src="/assets/tool-directory.js?v=1"></script>
    </div>
    <?php return (string)ob_get_clean();
}
function mf_reading(string $slug,array $tool):void {
    $items=mf_indexed();$id=array_search($slug,array_column($items,0),true);
    [$title,$how,$example]=json_decode(file_get_contents(__DIR__.'/reading.json'),true,32,JSON_THROW_ON_ERROR)[$slug];
    $id=array_keys($items)[$id];
    $guide=match($id){
        41,42,43,44=>['build-newsletter-confirmation-flow','Plan a newsletter confirmation email'],
        27,28=>['move-mx-records-to-new-provider','Plan a mail provider change'],
        30=>['email-domain-typo-suggestions','Review a domain spelling'],
        19=>['spf-dns-lookup-budget','Understand the SPF lookup budget'],
        35=>['email-deferred-queue-retry','Learn how delivery retries work'],
        36=>['header-from-vs-envelope-sender','Compare sender identities'],
        default=>$tool['article']
    };
    foreach(mf_sections() as $group=>$sections)foreach($sections as $ids)if(in_array($id,$ids,true))break 2;
    $related=array_values(array_diff($ids,[$id]));
    $key=strtolower(str_replace(' ','-',$group));?>
    <section><h2><?=mf_e($title)?></h2><p><?=mf_e($how)?></p>
    <h2>Example</h2><p><?=mf_e($example)?></p>
    <?php if($id<0):?><p><?=mf_e($tool['about'])?></p><?php endif;?>
    </section>
    <nav class="editorial-related" aria-label="Related tools and reading">
     <?php foreach(array_slice($related,0,3) as $other):?>
     <a href="/free-tools/<?=$items[$other][0]?>/"><?=mf_e($items[$other][1]['title'])?></a>
     <?php endforeach;?>
     <a href="/free-tools/#<?=$key?>">Browse <?=strtolower($group)?></a>
     <a href="/articles/<?=mf_e($guide[0])?>/"><?=mf_e($guide[1])?></a>
     <a href="/pricing/">Verify a full list</a>
    </nav>
    <?php
}

// Limit recursive work and distinguish incomplete estimates from a clean result.
function mf_budget(string $domain, array &$state, array $path=[]): void {
    if (isset($path[$domain]) || count($path)>10 || $state['count']>10) {
        $state['notes'][]='Cycle or lookup limit reached at '.$domain;
        $state['partial']=true;
        return;
    }
    $path[$domain]=true;
    $records=@dns_get_record($domain.'.',DNS_TXT);
    $policies=[];
    foreach ($records ?: [] as $row) if (preg_match('/^v=spf1(?:\s|$)/i',$row['txt']??'')) $policies[]=$row['txt'];
    if(count($policies)!==1){
        $state['notes'][]=$domain.' — expected one SPF record, found '.count($policies);
        $state['partial']=true;
        return;
    }
    $state['notes'][]=$domain.' — '.$policies[0];
    $terms=preg_split('/\s+/',strtolower($policies[0]));
    $redirect=null;
    foreach($terms as $term){
        $term=ltrim($term,'+-?~');
        if($term==='all')return;
        if(str_starts_with($term,'redirect=')){$redirect=substr($term,9);continue;}
        if(!preg_match('/^(include|a|mx|ptr|exists)(?:[:\/]|$)/',$term,$m))continue;
        if(++$state['count']>10)return;
        if($m[1]==='include')mf_budget_child(substr($term,8),$state,$path);
        if($state['count']>10)return;
    }
    if($redirect!==null && ++$state['count']<=10)mf_budget_child($redirect,$state,$path);
}
function mf_budget_child(string $value,array &$state,array $path): void {
    $domain=strlen($value)<=253 && preg_match('/^(?:[a-z0-9_][a-z0-9_-]{0,62}\.)+[a-z]{2,63}$/iD',$value)?$value:null;
    if(!$domain){$state['partial']=true;$state['notes'][]='Cannot expand '.$value;return;}
    mf_budget($domain,$state,$path);
}
function mf_policy(string $domain): array {
    // Pin a public IPv4 address, verify HTTPS and do not follow redirects.
    $host='mta-sts.'.$domain;
    $ips=@dns_get_record($host.'.',DNS_A);
    $ip=$ips[0]['ip']??'';
    if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE) || !function_exists('curl_init'))return ['HTTPS policy unavailable over public IPv4.'];
    $data='';
    $ch=curl_init('https://'.$host.'/.well-known/mta-sts.txt');
    curl_setopt_array($ch,[CURLOPT_RESOLVE=>[$host.':443:'.$ip],CURLOPT_PROXY=>'',CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_WRITEFUNCTION=>static function($ch,$part)use(&$data){
        if(strlen($data)+strlen($part)>65536)return 0;
        $data.=$part;return strlen($part);
    }]);
    if(!curl_exec($ch)||curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)return ['Unable to read the HTTPS policy.'];
    $details=[];
    foreach(preg_split('/\r?\n/',$data) as $line)if(preg_match('/^(version|mode|max_age|mx):\s*(.+)$/i',trim($line),$m))$details[strtolower($m[1])][]=$m[2];
    $mode=$details['mode'][0]??'';
    $ok=($details['version']??[])===['STSv1'] && in_array($mode,['testing','enforce','none'],true) && ctype_digit($details['max_age'][0]??'') && ($mode==='none'||!empty($details['mx']));
    return [$ok?'Required policy fields found.':'Check the policy version, mode, max_age and mx fields.',trim($data)];
}
function mf_public_lookup(int $id,string $input): array {
    $domain=mf_free_tool_domain($input);
    if(!$domain)return ['Enter a full domain such as example.com.',[]];
    if($id===17){
        $s=['count'=>0,'partial'=>false,'notes'=>[]];
        mf_budget($domain,$s);
        return [($s['count']>10?'More than 10 lookup terms. Review the policy.':$s['count'].' of 10 lookup terms counted.').($s['partial']?' Incomplete estimate.':''),$s['notes']];
    }
    if($id===29){
        $mx=@dns_get_record($domain.'.',DNS_MX);
        if(!$mx)return [$mx===false?'Lookup failed.':'No explicit MX records found.',[]];
        $null=array_filter($mx,fn($r)=>$r['pri']===0 && rtrim($r['target'],'.')==='');
        return [$null?(count($mx)===1?'Null MX published. This domain declines email.':'Conflicting MX records. Verify the configuration.'):'No Null MX declaration.',array_map(fn($r)=>$r['pri'].' '.($r['target']?:'.'),$mx)];
    }
    [$prefix,$version,$field]=[25=>['default._bimi.','BIMI1','l'],27=>['_mta-sts.','STSv1','id'],28=>['_smtp._tls.','TLSRPTv1','rua']][$id];
    $name=$prefix.$domain;
    if(strlen($name)>253)return ['Domain too long for this lookup.',[]];
    $rows=@dns_get_record($name.'.',DNS_TXT);
    if($rows===false)return ['DNS lookup failed. Try again later.',[]];
    $matches=[];
    foreach($rows as $r)if(preg_match('/^v='.$version.'(?:\s*;|$)/i',$r['txt']??''))$matches[]=$r['txt'];
    if(!$matches)return ['No '.$version.' record found at '.$name.'.',[]];
    $title=count($matches)>1?'Multiple records found. Review the configuration.':(preg_match('/;\s*'.$field.'\s*=\s*[^;\s]/i',$matches[0])?'Record found at '.$name.'.':'Check the '.$field.' field.');
    if($id===27)$matches=array_merge($matches,mf_policy($domain));
    return [$title,$matches];
}

function mf_free_tool_domain(string $input): ?string {
    $domain = rtrim(trim($input), '.');
    if ($domain === '' || strlen($domain) > 1000) return null;
    $ascii = function_exists('idn_to_ascii') ? idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) : $domain;
    if (!$ascii || strlen($ascii) > 253) return null;
    if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{1,58}[a-z0-9])$/iD', $ascii)) return null;
    return strtolower($ascii);
}

function mf_free_tool_lookup(string $slug, string $input, string $selector): array {
    $domain = mf_free_tool_domain($input);
    if ($domain === null) return ['Enter a full domain such as example.com.', []];
    $name = $domain;
    if ($slug === 'dmarc-record-checker') $name = '_dmarc.'.$domain;
    if ($slug === 'dkim-record-checker') {
        $selector = strtolower(trim($selector));
        if (strlen($selector) > 253 || !preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/D', $selector)) {
            return ['Enter a DKIM selector, such as google or selector1.', []];
        }
        $name = $selector.'._domainkey.'.$domain;
    }
    if (strlen($name) > 253) return ['The DNS name is too long.', []];
    if ($slug === 'mx-record-lookup') {
        $records = @dns_get_record($name.'.', DNS_MX);
        if ($records === false) return ['The DNS lookup failed. Try again in a moment.', []];
        if (!$records) return ['No explicit MX records were returned for '.$name.'.', []];
        usort($records, static fn(array $a, array $b): int => $a['pri'] <=> $b['pri']);
        $values = array_map(static fn(array $row): string => rtrim((string)$row['target'], '.') === ''
            ? $row['pri'].' · . (null MX)'
            : $row['pri'].' · '.$row['target'], $records);
        return ['MX records for '.$name, $values];
    }
    $values = [];
    $target = $name;
    $aliases = [];
    for ($depth = 0; $depth < 5; $depth++) {
        $mask = $slug === 'dkim-record-checker' ? DNS_TXT | DNS_CNAME : DNS_TXT;
        $records = @dns_get_record($target.'.', $mask);
        if ($records === false) return ['The DNS lookup failed for '.$target.'. Try again in a moment.', []];
        $alias = null;
        foreach ($records as $record) {
            $type = $record['type'] ?? '';
            if ($type === 'CNAME' && $slug === 'dkim-record-checker' && strtolower(rtrim((string)$record['host'], '.')) === $target) {
                $alias = strtolower(rtrim((string)$record['target'], '.'));
            }
            if ($type !== 'TXT' || strtolower(rtrim((string)$record['host'], '.')) !== $target) continue;
            $value = trim((string)($record['txt'] ?? implode('', $record['entries'] ?? [])));
            $matches = match ($slug) {
                'spf-record-checker' => preg_match('/^v=spf1(?:\s|$)/i', $value),
                'dmarc-record-checker' => preg_match('/^v=DMARC1\s*(?:;|$)/i', $value),
                'dkim-record-checker' => preg_match('/(?:^|;)\s*p\s*=/i', $value),
            };
            if ($matches) $values[] = $value;
        }
        if ($values || $alias === null) break;
        if (isset($aliases[$alias]) || strlen($alias) > 253 || !preg_match('/^(?:[a-z0-9_][a-z0-9_-]{0,62}\.)+[a-z0-9][a-z0-9-]{1,62}$/D', $alias)) {
            return ['The DKIM alias could not be followed.', []];
        }
        $aliases[$target] = true;
        $target = $alias;
    }
    if (!$values && $alias !== null) return ['The DKIM alias chain exceeded the lookup limit.', []];
    if (!$values) return ['No matching record was returned for '.$name.'.', []];
    $source = $target === $name ? $name : $name.' via '.$target;
    $heading = count($values) === 1 ? 'Record for '.$source : 'Multiple matching records for '.$source.'. Review the configuration.';
    if ($slug === 'dkim-record-checker' && count($values) === 1 && preg_match('/(?:^|;)\s*p\s*=\s*(?:;|$)/i', $values[0])) {
        $heading .= ' · The empty key indicates a revoked selector.';
    }
    return [$heading, array_values(array_unique($values))];
}

function mf_free_tool_check(string $slug, string $input, string $selector): array {
    if (in_array($slug, ['mx-record-lookup','spf-record-checker','dmarc-record-checker','dkim-record-checker'], true)) {
        return mf_free_tool_lookup($slug, $input, $selector);
    }
    $item=mf_free_tools()[$slug]??[];
    if(!empty($item['dns']))return mf_public_lookup($item['id'],$input);
    if(isset($item['id']))return ['Use the in-browser form.',[]];
    [$local, $domain, $error] = mf_email_parts($input);
    if ($error !== null) return ['The address does not pass the Mail Forge format check.', []];
    $base = explode('+', $local, 2)[0];
    return match ($slug) {
        'email-syntax-checker' => ['The address passes the format check.', []],
        'email-typo-checker' => isset(mf_typo_domains()[$domain])
            ? ['Possible domain typo. Check the spelling with the original source.', ['Suggested domain · '.mf_typo_domains()[$domain]]]
            : ['No common domain typo found.', []],
        'disposable-email-checker' => [isset(mf_disposable_domains()[$domain])
            ? 'This domain appears on the Mail Forge temporary email list.'
            : 'This domain does not appear on the Mail Forge temporary email list.', []],
        'role-based-email-checker' => [in_array($base, mf_role_names(), true)
            ? 'The address uses a common shared mailbox name.'
            : 'The address does not match a common shared mailbox name.', []],
    };
}

function mf_free_tool_page(string $slug, array $tool, ?array $result): string {
    $isList = $slug === 'duplicate-email-remover';
    $isDns = $tool['dns'] ?? str_contains($slug, 'record-');
    ob_start(); ?>
    <article class="editorial-reading">
        <header class="editorial-intro">
            <a class="editorial-back" href="/free-tools/">← All free tools</a>
            <h1><?=mf_e($tool['title'])?></h1>
            <p><?=mf_e($tool['description'])?></p>
        </header>
        <div class="editorial-body">
            <?php if(isset($tool["id"]) && !$isDns): mf_utility_form($tool); elseif ($isList): ?>
                <section class="panel" data-deduplicate>
                    <label>Addresses, one per line<textarea rows="8" data-email-list spellcheck="false"></textarea></label>
                    <button type="button" class="button primary" data-remove-duplicates>Remove duplicates</button>
                    <p class="fine">The list stays in your browser.</p>
                    <p role="status" data-duplicate-summary></p>
                    <label hidden data-deduplicate-output>Unique addresses<textarea rows="8" readonly data-unique-list></textarea></label>
                    <noscript><p>This tool needs JavaScript to process the list in your browser.</p></noscript>
                </section>
                <script src="/assets/free-tools.js?v=20261211" defer></script>
            <?php else: ?>
                <form class="panel" method="post" action="/free-tools/<?=mf_e($slug)?>/">
                    <input type="hidden" name="_csrf" value="<?=mf_e(mf_csrf())?>">
                    <label><?=$isDns?'Domain':'Email address'?>
                        <input type="text" name="input" maxlength="<?=$isDns?'253':'320'?>" placeholder="<?=$isDns?'example.com':'name@example.com'?>" required spellcheck="false" autocomplete="off" autocapitalize="none" <?=$isDns?'':'inputmode="email"'?>>
                    </label>
                    <?php if ($slug === 'dkim-record-checker'): ?>
                        <label>DKIM selector<input type="text" name="selector" placeholder="selector1" maxlength="253" required spellcheck="false" autocapitalize="none"></label>
                    <?php endif; ?>
                    <button class="button primary"><?=$isDns?'Look up record':'Check address'?></button>
                </form>
                <?php if ($result !== null): ?>
                    <section id="tool-result" class="panel" role="status">
                        <h2><?=mf_e($result[0])?></h2>
                        <?php if ($result[1]): ?>
                            <ul><?php foreach ($result[1] as $value): ?><li><code><?=mf_e($value)?></code></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
            <?php mf_reading($slug,$tool); ?>
    </article>
    <?php return (string)ob_get_clean();
}
