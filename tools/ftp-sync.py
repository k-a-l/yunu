#!/usr/bin/env python3
"""
Uploads htdocs/ to InfinityFree over FTPS, built for an FTP server that drops connections.

- Only changes go up: file hashes are compared with the state file the last upload left on the
  server (.ftp-deploy-sync-state.json, the same format SamKirkland/FTP-Deploy-Action writes, so
  either tool can take over from the other).
- A dropped connection is not the end: it reconnects and tries the same file again (several
  times, waiting a little longer each time) instead of starting the whole upload over.
- Every file goes up under a temporary name and is then renamed over the old one, so a broken
  transfer never leaves a half-written PHP file on the live site.
- Progress is saved in the state file every few files, so another run carries on where this
  one stopped.
- The state file can only say "missing" when the server answers 550; any other problem reading
  it stops the run instead of starting a full upload of everything.
- Files deleted from the repo are deleted on the server only if an earlier upload put them there.

Settings come from the environment (the workflow sets them):
  FTP_SERVER, FTP_USERNAME, FTP_PASSWORD, FTP_PROTOCOL (ftps | ftp), FTP_SECURITY (strict |
  loose), FTP_SERVER_DIR (e.g. /example.com/htdocs/), LOCAL_DIR (default htdocs/),
  EXCLUDE (one glob per line, FTP-Deploy-Action style), DRY_RUN=1 to only print the plan.
Python 3.8+ standard library only.
"""
import fnmatch
import ftplib
import hashlib
import io
import json
import os
import posixpath
import socket
import ssl
import sys
import time

STATE_NAME = '.ftp-deploy-sync-state.json'
STATE_DESCRIPTION = (
    'DO NOT DELETE THIS FILE. This file is used to keep track of which files have been synced in the '
    'most recent deployment. If you delete this file a resync will need to be done (which can take a '
    'while) - read more: https://github.com/SamKirkland/FTP-Deploy-Action'
)
TMP_SUFFIX = '.upload'              # htdocs/.htaccess refuses *.upload, so a leftover is never served
TRIES_PER_FILE = 8
WAITS = [3, 6, 10, 15, 20, 30, 45, 60]  # seconds before each new try
SAVE_EVERY = 8                      # files between state saves
TIMEOUT = 60                        # seconds for any single FTP operation

TRANSIENT = (OSError, EOFError, ssl.SSLError, ftplib.error_temp, ftplib.error_reply, socket.timeout)


def log(msg):
    print(msg, flush=True)


def env(name, default=''):
    value = os.environ.get(name, '')
    return value if value != '' else default


# ------------------------------------------------------------------------------------- files

def excluded(rel, is_dir, patterns):
    """FTP-Deploy-Action style: '**/' also matches the top level, a pattern without '/' matches
    the base name anywhere, 'dir/**' matches everything under dir."""
    candidates = {rel, rel + '/' if is_dir else rel}
    base = posixpath.basename(rel)
    for pat in patterns:
        tries = [pat]
        while tries[-1].startswith('**/'):
            tries.append(tries[-1][3:])
        for p in tries:
            if '/' not in p.rstrip('/') and fnmatch.fnmatchcase(base, p):
                return True
            if any(fnmatch.fnmatchcase(c, p) for c in candidates):
                return True
            if p.endswith('/**') and (rel == p[:-3] or rel.startswith(p[:-2])):
                return True
    return False


def sha256(path):
    h = hashlib.sha256()
    with open(path, 'rb') as f:
        for chunk in iter(lambda: f.read(1 << 16), b''):
            h.update(chunk)
    return h.hexdigest()


def local_records(root, patterns):
    records = []
    for dirpath, dirnames, filenames in os.walk(root):
        rel_dir = os.path.relpath(dirpath, root).replace(os.sep, '/')
        rel_dir = '' if rel_dir == '.' else rel_dir
        keep = []
        for d in sorted(dirnames):
            rel = posixpath.join(rel_dir, d) if rel_dir else d
            if os.path.islink(os.path.join(dirpath, d)) or excluded(rel, True, patterns):
                continue
            keep.append(d)
            records.append({'type': 'folder', 'name': rel})
        dirnames[:] = keep
        for name in sorted(filenames):
            rel = posixpath.join(rel_dir, name) if rel_dir else name
            full = os.path.join(dirpath, name)
            if rel == STATE_NAME or os.path.islink(full) or excluded(rel, False, patterns):
                continue
            records.append({'type': 'file', 'name': rel, 'size': os.path.getsize(full), 'hash': sha256(full)})
    return records


# ------------------------------------------------------------------------------------ FTP

def _close_data(conn):
    # Some servers close the data channel without a TLS goodbye; the 226 reply that follows
    # (and the size check after an upload) says whether the transfer was complete.
    if isinstance(conn, ssl.SSLSocket):
        try:
            conn.unwrap()
        except (OSError, ValueError):
            pass


class FTPS(ftplib.FTP_TLS):
    """Data connections reuse the control connection's TLS session (many servers insist)."""

    def ntransfercmd(self, cmd, rest=None):
        conn, size = ftplib.FTP.ntransfercmd(self, cmd, rest)
        if self._prot_p:
            conn = self.context.wrap_socket(conn, server_hostname=self.host, session=self.sock.session)
        return conn, size

    def storbinary(self, cmd, fp, blocksize=65536, callback=None, rest=None):
        self.voidcmd('TYPE I')
        with self.transfercmd(cmd, rest) as conn:
            for buf in iter(lambda: fp.read(blocksize), b''):
                conn.sendall(buf)
            _close_data(conn)
        return self.voidresp()

    def retrbinary(self, cmd, callback, blocksize=65536, rest=None):
        self.voidcmd('TYPE I')
        with self.transfercmd(cmd, rest) as conn:
            for data in iter(lambda: conn.recv(blocksize), b''):
                callback(data)
            _close_data(conn)
        return self.voidresp()


class Server:
    def __init__(self):
        self.host = env('FTP_SERVER', 'ftpupload.net')
        self.user = env('FTP_USERNAME')
        self.password = os.environ.get('FTP_PASSWORD', '')
        self.secure = env('FTP_PROTOCOL', 'ftps') != 'ftp'
        self.strict = env('FTP_SECURITY', 'strict') == 'strict'
        self.port = int(env('FTP_PORT', '21'))
        self.root = '/' + env('FTP_SERVER_DIR', '/htdocs/').strip('/') + '/'
        self.ftp = None

    def connect(self):
        self.close()
        if self.secure:
            ctx = ssl.create_default_context()
            if not self.strict:
                ctx.check_hostname = False
                ctx.verify_mode = ssl.CERT_NONE
            ftp = FTPS(context=ctx, timeout=TIMEOUT)
        else:
            ftp = ftplib.FTP(timeout=TIMEOUT)
        ftp.connect(self.host, self.port)
        if self.secure:
            ftp.auth()
            ftp.login(self.user, self.password)
            ftp.prot_p()
        else:
            ftp.login(self.user, self.password)
        ftp.set_pasv(True)
        ftp.cwd(self.root)
        self.ftp = ftp

    def close(self):
        if self.ftp is not None:
            try:
                self.ftp.quit()
            except Exception:
                try:
                    self.ftp.close()
                except Exception:
                    pass
        self.ftp = None

    def run(self, what, action):
        """Run action(ftp); on a dropped connection reconnect and try again."""
        last = None
        for attempt in range(TRIES_PER_FILE):
            try:
                if self.ftp is None:
                    self.connect()
                return action(self.ftp)
            except ftplib.error_perm:
                raise
            except TRANSIENT as e:
                last = e
                self.close()
                if attempt < TRIES_PER_FILE - 1:
                    wait = WAITS[min(attempt, len(WAITS) - 1)]
                    log(f'   ↻ {what}: {type(e).__name__}: {e} — reconnecting in {wait}s (try {attempt + 2} of {TRIES_PER_FILE})')
                    time.sleep(wait)
        raise RuntimeError(f'{what} failed after {TRIES_PER_FILE} tries: {last}')

    # --- operations -------------------------------------------------------------------

    def read_state(self):
        def action(ftp):
            buf = io.BytesIO()
            try:
                ftp.retrbinary('RETR ' + STATE_NAME, buf.write)
            except ftplib.error_perm as e:
                if str(e).startswith('550'):
                    return None
                raise
            return buf.getvalue()
        raw = self.run('reading ' + STATE_NAME, action)
        if raw is None:
            return None
        state = json.loads(raw.decode('utf-8'))
        if not isinstance(state, dict) or not isinstance(state.get('data'), list):
            raise RuntimeError(STATE_NAME + ' on the server is not readable')
        return state

    def put(self, rel, data_or_path, size=None):
        """Upload to a temporary name, then rename over the real one."""
        tmp = rel + TMP_SUFFIX

        def action(ftp):
            if isinstance(data_or_path, bytes):
                ftp.storbinary('STOR ' + tmp, io.BytesIO(data_or_path), blocksize=65536)
            else:
                with open(data_or_path, 'rb') as f:
                    ftp.storbinary('STOR ' + tmp, f, blocksize=65536)
            if size is not None:
                try:
                    got = ftp.size(tmp)
                except ftplib.error_perm:
                    got = None
                if got is not None and got != size:
                    raise EOFError(f'{rel} arrived with {got} of {size} bytes')
            try:
                ftp.rename(tmp, rel)
            except ftplib.error_perm:
                # Some servers refuse to rename over an existing file.
                try:
                    ftp.delete(rel)
                except ftplib.error_perm:
                    pass
                ftp.rename(tmp, rel)
        self.run('uploading ' + rel, action)

    def mkdir(self, rel):
        def action(ftp):
            try:
                ftp.mkd(rel)
            except ftplib.error_perm as e:
                if not str(e).startswith('550') and not str(e).startswith('521'):
                    raise
        self.run('creating folder ' + rel, action)

    def delete(self, rel, folder=False):
        def action(ftp):
            try:
                ftp.rmd(rel) if folder else ftp.delete(rel)
            except ftplib.error_perm:
                pass  # already gone, or a folder that still holds server files (uploads, cache)
        self.run('removing ' + rel, action)


# ---------------------------------------------------------------------------------- main

def state_doc(records):
    return {'description': STATE_DESCRIPTION, 'version': '1.0.0', 'generatedTime': int(time.time() * 1000), 'data': records}


def main():
    root = env('LOCAL_DIR', 'htdocs/')
    patterns = [p.strip() for p in env('EXCLUDE').splitlines() if p.strip() and not p.strip().startswith('#')]
    patterns += ['**/*' + TMP_SUFFIX]
    dry = env('DRY_RUN') == '1'
    if not os.path.isdir(root):
        log(f'::error::{root} not found')
        return 1

    local = local_records(root, patterns)
    local_by = {r['name']: r for r in local}
    server = Server()
    log(f'Signing in to {server.host} as {server.user} ({"FTPS" if server.secure else "FTP"}), folder {server.root}')
    try:
        state = server.read_state()
    except Exception as e:
        log(f'::error title=Could not read the server state::{e}')
        server.close()
        return 1
    if state is None:
        log(f'No {STATE_NAME} on the server yet: everything is uploaded once.')
        known = {}
    else:
        when = time.strftime('%Y-%m-%d %H:%M UTC', time.gmtime(int(state.get('generatedTime', 0)) / 1000))
        log(f'The server was last updated {when}.')
        known = {r['name']: r for r in state['data'] if isinstance(r, dict) and 'name' in r and not excluded(r['name'], r.get('type') == 'folder', patterns)}

    folders = [r for r in local if r['type'] == 'folder' and r['name'] not in known]
    uploads = [r for r in local if r['type'] == 'file' and (r['name'] not in known or known[r['name']].get('hash') != r['hash'])]
    removed = [r for n, r in known.items() if n not in local_by]
    # New files first (nothing uses them yet), then changed ones; within each, the order on disk.
    uploads.sort(key=lambda r: (r['name'] in known, r['name']))
    total = sum(r['size'] for r in uploads)
    log(f'{len(uploads)} file(s) to upload ({total / 1024:.0f} kB), {len(folders)} folder(s) to create, {len(removed)} item(s) to remove.')
    for r in uploads:
        log(f'  {"replace" if r["name"] in known else "new    "} {r["name"]}')
    for r in removed:
        log(f'  remove  {r["name"]}')
    if dry:
        return 0

    # The state the server is in right now; saved as we go.
    current = dict(known)

    def save(final=False):
        records = sorted(current.values(), key=lambda r: r['name'])
        data = json.dumps(state_doc(records), indent=4).encode('utf-8')
        server.put(STATE_NAME, data, len(data))
        if final:
            log(f'Saved {STATE_NAME} ({len(records)} items).')

    started = time.time()
    try:
        for r in folders:
            server.mkdir(r['name'])
            current[r['name']] = {'type': 'folder', 'name': r['name']}
        for i, r in enumerate(uploads, 1):
            log(f'[{i}/{len(uploads)}] {r["name"]}')
            server.put(r['name'], os.path.join(root, r['name']), r['size'])
            current[r['name']] = r
            if i % SAVE_EVERY == 0:
                save()
        for r in sorted(removed, key=lambda r: (r.get('type') == 'folder', r['name']), reverse=True):
            if r.get('type') == 'folder':
                server.delete(r['name'], folder=True)
            else:
                server.delete(r['name'])
            current.pop(r['name'], None)
        # Records for unchanged local items keep the local view (sizes, hashes).
        for name, r in local_by.items():
            if name in current:
                current[name] = r
        save(final=True)
    except Exception as e:
        log(f'::error title=Upload stopped::{e}')
        try:
            save()
            log('Progress saved: the next run continues from here.')
        except Exception as e2:
            log(f'Could not save progress ({e2}); the next run checks everything again.')
        server.close()
        return 1
    server.close()
    log(f'Done in {time.time() - started:.0f}s.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
