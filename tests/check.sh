#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
find public src tests ops -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
for script in public/assets/*.js; do node --check "$script"; done
MAILFORGE_ENV_FILE=/dev/null php tests/check.php
node <<'NODE'
const assert = require('node:assert/strict');
async function processText(tool,value) {
  const nodes = {'#find-tool':null,'#local-file':null,'#preview':{replaceChildren(){}},'#results':{scrollIntoView(){}}};
  let submit;
  nodes['#utility']={dataset:{tool},querySelectorAll:()=>[{value}],addEventListener:(_,fn)=>{submit=fn}};
  global.document={querySelector:s=>s in nodes?nodes[s]:(nodes[s]={})};
  const file=require.resolve('./public/assets/library.js');
  delete require.cache[file];
  require(file);
  await submit({stopImmediatePropagation(){},preventDefault(){}});
  return nodes['#answer'].value;
}
(async()=>{
  const xml='<feedback><record><row><source_ip>192.0.2.1</source_ip><count>3</count><policy_evaluated><dkim>pass</dkim><spf>fail</spf></policy_evaluated></row></record></feedback>';
  assert.match(await processText(22,xml),/3 messages · 3 with at least one aligned pass/);
  assert.equal(await processText(22,'<feedback>'),'');
  const text=await processText(43,'<p>Tea &amp; <a href="https://example.org/">cake</a></p><style>invisible</style>');
  assert.equal(text,'Tea & cake (https://example.org/)');
  console.log('DMARC and HTML text conversion passed.');
})().catch(error=>{console.error(error);process.exitCode=1});
NODE
