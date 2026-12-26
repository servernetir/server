"""Read the fixed public graph and check HTML on ServerNet. No form submissions."""
import argparse
import collections
import csv
import json
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser
from pathlib import Path
import time
from urllib.parse import urljoin

import requests

HOME = 'https://servernet.cloud'
LANGS = ('fa', 'en', 'tr', 'az', 'ar', 'fr', 'ru')
EXTRA = ('/status', '/sla')


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.lang = ''
        self.h1 = self.block = self.heading = 0
        self.canon, self.alts, self.ld = [], {}, []
        self.edges, self.links = [], set()
        self.schema = None
        self.inside = self.capture = self.noindex = self.main = False

    def handle_starttag(self, name, attrs):
        a = dict(attrs)
        if name == 'html':
            self.lang = a.get('lang')
        if name == 'h1':
            self.h1 += 1
        if name == 'link' and a.get('rel') == 'canonical':
            self.canon.append(a.get('href'))
        if name == 'link' and a.get('hreflang'):
            self.alts[a['hreflang']] = a.get('href')
        if name == 'meta' and a.get('name') in ('robots', 'googlebot') and 'noindex' in a.get('content', '').lower():
            self.noindex = True
        if name == 'main':
            self.main = True
        if name == 'section' and a.get('aria-labelledby') == 'tool-next-step-title':
            self.inside = True
            self.block += 1
        if name == 'h2' and a.get('id') == 'tool-next-step-title' and self.inside:
            self.heading += 1
        if name == 'a' and 'href' in a:
            url = urljoin(HOME, a['href'])
            if self.main:
                self.links.add(url)
            if self.inside:
                self.edges.append([url, a.get('data-tool-product'), ''])
                self.capture = True
        if name == 'script' and a.get('type') == 'application/ld+json':
            self.schema = ''

    def handle_data(self, value):
        if self.capture:
            self.edges[-1][2] += value
        if self.schema is not None:
            self.schema += value

    def handle_endtag(self, name):
        if name == 'a':
            self.capture = False
        if name == 'main':
            self.main = False
        if name == 'section':
            self.inside = False
        if name == 'script' and self.schema is not None:
            self.ld.append(json.loads(self.schema))
            self.schema = None


def local(lang, path):
    return HOME + ('' if lang == 'fa' else '/' + lang) + path


def check(url):
    for attempt in range(3):
        try:
            response = requests.get(url, timeout=14, allow_redirects=False)
            if response.status_code in (429, 503):
                time.sleep(5)
                continue
            if response.status_code != 200:
                return None, ['http-' + str(response.status_code)]
            page = Page()
            page.feed(response.content.decode('utf-8'))
            lang = url[len(HOME):].split('/')[1]
            lang = lang if lang in LANGS else 'fa'
            route = url[len(local(lang, '')):]
            issues = []
            if page.lang != lang:
                issues.append('language')
            if page.canon != [url]:
                issues.append('canonical')
            if page.noindex or 'noindex' in response.headers.get('x-robots-tag', '').lower():
                issues.append('noindex')
            if any(page.alts.get(code) != local(code, route) for code in LANGS) or 'x-default' not in page.alts:
                issues.append('alternates')
            if page.h1 != 1 or not page.ld:
                issues.append('structure')
            return page, issues
        except (requests.RequestException, ValueError):
            time.sleep(1 + attempt)
    return None, ['unavailable']


def run():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--before', action='store_true')
    args = parser.parse_args()
    graph = collections.defaultdict(list)
    targets = set()
    with Path(__file__).with_name('graph.tsv').open(encoding='utf-8') as stream:
        for row in csv.DictReader(stream, delimiter='\t'):
            source, dest, lang = row['source_url'], row['destination_url'], row['locale']
            if lang not in LANGS or any(not x.startswith(local(lang, '/')) or '?' in x or '#' in x for x in (source, dest)):
                raise ValueError('unexpected scope')
            family = row['product_family'] if row['link_type'] == 'product' else None
            graph[source].append([dest, family, row['anchor']])
            targets.add(dest)
    if len(graph) != 112 or len(targets) != 98 or sum(map(len, graph.values())) != 217:
        raise ValueError('incomplete graph')
    extra = {local(code, path) for code in LANGS for path in EXTRA}
    urls = sorted(set(graph) | targets | extra)
    coverage, linked, errors = set(), set(), 0
    with ThreadPoolExecutor(3) as pool:
        for url, (page, issues) in zip(urls, pool.map(check, urls)):
            if page and url in graph:
                expected = graph[url]
                actual = [[dest, key, label.strip()] for dest, key, label in page.edges if dest not in extra]
                if page.block != 1 or page.heading != 1:
                    issues.append('landmark')
                if len({edge[0] for edge in actual}) != len(actual):
                    issues.append('duplicates')
                if not args.before and sorted(actual) != sorted(expected):
                    issues.append('edge-or-label')
                support = {local(page.lang, path) for path in EXTRA} if expected[0][1] else set()
                if not args.before and (len(page.edges) != len(expected) + len(support)
                                        or {edge[0] for edge in page.edges if edge[0] in extra} != support):
                    issues.append('utility-navigation')
                for edge in actual:
                    if edge[0] in {v[0] for v in expected}:
                        coverage.add((url, edge[0]))
                        linked.add(edge[0])
            if page and url in targets:
                print('main', url[len(HOME):], sorted(x[len(HOME):] for x in page.links.intersection(targets | set(graph)) if x != url), flush=True)
            if issues:
                errors += 1
                print('check', url[len(HOME):], issues, flush=True)
    print(json.dumps(dict(urls=len(urls), issues=errors, edges=len(coverage), destinations=len(linked))))
    return int(errors > 0)


if __name__ == '__main__':
    raise SystemExit(run())
