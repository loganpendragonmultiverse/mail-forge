"""Exercise an empty disposable installation. Never point this at an existing site."""
from http.client import HTTPConnection
from http.cookies import SimpleCookie
from urllib.parse import urlencode
from pathlib import Path
import json, os, re, secrets, socket, subprocess, time

assert os.environ['DB_DSN'].endswith('dbname=mailforge_test;charset=utf8mb4')
assert not os.environ.get('MILLIONVERIFIER_API_KEY')
os.chdir(Path(__file__).resolve().parents[1])
with socket.socket() as s:
    s.bind(('127.0.0.1', 0))
    port = s.getsockname()[1]
os.environ.update(APP_URL=f'http://localhost:{port}', APP_KEY=secrets.token_hex(32),
                  ENABLE_BILLING='no', MAILFORGE_ENV_FILE='/dev/null')
cookies = SimpleCookie()
def fetch(path, data=None, status=200):
    conn = HTTPConnection('127.0.0.1', port, timeout=10)
    conn.request('GET' if data is None else 'POST', path,
                 None if data is None else urlencode(data),
                 {'Cookie': '; '.join(k+'='+v.value for k,v in cookies.items()),
                  'Content-Type':'application/x-www-form-urlencoded'})
    response = conn.getresponse()
    for header, val in response.getheaders():
        if header.lower() == 'set-cookie':
            cookies.load(val)
    body = response.read().decode()
    assert response.status == status, (path, response.status, response.getheader('Location'), body[:110])
    return body

def token(html):
    return re.search('name="_csrf" value="([^"]+)"', html)[1]

p = subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t','public','public/router.php'])
try:
    for i in range(50):
        try:
            health = json.loads(fetch('/health/'))
            break
        except ConnectionRefusedError:
            time.sleep(.1)
    assert health['version'] == '2.1.0' and not health['full_verification']
    for route in ['/', '/free-tools/', '/pricing/', '/articles/', '/about/', '/changelog/', '/privacy/']:
        assert '<h1' in fetch(route), route
    fetch('/checkout/', {}, 404)
    csrf = token(fetch('/register/'))
    fetch('/register/', dict(name='Example Operator',email='test@example.org',password=secrets.token_hex(20),
                             authority='1',terms='1',_csrf=csrf),303)
    csrf = token(fetch('/validate/'))
    fetch('/admin/',status=403)
    form = dict(_csrf=csrf,job_request_token=secrets.token_hex(20),verification_tier='hygiene',
                pasted_emails='broken@@example.org BROKEN@@example.org skip another@@example.org')
    summary = json.loads(fetch('/validate/preview/',form))
    assert summary['unique']==2 and summary['duplicates']==1 and summary['balance']==10
    form.update(mf_confirm='yes')
    fetch('/jobs/',form,303)
    fetch('/jobs/1/')
    assert len(fetch('/jobs/1/download/?filter=invalid').strip().splitlines())==3
    fetch('/jobs/',form,303)
    form.update(job_request_token=secrets.token_hex(20))
    assert json.loads(fetch('/validate/preview/',form))['balance']==8
    subprocess.run(['php','ops/operator.php','simple','1','5'],check=True)
    assert json.loads(fetch('/validate/preview/',form))['balance']==13
    fetch('/jobs/1/delete/',{'_csrf':csrf},303)
    fetch('/jobs/1/download/',status=404)
    for job in ['worker','cleanup']:
        subprocess.run(['php','ops/'+job+'.php'],check=True)
    print('Registration, list review, charge, replay, CSV, operator grants and deletion passed.')
finally:
    p.terminate()
    p.wait()
