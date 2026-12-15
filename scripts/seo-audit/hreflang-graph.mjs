/**
 * Offline ServerNet hreflang cluster acceptance (G12).
 * Input: JSON {sitemap_status,sitemap,clusters:[{name,expected:{locale:URL}}],
 * pages:[{url,status,lang,canonical,indexable,alternates:[{lang,url}]}],
 * excluded:[{url,status:404|410}]}.
 * Supply separately approved expected equivalents; never infer equivalence from
 * the observed tags. The sitemap array may be scoped to the tested URLs;
 * preserve duplicates. Observations must be direct anonymous HTTP responses,
 * canonical/head metadata and indexability derived from robots meta + headers.
 * This validator does not fetch URLs, verify translation, or prove Google indexing.
 * x-default is optional and, for this ServerNet policy, points to an equivalent
 * included in its explicit cluster. No production application changes.
 */
import {readFileSync} from "node:fs";
import {pathToFileURL} from "node:url";

function auditGraph(input) {
  const issues = [];
  const fail = (code, group = "", locale = "") => issues.push({code, group, locale});
  const record = v => v !== null && typeof v === "object" && !Array.isArray(v);
  const codes = new Set(["fa", "en", "tr", "ru", "az", "fr", "ar"]);
  const publicUrl = v => typeof v === "string" &&
    /^https:\/\/servernet\.cloud(?:\/[^?#]*)?(?:\?[^#]*)?$/.test(v) &&
    !/[\s\\\u0000-\u001f\u007f]/.test(v);
  if (!record(input) || !Array.isArray(input.clusters) || !Array.isArray(input.pages) ||
      !Array.isArray(input.sitemap) || !Array.isArray(input.excluded) || input.clusters.length === 0) {
    fail("INVALID_EVIDENCE");
    return {ok:false, issues, checked:0};
  }
  if (input.sitemap_status !== 200) fail("SITEMAP_UNAVAILABLE");
  const observations = new Map(), sitemap = new Map(), claimed = new Map(), names = new Set();
  for (const url of input.sitemap) {
    if (!publicUrl(url)) { fail("INVALID_SITEMAP_URL"); continue; }
    sitemap.set(url, (sitemap.get(url) || 0) + 1);
  }
  for (const page of input.pages) {
    if (!record(page) || !publicUrl(page.url)) { fail("INVALID_OBSERVATION"); continue; }
    if (observations.has(page.url)) { fail("DUPLICATE_OBSERVATION"); continue; }
    observations.set(page.url, page);
  }
  let checked = 0;
  for (const cluster of input.clusters) {
    if (!record(cluster) || typeof cluster.name !== "string" ||
        !/^[a-zA-Z0-9._-]{1,80}$/.test(cluster.name) || names.has(cluster.name) ||
        !record(cluster.expected)) { fail("INVALID_CLUSTER"); continue; }
    const group = cluster.name;
    names.add(group);
    const expected = new Map(Object.entries(cluster.expected));
    const real = [...expected].filter(([lang]) => codes.has(lang));
    if (!real.length || [...expected].some(([lang,url]) =>
      (!codes.has(lang) && lang !== "x-default") || !publicUrl(url)) ||
      new Set(real.map(([,url]) => url)).size !== real.length ||
      (expected.has("x-default") && !real.some(([,url]) => url === expected.get("x-default")))) {
      fail("INVALID_EXPECTED_MAP", group); continue;
    }
    for (const [locale,url] of real) {
      if (claimed.has(url)) fail("CLUSTER_URL_OVERLAP", group, locale);
      claimed.set(url, group);
      const n = sitemap.get(url) || 0;
      if (n !== 1) fail(n === 0 ? "SITEMAP_MISSING" : "SITEMAP_DUPLICATE", group, locale);
      const page = observations.get(url);
      if (!page) { fail("OBSERVATION_MISSING", group, locale); continue; }
      checked++;
      if (page.status !== 200) fail("HTTP_NOT_200", group, locale);
      if (page.indexable !== true) fail("NOT_INDEXABLE", group, locale);
      if (page.canonical !== url) fail("CANONICAL_MISMATCH", group, locale);
      if (page.lang !== locale) fail("HTML_LANG_MISMATCH", group, locale);
      if (!Array.isArray(page.alternates)) { fail("ALTERNATES_MISSING", group, locale); continue; }
      const seen = new Set();
      for (const alt of page.alternates) {
        if (!record(alt) || typeof alt.lang !== "string" ||
            !expected.has(alt.lang)) { fail("UNEXPECTED_ALTERNATE", group, locale); continue; }
        if (seen.has(alt.lang)) fail("DUPLICATE_ALTERNATE", group, locale);
        seen.add(alt.lang);
        if (alt.url !== expected.get(alt.lang)) fail("ALTERNATE_TARGET_MISMATCH", group, locale);
      }
      for (const lang of expected.keys()) {
        if (!seen.has(lang)) fail("MISSING_ALTERNATE", group, locale);
      }
    }
  }
  for (const row of input.excluded) {
    if (!record(row) || !publicUrl(row.url) || ![404,410].includes(row.status)) {
      fail("INVALID_EXCLUSION"); continue;
    }
    if (claimed.has(row.url)) { fail("EXCLUSION_OVERLAP"); continue; }
    claimed.set(row.url, "excluded");
    if (sitemap.has(row.url)) fail("EXCLUDED_IN_SITEMAP");
    const page = observations.get(row.url);
    if (!page) { fail("EXCLUSION_UNOBSERVED"); continue; }
    checked++;
    if (page.status !== row.status || page.indexable !== false) fail("EXCLUSION_STATUS_MISMATCH");
  }
  for (const url of observations.keys()) if (!claimed.has(url)) fail("UNSCOPED_OBSERVATION");
  return {ok:issues.length === 0, issues, checked};
}

function selfTest() {
  const root = "https://servernet.cloud";
  const a = root+"/fixture", b=root+"/en/fixture", c=root+"/ru/fixture", d=root+"/az/fixture", e=root+"/fr/fixture";
  const map1={fa:a,en:b,"x-default":a}, map2={ru:c,az:d};
  const page=(url,lang,map)=>({url,status:200,lang,canonical:url,indexable:true,
      alternates:Object.entries(map).map(([lang,url])=>({lang,url}))});
  const initial={sitemap_status:200,sitemap:[a,b,c,d],clusters:[
    {name:"full",expected:map1},{name:"pilot",expected:map2}
  ],pages:[page(a,"fa",map1),page(b,"en",map1),page(c,"ru",map2),page(d,"az",map2),
    {url:e,status:404,indexable:false,canonical:null,lang:"",alternates:[]}],excluded:[{url:e,status:404}]};
  const tests=[
    ["valid split clusters",x=>{},null],
    ["missing return link despite valid self",x=>x.pages[1].alternates=x.pages[1].alternates.filter(v=>v.lang!=="fa"),"MISSING_ALTERNATE"],
    ["wrong equivalent despite valid self",x=>x.pages[1].alternates[0].url=c,"ALTERNATE_TARGET_MISMATCH"],
    ["duplicate tag",x=>x.pages[0].alternates.push(x.pages[0].alternates[0]),"DUPLICATE_ALTERNATE"],
    ["unexpected pilot crosslink",x=>x.pages[0].alternates.push({lang:"ru",url:c}),"UNEXPECTED_ALTERNATE"],
    ["absent x-default declared by policy",x=>x.pages[1].alternates.pop(),"MISSING_ALTERNATE"],
    ["canonical redirect",x=>x.pages[1].canonical=a,"CANONICAL_MISMATCH"],
    ["HTTP redirect",x=>x.pages[1].status=301,"HTTP_NOT_200"],
    ["noindex",x=>x.pages[1].indexable=false,"NOT_INDEXABLE"],
    ["unknown indexability",x=>delete x.pages[1].indexable,"NOT_INDEXABLE"],
    ["wrong rendered locale",x=>x.pages[1].lang="fa","HTML_LANG_MISMATCH"],
    ["missing sitemap member",x=>x.sitemap=x.sitemap.filter(v=>v!==b),"SITEMAP_MISSING"],
    ["duplicate sitemap member",x=>x.sitemap.push(b),"SITEMAP_DUPLICATE"],
    ["excluded URL leaked into sitemap",x=>x.sitemap.push(e),"EXCLUDED_IN_SITEMAP"],
    ["excluded page unexpectedly live",x=>x.pages[4].status=200,"EXCLUSION_STATUS_MISMATCH"],
    ["excluded not observed",x=>x.pages.pop(),"EXCLUSION_UNOBSERVED"],
    ["incomplete observation",x=>x.pages.splice(1,1),"OBSERVATION_MISSING"],
    ["duplicate observation",x=>x.pages.push(x.pages[0]),"DUPLICATE_OBSERVATION"],
    ["extra unscoped observation",x=>x.pages.push(page(root+"/other","fa",map1)),"UNSCOPED_OBSERVATION"],
    ["relative target",x=>x.clusters[0].expected.en="/en/fixture","INVALID_EXPECTED_MAP"],
    ["cross-host target",x=>x.clusters[0].expected.en="https://other.invalid/en/fixture","INVALID_EXPECTED_MAP"],
    ["fragment target",x=>x.clusters[0].expected.en=b+"#section","INVALID_EXPECTED_MAP"],
    ["duplicate locale destination",x=>x.clusters[0].expected.en=a,"INVALID_EXPECTED_MAP"],
    ["fallback is not an equivalent",x=>x.clusters[0].expected["x-default"]=e,"INVALID_EXPECTED_MAP"],
    ["same URL in two clusters",x=>x.clusters[1].expected.ru=a,"CLUSTER_URL_OVERLAP"],
    ["unavailable sitemap",x=>x.sitemap_status=503,"SITEMAP_UNAVAILABLE"],
    ["malformed evidence",x=>delete x.pages,"INVALID_EVIDENCE"],
    ["query is not silently discarded",x=>x.pages[1].canonical=b+"?cat=fixture","CANONICAL_MISMATCH"],
    ["explicit 410 excluded",x=>{x.excluded[0].status=410;x.pages[4].status=410},null],
    ["invalid excluded policy",x=>x.excluded[0].status=200,"INVALID_EXCLUSION"],
    ["missing alternate observations",x=>delete x.pages[1].alternates,"ALTERNATES_MISSING"],
    ["empty cluster list",x=>x.clusters=[],"INVALID_EVIDENCE"]
  ];
  for (const [name,mutate,code] of tests) {
    const x=JSON.parse(JSON.stringify(initial)); mutate(x);
    const actual=auditGraph(x);
    if (code===null ? !actual.ok : actual.ok || !actual.issues.some(v=>v.code===code))
      throw new Error(name+": "+JSON.stringify(actual));
  }
  return {passed:tests.length,failed:0};
}

export {auditGraph,selfTest};

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  try {
    const arg=process.argv[2];
    if (process.argv.length!==3) throw new Error("Usage: node hreflang-graph.mjs --self-test|evidence.json");
    const result=arg==="--self-test" ? selfTest() : auditGraph(JSON.parse(readFileSync(arg,"utf8")));
    console.log(JSON.stringify(result,null,2));
    if (result.ok===false) process.exitCode=1;
  } catch (error) {
    console.error("Offline checker failed: invalid input or self-test failure");
    process.exitCode=2;
  }
}
