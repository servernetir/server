# Parts product page redesign — 6 December 2026

The owner approved the new single-product page for `/parts/{category}/{slug}`
and asked for it in every category. This presentation-only release has exactly
twelve regular Git files:

- the replaced product page view and quote partial (their live preimages equal
  the develop baseline);
- a new emblem partial;
- seven new `part_page.php` dictionaries;
- the new `part-v2.css` and `part-v2.js` public assets.

Source: b450cf85360b6a2c045f1d40dc90550b3d7ab486, [PR #833](https://github.com/servernetir/server/pull/833).
Base: dbdba1b474e645e159ce698dbe30e1a7baae4b39.

There is no route, controller, model, config, migration, price, order or cache
change. The live PartsShopController, ServerPart, HardwarePresentation and
parts compare bar are read-only dependencies. The operator rechecks them and
every preimage before preparation and application.

The manifest does not authorize deployment. After installation, verify:

- the journal and all twelve hashes;
- HTTP 200, product name, spec table, FAQ JSON-LD and the quote CTA on several
  categories and languages;
- the sidebar at inline-start.

Rollback restores the two preimages and removes the ten added files.
