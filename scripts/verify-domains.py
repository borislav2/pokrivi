#!/usr/bin/env python3
"""Black-box redirect / canonical / sitemap verification for pokrivi-burgas.eu.

Runs the 8 host x scheme combinations (and aliases) against a live Apache.
Works against production (default) or a local test server:

  python3 scripts/verify-domains.py                        # production (DNS as-is)
  python3 scripts/verify-domains.py --http-port 8080 --https-port 8443 --ip 127.0.0.1

Read-only: only GET/HEAD (and one POST to a non-existent-token form endpoint that is
expected NOT to redirect). Exit code 1 if any check fails.
"""
import argparse, json, re, subprocess, sys

CANON = "https://pokrivi-burgas.eu"
HOSTS = ["pokrivi-burgas.eu", "www.pokrivi-burgas.eu", "pokrivi.online", "www.pokrivi.online"]
SERVICES = ["smyana-na-keremidi", "verandi-i-navesi", "izgrajdane-na-konstrukcii",
            "izolacia-i-hidroizolacia", "metalni-pokrivi", "besedki", "smiana-na-uluci"]
PAGES = ["/", "/uslugi", "/galeria", "/about", "/contact"] + [f"/uslugi/{s}" for s in SERVICES]

ap = argparse.ArgumentParser()
ap.add_argument("--ip", help="connect to this IP for every host (like --resolve)")
ap.add_argument("--http-port", default="80")
ap.add_argument("--https-port", default="443")
ap.add_argument("--insecure", action="store_true", help="accept self-signed certificates (local test only)")
args = ap.parse_args()

fails, checks = [], 0


def curl(method, scheme, host, path, extra=()):
    port = args.http_port if scheme == "http" else args.https_port
    cmd = ["curl", "-sS", "-m", "25", "-o", "/tmp/_vd_body", "-D", "-", "-X", method]
    if method == "HEAD":
        cmd = ["curl", "-sS", "-m", "25", "-I", "-o", "/tmp/_vd_body", "-D", "-"]
    if args.insecure:
        cmd.append("-k")
    if args.ip:
        # local test server: bypass any HTTP(S) proxy and pin the host to the given IP
        cmd += ["--noproxy", "*", "--resolve", f"{host}:{port}:{args.ip}"]
    real = f"{scheme}://{host}" + (f":{port}" if (scheme, port) not in (("http", "80"), ("https", "443")) else "") + path
    url = f"{scheme}://{host}{path}"  # what we report (without the local test port)
    out = subprocess.run(cmd + list(extra) + [real], capture_output=True, text=True).stdout
    status = int(re.search(r"HTTP/\S+ (\d+)", out).group(1)) if "HTTP/" in out else 0
    m = re.search(r"(?im)^location:\s*(\S+)", out)
    return status, (m.group(1) if m else None), url


def follow(scheme, host, path, method="GET"):
    """Follow redirects manually; return (hops, final_status, final_url, chain)."""
    chain = []
    status, loc, url = curl(method, scheme, host, path)
    while status in (301, 302, 307, 308) and len(chain) < 6:
        chain.append((status, url, loc))
        m = re.match(r"(https?)://([^/:]+)(?::\d+)?(/.*)?$", loc)
        if not m:
            return len(chain), status, loc, chain
        status, loc, url = curl(method, m.group(1), m.group(2), m.group(3) or "/")
    return len(chain), status, url, chain


def check(name, ok, detail=""):
    global checks
    checks += 1
    if not ok:
        fails.append(f"{name}: {detail}")
    print(("PASS " if ok else "FAIL ") + name + ("" if ok else f"  -> {detail}"))


# 1) all eight combinations: homepage + every page
for host in HOSTS:
    for scheme in ("http", "https"):
        for path in PAGES:
            is_canon = host == "pokrivi-burgas.eu" and scheme == "https"
            hops, status, final, chain = follow(scheme, host, path)
            want_final = CANON + path
            if path == "/":
                want_final = CANON + "/"
            name = f"{scheme}://{host}{path}"
            if is_canon:
                check(name + " serves 200 directly", hops == 0 and status == 200, f"hops={hops} status={status}")
            else:
                check(name + " -> canonical in 1 hop", hops == 1 and status == 200 and final == want_final,
                      f"hops={hops} status={status} final={final} chain={chain}")
                check(name + " first hop is 301", bool(chain) and chain[0][0] == 301, str(chain))

# 2) query string preserved
for scheme, host in [("http", "pokrivi.online"), ("https", "www.pokrivi-burgas.eu"), ("http", "pokrivi-burgas.eu")]:
    status, loc, _ = curl("GET", scheme, host, "/uslugi/besedki?utm_source=fb&x=1")
    check(f"query kept {scheme}://{host}", status == 301 and loc == CANON + "/uslugi/besedki?utm_source=fb&x=1", f"{status} {loc}")

# 3) aliases / historical paths, on every host (one hop, no chain)
ALIASES = {"/za-nas": "/about", "/kontakti": "/contact", "/za-nas/": "/about",
           "/index.php": "/", "/index.php/": "/", "/index.php/uslugi": "/uslugi",
           "/index.php/uslugi/besedki": "/uslugi/besedki",
           "/uslugi/iglyazhdane-na-konstrukcii": "/uslugi/izgrajdane-na-konstrukcii"}
for host in HOSTS:
    for scheme in ("http", "https"):
        for src, dst in ALIASES.items():
            hops, status, final, chain = follow(scheme, host, src)
            check(f"{scheme}://{host}{src} -> {dst}", hops == 1 and status == 200 and final == CANON + dst,
                  f"hops={hops} status={status} final={final} chain={chain}")
status, loc, _ = curl("GET", "https", "pokrivi-burgas.eu", "/index.php/uslugi?a=1")
check("index.php path keeps query", status == 301 and loc == CANON + "/uslugi?a=1", f"{status} {loc}")
status, loc, _ = curl("GET", "https", "pokrivi-burgas.eu", "/kontakti?utm_source=x")
check("alias keeps query", status == 301 and loc == CANON + "/contact?utm_source=x", f"{status} {loc}")

# 4) HEAD behaves like GET
status, loc, _ = curl("HEAD", "http", "pokrivi.online", "/about")
check("HEAD redirects", status == 301 and loc == CANON + "/about", f"{status} {loc}")

# 5) genuine 404s stay 404 (no redirect to home) on the canonical host
for p in ["/nesushtestvuva", "/uslugi/nqma-takava", "/Uslugi"]:
    status, loc, _ = curl("GET", "https", "pokrivi-burgas.eu", p)
    check(f"404 kept {p}", status == 404 and loc is None, f"{status} {loc}")
hops, status, final, _ = follow("http", "pokrivi.online", "/nesushtestvuva")
check("old host missing page: 1 hop then real 404", hops == 1 and status == 404 and final == CANON + "/nesushtestvuva", f"{hops} {status} {final}")

# 6) POST is not turned into a redirect
status, loc, _ = curl("POST", "https", "pokrivi.online", "/zapitvane", extra=("-d", "x=1"))
check("POST not redirected (old host)", status not in (301, 307, 308), f"{status} {loc}")

# 7) canonical consistency, sitemap, robots, JSON-LD on the canonical host
for path in PAGES:
    _, _, url = curl("GET", "https", "pokrivi-burgas.eu", path)
    body = open("/tmp/_vd_body", encoding="utf8", errors="replace").read()
    want = CANON + path
    can = re.search(r'rel="canonical" href="([^"]+)"', body)
    ogu = re.search(r'property="og:url" content="([^"]+)"', body)
    check(f"canonical {path}", bool(can) and can.group(1) == want, str(can and can.group(1)))
    check(f"og:url {path}", bool(ogu) and ogu.group(1) == want, str(ogu and ogu.group(1)))
    blocks = re.findall(r'<script type="application/ld\+json">(.*?)</script>', body, re.S)
    try:
        doc = json.loads(blocks[0])
        ok = doc.get("@context") == "https://schema.org" and "RoofingContractor" in [g["@type"] for g in doc["@graph"]]
    except Exception as e:  # noqa
        ok = False
    check(f"JSON-LD valid {path}", ok)
    check(f"no foreign host in {path}", "pokrivi.online" not in body)

curl("GET", "https", "pokrivi-burgas.eu", "/sitemap.xml")
sm = open("/tmp/_vd_body", encoding="utf8").read()
locs = re.findall(r"<loc>([^<]+)</loc>", sm)
check("sitemap has exactly the 12 canonical URLs", sorted(locs) == sorted(CANON + p for p in PAGES), str(locs))
check("sitemap has no lastmod/alias/obsolete", not re.search(r"lastmod|za-nas|kontakti|iglyazhdane|pokrivi\.online", sm))
curl("GET", "https", "pokrivi-burgas.eu", "/robots.txt")
rb = open("/tmp/_vd_body", encoding="utf8").read()
check("robots declares canonical sitemap, blocks nothing", f"Sitemap: {CANON}/sitemap.xml" in rb and "Disallow" not in rb, rb)

print(f"\n{checks - len(fails)}/{checks} checks passed")
for f in fails:
    print("FAILED:", f)
sys.exit(1 if fails else 0)
