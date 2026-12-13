"""Read-only public checks for the December search release. Run against production with Python 3."""
import re, urllib.request as u, urllib.error as e, concurrent.futures as cf, html

class Direct(u.HTTPRedirectHandler):

    def redirect_request(self, *a):
        return None

def check(item):
    p, code, marker = item
    url = 'https://servernet.cloud' + p if p.startswith('/') else 'https://mail.servernet.cloud/' + p
    try:
        try:
            r = u.build_opener(Direct()).open(url, timeout=12)
        except e.HTTPError as ex:
            r = ex
        with r:
            h = r.read().decode('utf-8', 'replace') if code == 200 else ''
            location = r.headers.get('Location', '')
            ok = r.code == code and (location == 'https://servernet.cloud' + marker if code == 301 else marker in h)
            if ok and code == 200 and (marker not in ['noindex', '']):
                ok = 'rel="canonical" href="' + url + '"' in h and len(re.findall('<h1\\b', h)) == 1
            if p == '/vps/iran':
                ok = ok and 'data-vps-row data-unmetered' in h and ('/account/verify' in h) and ('data-monthly="' in h)
            if 'data-plan-summary' in h:
                summary = h.split('data-plan-summary>', 1)[1].split('</div>', 1)[0]
                prices = [int(n) for n in re.findall('data-monthly="(\\d+)"', h) if int(n) > 0]
                if prices:
                    first = re.findall('<tr data-vps-row [^>]*data-monthly="' + str(min(prices)) + '"[^>]*>(.*?)</tr>', h, re.S)
                    ok = ok and any((re.search('class="vpsc-price"><b>([^<]+)', row).group(1) in summary for row in first))
            print('OK' if ok else 'FAIL', p, r.code, location, html.unescape(' '.join(re.findall('<title>(.*?)</title>', h)))[:80] if not ok else '')
            return ok
    except Exception as x:
        print('ERROR', p, str(x))
        return False

cases = [
 ["/order/backup-2", 301, "/hosting/backup"],
 ["/order/download-1", 301, "/hosting/download"],
 ["/order/download-4", 301, "/hosting/download"],
 ["/hosting/backup", 200, "<h1"],
 ["/hosting/download", 200, "<h1"],
 ["identity-api", 301, "/identity-api"],
 ["developers/tunnel", 301, "/developers/tunnel"],
 ["developers/platform", 301, "/developers/platform"],
 ["/lookup/ping", 200, "/tools/speedtest"],
 ["/lookup/global-ping", 200, "/tools/speedtest"],
 ["/vps/uae", 200, "data-plan-summary"],
 ["/en/order/backup-2", 301, "/en/hosting/backup"],
 ["/en/order/download-1", 301, "/en/hosting/download"],
 ["/en/order/download-4", 301, "/en/hosting/download"],
 ["/en/hosting/backup", 200, "<h1"],
 ["/en/hosting/download", 200, "<h1"],
 ["en/identity-api", 301, "/en/identity-api"],
 ["en/developers/tunnel", 301, "/en/developers/tunnel"],
 ["en/developers/platform", 301, "/en/developers/platform"],
 ["/en/lookup/ping", 200, "/en/tools/speedtest"],
 ["/en/lookup/global-ping", 200, "/en/tools/speedtest"],
 ["/en/vps/uae", 200, "data-plan-summary"],
 ["/tr/order/backup-2", 301, "/tr/hosting/backup"],
 ["/tr/order/download-1", 301, "/tr/hosting/download"],
 ["/tr/order/download-4", 301, "/tr/hosting/download"],
 ["/tr/hosting/backup", 200, "<h1"],
 ["/tr/hosting/download", 200, "<h1"],
 ["tr/identity-api", 301, "/tr/identity-api"],
 ["tr/developers/tunnel", 301, "/tr/developers/tunnel"],
 ["tr/developers/platform", 301, "/tr/developers/platform"],
 ["/tr/lookup/ping", 200, "/tr/tools/speedtest"],
 ["/tr/lookup/global-ping", 200, "/tr/tools/speedtest"],
 ["/tr/vps/uae", 200, "data-plan-summary"],
 ["/en/vps/netherlands", 200, "noindex"],
 ["/en/vps/iran", 404, ""],
 ["/tr/vps/iran", 404, ""],
 ["/en/docs/transferring-data-between-servers", 200, "<h1"],
 ["/vps/hourly", 200, "hourly-calculator"],
 ["/en/vps/hourly", 200, "hourly-calculator"],
 ["/gpu", 200, "<h1"],
 ["/en/vps/uae", 200, "Dubai VPS Hosting in the UAE"],
 ["/en/cloud", 200, "Compare Locations and Prices"],
 ["/tr/cloud", 200, "Bulut VPS Fiyatları"],
 ["/lookup/ping", 200, "کدام تست پینگ"],
 ["/en/lookup/global-ping", 200, "Which ping test"],
 ["/tr/lookup/ping", 200, "Hangi ping"],
 ["/order/backup-3", 200, "noindex"],
 ["/order/unknown-retired-sku", 404, ""],
 ["/vps/iran", 200, "احراز هویت و خرید"],
 ["/tr/vps/germany", 200, "Listedeki en düşük aylık ücret"],
 ["/en/vps/germany", 200, "Lowest monthly rate currently listed"]
]

if __name__ == '__main__':
    with cf.ThreadPoolExecutor(3) as pool:
        passed = sum(pool.map(check, cases))
    print('verified', passed, len(cases))
    raise SystemExit(int(passed != len(cases)))
