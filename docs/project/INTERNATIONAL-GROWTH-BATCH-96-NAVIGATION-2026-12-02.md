# Complete static public navigation localization — batch 96 (2 December 2026)

A literal-only token inventory of the previously merged `config/servernet.php` found 139 candidate locale maps, 28 fully populated and 111 with missing new-locale fields. Two are operational WHMCS configuration maps, not public translation data; they must remain unchanged.

This batch adds 532 reviewed native values to 109 public/menu maps in ru, az, fr and ar: 85 scalar labels and 24 title/description pairs. Scope: the four static plan labels, all mega menu tabs/groups/items, services, tools and knowledge menus. All three original language values, every route/anchor, product identifier, price, hardware specification, eligibility and non-localized structure are preserved exactly. Technical names and model numbers remain unchanged; no gateway cost or customer data. Every edit is reversible to the original source line; no operational map, credential/reference, provider, mode, admin or commerce change.

Direct runtime tests assert all 109 public maps have seven nonempty locale entries and proper title/description shape, verify native samples and unchanged model names, and ensure the two operational maps do not gain additional locale keys. Existing real shared-home PHP and browser workflows remain required.

The live catalog-generated country menu previously emitted only FA/EN/TR. Native display labels are now carried into every dynamically derived country item, plus the single catch-all link, while the existing country membership, route selection, ordering, de-duplication, stock/price-free presentation and cache contract remain unchanged. The existing SiteMenuSyncTest fixture verifies a live country and catch-all in all four added languages; targeted menu-cache refresh is needed after a future production install.

The newly included older SiteMenuSyncTest initially had no valid synthetic quote snapshot, so the real fail-closed sellable scope correctly returned no test offers (eight failures, including the new assertion). The test fixture now seeds local-only Navasan-provenance rows and publishes a matching synthetic snapshot through the existing contract; no runtime guard or assertion was removed.

The older Japan location-fallback example also assumed Japan had no marketing route; current CloudCountry::marketingSlugs() explicitly covers all supported country codes. The test now independently verifies the actual stable Japan marketing link and proves a display-only country (Belgium) does not enter the supported catalog menu. Existing route and eligibility implementation is unchanged.

This prepares the shared home navigation; the production config currently has independent changes, so reconcile exact preimages and split the bounded overlay phases before installing. Full site translation still requires accepted routes, dynamic content and customer panel integration.
