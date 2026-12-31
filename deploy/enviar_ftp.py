import json, os, sys, threading, queue
from ftplib import FTP_TLS, error_perm  # FTPS: a Hostinger recusa FTP sem criptografia desde 06/01/2027
cfg = json.load(open(sys.argv[1]))
SRC = sys.argv[2]; REMOTE = sys.argv[3] if len(sys.argv) > 3 else '/public_html'
files = []
for d, _, fs in os.walk(SRC):
    for f in fs:
        if f == '.DS_Store': continue
        files.append(os.path.relpath(os.path.join(d, f), SRC))
files.sort(key=lambda p: (p == '.htaccess', p == 'index.php'))  # htaccess/index por ultimo
q = queue.Queue(); [q.put(f) for f in files]
fails = []; done = [0]; lock = threading.Lock(); made = set()
def conn():
    ftp = FTP_TLS(); ftp.connect(cfg['host'], int(cfg['port']), timeout=60); ftp.login(cfg['username'], cfg['password']); ftp.prot_p(); ftp.set_pasv(True); return ftp
def mk(ftp, path):
    cur = ''
    for part in path.strip('/').split('/'):
        cur += '/' + part
        with lock:
            if cur in made: continue
        try: ftp.mkd(cur)
        except error_perm: pass
        with lock: made.add(cur)
def worker():
    ftp = conn()
    while True:
        try: rel = q.get_nowait()
        except queue.Empty: break
        for attempt in range(3):
            try:
                rp = f'{REMOTE}/{rel}'; mk(ftp, os.path.dirname(rp))
                with open(os.path.join(SRC, rel), 'rb') as fh: ftp.storbinary(f'STOR {rp}', fh)
                break
            except Exception as e:
                try: ftp.close()
                except Exception: pass
                ftp = conn()
                if attempt == 2: fails.append((rel, str(e)[:80]))
        with lock:
            done[0] += 1
            if done[0] % 500 == 0: print(done[0], '/', len(files), flush=True)
    try: ftp.quit()
    except Exception: pass
ts = [threading.Thread(target=worker) for _ in range(6)]
[t.start() for t in ts]; [t.join() for t in ts]
print('FIM', done[0], 'falhas', len(fails)); [print(f) for f in fails[:10]]
