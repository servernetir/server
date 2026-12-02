# KB content discovery — production acceptance, 2 December 2026

**Status: installed and public HTTP behavior verified.** The owner explicitly approved registration of this exact four-destination release profile and automated publication. The existing delegation policy was not modified.

## Source and release

- Original behavior: PR [#347](https://github.com/servernetir/server/pull/347), merge `f95eab358721f55b5d563c7ab583017a85998d1e`.
- Reviewed fixed-scope publication: PR [#651](https://github.com/servernetir/server/pull/651), head `658df8484655178b43221e4c0511b95fd507da3c`, merge `311d9575b9d3c2b41bd882ca3e25e89d22941604`. Both final-head workflows passed (owner web release executor and Administrator MCP security contract); 166 offline tests included six new exact-scope KB tests.
- Source commit `96e19062332e77b3e3e7af7a46f435ee22dd60e0`, immutable manifest `8901ddafecf2bfd08a60e2e7542f617f7e91d846`.
- Attempt `seo-kb-content-discovery-20261202-d8bc59565e07dab54312f66d` prepared as owner-delegated without manual signature. All four source and backup hashes match the manifest; journal phase installed. The separate private `production-acceptance.json` in the attempt records the actual activation and HTTP acceptance.

## Scope and safeguards

Only DocsRepository, DocsController, docs-article Blade and the precise KB-only SiteController overlay were installed. The existing layout/GPU CTA were already published, and were not overwritten. The refreshed SiteController preserves independent live sitemap content and market locale gates. No data migration, translation edits, financial changes, new locale route activation, global cache clear or Google request was performed.

The catalog was expanded from 40 to 41 profiles and 59 to 61 files. Every prior profile and the standing authorization policy remain unchanged. The installer rejected an unexpected Python cache directory before executing any operator switch. A separate bounded comparison verified all 17 cached bytecode files byte-for-byte against compilation of the exact reviewed sources (no cached file was executed for that comparison). These generated files and the abandoned reviewed five-file stage were retained in a private reconciliation backup under shared locks. The installer then passed its unchanged preimage checks and retained the complete prior operator catalog. No guard was disabled.

## Public verification

- Full sitemap: 7,181 URLs during acceptance.
- Docs sitemap: 708 unique URLs; 702 article translations (234 each in fa/en/tr), all with real lastmod metadata; the full sitemap and docs section agree exactly.
- The two previously examined help articles returned HTTP 200 in all three languages (six pages), each with one self-canonical, native HTML language and reciprocal fa/en/tr/x-default alternates. The translated pages remain indexable.
- Sitemap index, llms.txt, and both site and console health endpoints returned HTTP 200.
- Scoped activation flushed only documentation tree keys and compiled only the docs-article view; the real three-language article HTTP checks and both health endpoints succeeded after activation.

All currently published KB articles have all three translations, so missing-translation behavior is not directly observable against a real missing translation in production; the isolated regression fixtures cover fallback noindex, truthful hreflang, translated navigation and sitemap exclusion. No artificial production records were created for testing. Sitemap acceptance is not evidence that Google has indexed every page, nor proof of a later traffic outcome.

Rollback must use the exact installed attempt and its preserved preimages through the trusted operator, then repeat scoped activation and public verification.
