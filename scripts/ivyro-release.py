#!/usr/bin/env python3
"""Code-only, manual university26 SFTP releases. See scripts/ivyro-deploy.md."""
import argparse
import hashlib
import os
import re
import ssl
import subprocess
import sys
import tempfile
import urllib.error
import urllib.request
import xml.etree.ElementTree as ET
from pathlib import Path, PurePosixPath

ROOT = Path(__file__).resolve().parents[1]
REPO = "moondesignstudio73-lgtm/International-Cyber-University"
TARGET = "university26"
ORIGIN = "https://university26.ivyro.net"
GENERATED = (
    "public/index.html", "public/apply/index.html", "public/style.css",
    "public/members.css", "public/app.js", "app/admin-template.html",
    "public/site-effects.css", "public/site-effects.js", "app/site-chrome.php",
    "public/poster-flip.css", "public/poster-flip.js",
)
CODE = (
    "public/.htaccess", "public/robots.txt", "public/runtime-loader.php", "public/admin/index.php",
    "public/api/index.php", "public/media/index.php", "public/member/index.php",
    "public/oauth/index.php", "public/officers/index.php", "public/officers/officers.css",
    "public/school-notices/index.php", "app/bootstrap.php", "app/guarded-layout.php", "app/repository.php",
    "app/applications.php", "app/members.php", "app/member-view.php",
    "app/social-oauth.php", "app/school-notices.php",
)
LOGO = "public/gjcu-logo.png"
CURSOR = "public/site-cursor.svg"
POSTER_ALT = "public/poster-alternate.svg"
POSTER_DISPLAY = (POSTER_ALT, "public/poster-flip.css", "public/poster-flip.js")
BUNDLE = CODE + GENERATED + (LOGO, CURSOR, POSTER_ALT)
SAFE_PATH = re.compile(r"/(?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_.-]+")
HOST = re.compile(r"(?=.{1,253}$)[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+")
SHA = re.compile(r"[0-9a-f]{40}")
JAIL = re.compile(r"[a-z0-9-]+")
KEYTYPES = re.compile(r"(?:ssh-ed25519|ecdsa-sha2-nistp(?:256|384|521)|ssh-rsa)")
PROD_BASE = ".icu26-deployment-"
PHPSIG = re.compile(rb"<\?php\s")
SECRET_TAGS = (b"-----BEGIN OPENSSH PRIVATE KEY-----", b"-----BEGIN RSA PRIVATE KEY-----", b"sqlite format 3\x00")


class DeploymentError(Exception):
    pass


def guard(condition, msg):
    if not condition:
        raise DeploymentError(msg)


def safe_abs(path):
    return bool(SAFE_PATH.fullmatch(path)) and all(p not in (".", "..") for p in path.split("/")[1:])

def child_env():
    return {k: v for k, v in os.environ.items() if k not in {"IVYRO_SFTP_KEY", "IVYRO_SFTP_KNOWN_HOSTS", "SSH_AUTH_SOCK"}}


def read_source(relative):
    source = ROOT / "ivy" / relative
    if relative == LOGO:
        source = ROOT / "assets" / "gjcu-logo.png"
    if relative == CURSOR:
        source = ROOT / "assets" / "site-cursor.svg"
    if relative == POSTER_ALT:
        source = ROOT / "assets" / "poster-alternate.svg"
    guard(not source.is_symlink() and source.is_file() and source.resolve().is_relative_to(ROOT), f"Missing or unsafe code path: {relative}")
    return source.read_bytes()


def validate_poster_alt(data):
    """Accept only the reviewed static 900x1200 alternate poster format."""
    guard(0 < len(data) <= 65536, "Alternate poster SVG size invalid")
    lower = data.lower()
    guard(b"<!doctype" not in lower and b"<!entity" not in lower and b"<?" not in lower,
          "Alternate poster SVG declarations are not permitted")
    try:
        image = ET.fromstring(data.decode("utf-8"))
    except (UnicodeDecodeError, ET.ParseError) as exc:
        raise DeploymentError("Alternate poster must be UTF-8 SVG") from exc
    namespace = "{http://www.w3.org/2000/svg}"
    allowed = {namespace + tag for tag in ("svg", "title", "desc", "rect", "g", "text", "path", "circle")}
    guard(image.tag == namespace + "svg" and image.get("width") == "900" and image.get("height") == "1200"
          and image.get("viewBox") == "0 0 900 1200", "Expected alternate poster dimensions 900x1200")
    for element in image.iter():
        guard(element.tag in allowed, "Alternate poster must contain static drawing elements only")
        for attribute, value in element.attrib.items():
            name = attribute.rsplit("}", 1)[-1].lower()
            guard(not name.startswith("on") and name not in {"href", "src", "style"},
                  "Alternate poster active or external attributes are not permitted")
            guard(not re.search(r"url\s*\(|@import|javascript:", value, re.I),
                  "Alternate poster external resources are not permitted")


def build(out):
    subprocess.run(["node", str(ROOT / "scripts" / "ivyro-render.mjs"), str(out)], cwd=ROOT, check=True, timeout=45, env=child_env())
    for relative in CODE + (LOGO, CURSOR, POSTER_ALT):
        tmp = out / relative
        tmp.parent.mkdir(parents=True, exist_ok=True)
        tmp.write_bytes(read_source(relative))
    guard({p.relative_to(out).as_posix() for p in out.rglob("*") if p.is_file()} == set(BUNDLE), "Unexpected bundle content")
    for relative in BUNDLE:
        p = out / relative
        data = p.read_bytes()
        guard(0 < len(data) < 524288, f"Bundle size invalid: {relative}")
        guard(not any(x in data.lower() for x in (s.lower() for s in SECRET_TAGS)), f"Secret-like content at {relative}")
        if relative.endswith(".php"):
            guard(bool(PHPSIG.match(data)), "PHP source expected")
            subprocess.run(["php", "-l", str(p)], stdout=subprocess.DEVNULL, check=True, timeout=7, env=child_env())
        if relative == LOGO:
            guard(data.startswith(b"\x89PNG\r\n\x1a\n"), "Official logo must be the stock PNG")
        if relative == CURSOR:
            guard(data.startswith(b'<svg ') and b'<script' not in data and b'href=' not in data and len(data) < 2048, "Static cursor SVG expected")
        if relative == POSTER_ALT:
            validate_poster_alt(data)
    for relative in ("public/app.js", "public/poster-flip.js"):
        subprocess.run(["node", "--check", str(out / relative)], check=True, timeout=7, env=child_env())
    guard(b"__ICU_ADMIN_CSRF__" in (out / "app/admin-template.html").read_bytes(), "Missing admin CSRF marker")
    for p in BUNDLE:
        guard(("poster" not in p or p in POSTER_DISPLAY) and "schema" not in p and "private" not in p and p.split("/")[0] in ("public", "app"), "Content not allowed on this release")
    guard("public/poster.webp" not in BUNDLE, "Original poster must remain host-managed")
    print(f"Verified {len(BUNDLE)} code/static-display files; no original poster, private config, database SQL or member records.")


def confirmed(environment):
    guard(environment.get("GITHUB_ACTIONS") == "true", "Publishing is only permitted in the protected GitHub job.")
    guard(environment.get("GITHUB_REPOSITORY") == REPO and environment.get("GITHUB_REF") == "refs/heads/main", "Wrong repository or branch.")
    guard(environment.get("CONFIRM_TARGET") == TARGET, "Exact target university26 was not confirmed.")
    web = environment.get("IVYRO_WEBROOT", "")
    guard(safe_abs(web) and web == environment.get("CONFIRMED_WEBROOT"), "Confirm the exact absolute SFTP webroot.")
    guard(PurePosixPath(web).name not in {"app", "private", "schema", "admin", "members"}, "Refusing a private webroot.")
    guard(environment.get("IVYRO_DB_READY") == "university26-dedicated-schema-ready", "Separate university26 database not confirmed.")
    host = environment.get("IVYRO_SFTP_HOST", "")
    guard(bool(HOST.fullmatch(host)), "Verified SFTP host missing or invalid.")
    port = environment.get("IVYRO_SFTP_PORT") or "22"
    guard(port.isascii() and port.isdecimal() and 0 < int(port) < 65536, "Verified SFTP port invalid.")
    port = int(port)
    line = environment.get("IVYRO_SFTP_KNOWN_HOSTS", "").strip().split()
    expect = host if port == 22 else f"[{host}]:{port}"
    guard(len(line) == 3 and line[0] == expect and bool(KEYTYPES.fullmatch(line[1])) and bool(re.fullmatch(r"[A-Za-z0-9+/]{20,1500}={0,2}", line[2])),
          "Supply exactly one independently verified known_hosts entry matching this host and port.")
    key = environment.get("IVYRO_SFTP_KEY", "").strip()
    guard(100 < len(key) < 20000 and re.fullmatch(r"-----BEGIN (?:OPENSSH|RSA|EC) PRIVATE KEY-----[\s\S]+?-----END (?:OPENSSH|RSA|EC) PRIVATE KEY-----", key), "Dedicated SFTP key missing or invalid.")
    sha = environment.get("GITHUB_SHA", "")
    run = environment.get("GITHUB_RUN_ID", "")
    attempt = environment.get("GITHUB_RUN_ATTEMPT", "")
    guard(bool(SHA.fullmatch(sha)) and run.isascii() and run.isdecimal() and attempt.isascii() and attempt.isdecimal(), "Invalid release identifier.")
    release = f"{run}-{attempt}-{sha[:10]}"
    guard(bool(JAIL.fullmatch(release)), "Invalid release identifier.")
    return web, host, port, " ".join(line) + "\n", key + "\n", release


def join(parent, name):
    return f"{parent.rstrip('/')}/{name}"


class Sftp:
    def __init__(self, host, port, known_path, key_path):
        self.argv = [
            "sftp", "-F", "/dev/null", "-b", "-", "-P", str(port), "-i", str(key_path),
            "-o", "StrictHostKeyChecking=yes", "-o", f"UserKnownHostsFile={known_path}", "-o", "GlobalKnownHostsFile=/dev/null",
            "-o", "BatchMode=yes", "-o", "IdentitiesOnly=yes", "-o", "PasswordAuthentication=no", "-o", "UpdateHostKeys=no",
            "-o", "KbdInteractiveAuthentication=no", "-o", "ConnectTimeout=8", "-o", "ConnectionAttempts=1",
            f"{TARGET}@{host}",
        ]

    def do(self, commands, missing_ok=False):
        result = subprocess.run(self.argv, input="\n".join(commands) + "\n", encoding="utf-8", errors="replace",
                                stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=70, env={**child_env(), "LC_ALL": "C"})
        if result.returncode:
            error = result.stderr.lower()
            if missing_ok and "permission denied" not in error and ("no such file" in error or " not found" in error):
                return None
            # SFTP output is deliberately not printed; runner logs do not receive
            # host diagnostics, credentials, filenames from listings or remote data.
            raise DeploymentError("SFTP command failed; check the protected host settings or recovery instructions.")
        return result.stdout

    def canonical(self, d):
        out = self.do([f"cd {d}", "pwd"])
        guard(f"Remote working directory: {d}" in out.splitlines(), "SFTP canonical path mismatch; refusing deployment.")

    def directory(self, d):
        out = self.do([f"cd {d}", "pwd"], missing_ok=True)
        if out is None:
            self.do([f"mkdir {d}"])
        self.canonical(d)

    def file_info(self, p):
        out = self.do([f"ls -ln {p}"], missing_ok=True)
        if out is None:
            return None
        matches = [line.split() for line in out.splitlines() if re.match(r"^[-dlbcs][a-z-]{9}(?:\+)?\s", line)]
        guard(len(matches) == 1 and matches[0][0][0] == "-" and len(matches[0]) >= 5, "Expected regular remote code file; refusing symlinks or directories.")
        return int(matches[0][4])

    def move(self, a, b):
        guard(self.file_info(b) is None, "Refusing to overwrite a file during SFTP promotion.")
        self.do([f"rename {a} {b}"])


def private_dirs(web, release):
    parent = str(PurePosixPath(web).parent)
    app = join(parent, "app")
    private = join(parent, PROD_BASE + release)
    guard(web != app and web != private, "Private directory overlaps public webroot.")
    return parent, app, private


def target_map(web, app, path):
    kind, filename = path.split("/", 1)
    return join(web if kind == "public" else app, filename)


def rollback(sftp, journal):
    failed = False
    for public, stage, pre, post, old in reversed(journal):
        try:
            has_original = sftp.file_info(pre) is not None
            has_staged = sftp.file_info(stage) is not None
            has_target = sftp.file_info(public) is not None
            if old and not has_original:
                # Backup never moved. Treat any other state as ambiguous and leave files in place.
                guard(has_staged and has_target, "Unconfirmed remote file state.")
                continue
            if has_target:
                guard(not has_staged, "Unconfirmed remote file state.")
                sftp.move(public, post)
            if has_original:
                sftp.move(pre, public)
        except (DeploymentError, subprocess.SubprocessError, OSError, ValueError):
            failed = True
    return not failed


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, *args):
        return None


def smoke(out):
    opener = urllib.request.build_opener(NoRedirect(), urllib.request.HTTPSHandler(context=ssl.create_default_context()))
    for url, expected in [
        ("/", out / "public/index.html"), ("/apply/", out / "public/apply/index.html"), ("/app.js", out / "public/app.js"),
        ("/api/posts?type=notice", "application/json"), ("/poster.webp", "image/webp"),
        ("/member/signup", "text/html"), ("/admin", "text/html"),
    ]:
        req = urllib.request.Request(ORIGIN + url, headers={"Accept-Encoding": "identity", "User-Agent": "ICU26-release-smoke/1"})
        try:
            with opener.open(req, timeout=8) as r:
                guard(r.status == 200 and r.geturl().startswith(ORIGIN + "/"), "Live HTTPS route is not ready.")
                if isinstance(expected, Path):
                    artifact = expected.read_bytes()
                    guard(hashlib.sha256(r.read(len(artifact)+1)).digest() == hashlib.sha256(artifact).digest(), "Production route did not serve the uploaded release.")
                else:
                    guard(r.headers.get_content_type() == expected, "Live API/asset returned unexpected content type.")
        except (OSError, urllib.error.URLError) as exc:
            raise DeploymentError("Live HTTPS smoke check failed.") from exc


def promote(sftp, planned, evaluate):
    journal = []
    try:
        for target, stage, backup, quarantined, had_old in planned:
            journal.append((target, stage, backup, quarantined, had_old))
            if had_old:
                sftp.move(target, backup)
            sftp.move(stage, target)
        evaluate()
    except (DeploymentError, subprocess.SubprocessError, OSError, ValueError) as e:
        if not rollback(sftp, journal):
            raise DeploymentError("Release failed and rollback was incomplete. Stop and inspect the preserved backup directory.") from e
        raise DeploymentError("Release verification failed. Previous files were restored where changes were confirmed.") from e


def write_secret(p, data):
    fd = os.open(p, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    with os.fdopen(fd, "w", encoding="utf-8") as fp:
        fp.write(data)


def deliver(out, runtime, cfg):
    web, host, port, known, key, release = cfg
    known_path, key_path = runtime / "known_hosts", runtime / "transport_key"
    write_secret(known_path, known)
    write_secret(key_path, key)
    sftp = Sftp(host, port, known_path, key_path)
    parent, app, backup = private_dirs(web, release)
    sftp.canonical(web)
    sftp.canonical(parent)
    marker = join(parent, ".icu26-deployment-target")
    want = f"{TARGET}\n{web}\n".encode()
    guard(sftp.file_info(marker) == len(want), "Install the private deployment target marker outside the webroot first.")
    sftp.do([f"get {marker} {runtime / 'scope-marker'}"])
    guard((runtime / "scope-marker").read_bytes() == want, "Remote target marker disagrees with the confirmed account/path.")
    guard(sftp.file_info(join(parent, "config.private.php")) not in (None, 0), "Host-side private config is missing.")
    guard(sftp.file_info(join(web, "poster.webp")) not in (None, 0), "Place the authorized public poster on the server separately before promotion.")
    sftp.directory(app)
    sftp.do([f"mkdir {backup}", f"chmod 700 {backup}"])
    sftp.canonical(backup)
    print(f"Remote backups and temporary copies reside outside the webroot under {PROD_BASE}{release}.")
    branches = ("staged", "previous", "quarantine")
    directories = {join(backup, b) for b in branches}
    for relative in BUNDLE:
        target, _, _ = target_map(web, app, relative).rpartition("/")
        if target not in (app, web):
            sftp.directory(target)
        for b in branches:
            tree = PurePosixPath(relative).parent
            while str(tree) != ".":
                directories.add(join(join(backup, b), str(tree)))
                tree = tree.parent
    sftp.do([f"mkdir {d}" for d in sorted(directories, key=lambda p: (p.count("/"), p))])
    sftp.do([f"put {out / relative} {join(join(backup,'staged'),relative)}" for relative in BUNDLE])
    planned = []
    for relative in BUNDLE:
        dest = target_map(web, app, relative)
        planned.append((dest, join(join(backup, "staged"), relative), join(join(backup, "previous"), relative),
                        join(join(backup, "quarantine"), relative), sftp.file_info(dest) is not None))
    # Update private modules first. Public entry points and rewrite rules are installed last.
    planned.sort(key=lambda f: (0 if f[0].startswith(app + "/") else 2 if f[0].endswith("/.htaccess") else 1, f[0]))
    promote(sftp, planned, lambda: smoke(out))
    print("Deployed and checked exact university26 HTTPS home, application page, app script, public API and host-only poster.")


def self_check():
    sample = b'<svg xmlns="http://www.w3.org/2000/svg" width="900" height="1200" viewBox="0 0 900 1200"><title>Fixture</title><rect width="900" height="1200" fill="#141414"/></svg>'
    validate_poster_alt(sample)
    for unsafe in (
        sample.replace(b"</svg>", b"<script/></svg>"),
        sample.replace(b"<rect ", b'<rect onload="run()" '),
        sample.replace(b"<rect ", b'<rect href="https://foreign.example/image.svg" '),
        sample.replace(b'fill="#141414"', b'fill="url(https://foreign.example/image.svg)"'),
        sample.replace(b'width="900"', b'width="9000"', 1),
        b'<!DOCTYPE svg [<!ENTITY external SYSTEM "https://foreign.example/data">]>' + sample,
        b" " * 65537,
    ):
        try:
            validate_poster_alt(unsafe)
        except DeploymentError:
            continue
        raise DeploymentError("Alternate poster guard accepted unsafe fixture")
    class Model:
        def __init__(self):
            self.files = {"/www/index": b"old", "/private/in": b"fresh"}
        def file_info(self, p):
            return len(self.files[p]) if p in self.files else None
        def move(self, a, b):
            guard(a in self.files and b not in self.files, "Model rejected overwrite")
            self.files[b] = self.files.pop(a)
    m = Model()
    operations = [("/www/index", "/private/in", "/private/old", "/private/q", True)]
    failed = False
    try:
        promote(m, operations, lambda: guard(False, "Smoke failure"))
    except DeploymentError:
        failed = True
    guard(failed and m.files.get("/www/index") == b"old" and m.files.get("/private/q") == b"fresh", "Rollback guard failed.")
    class Interrupted(Model):
        def move(self, a, b):
            super().move(a,b)
            if b == "/private/old":
                raise DeploymentError("Model disconnected after saving backup")
    m = Interrupted()
    try:
        promote(m, operations, lambda: None)
        guard(False, "Expected the model to disconnect")
    except DeploymentError:
        guard(m.files.get("/www/index") == b"old" and m.files.get("/private/in") == b"fresh", "Interrupted backup was not reconciled.")
    guard(not safe_abs("/www/../elsewhere") and not safe_abs("/www\nput invalid"), "Path validation failed.")
    guard(private_dirs("/www", "1-1-0123456789")[1] == "/app", "Private layout guard failed.")


def main():
    p = argparse.ArgumentParser()
    p.add_argument("mode", choices=("verify", "deploy"))
    mode = p.parse_args().mode
    cfg = confirmed(os.environ) if mode == "deploy" else None
    with tempfile.TemporaryDirectory(prefix="icu26-release-") as temp:
        runtime = Path(temp)
        out = runtime / "bundle"
        out.mkdir()
        self_check()
        build(out)
        if cfg:
            deliver(out, runtime, cfg)
        else:
            print("Verify-only. No credentials, SFTP connection, production file changes or database changes.")


if __name__ == "__main__":
    try:
        main()
    except (DeploymentError, subprocess.SubprocessError, OSError, ValueError) as exc:
        err = str(exc) if isinstance(exc, DeploymentError) else "Local validation or transport command failed."
        print(f"Ivyro release stopped: {err}", file=sys.stderr)
        sys.exit(1)
