"""Fixed review scope for the November search-discovery source release.

These constants describe the proposed eight-file packet. They grant no
execution rights and do not enroll the release in the owner operator.
"""

SEO_DISCOVERY_RELEASE = 'seo-discovery-source-20261130'
SEO_DISCOVERY_BASE_COMMIT = '58ce78fda5331d0650e051a5234ac50c5b5bf7e1'
SEO_DISCOVERY_SOURCE_COMMIT = 'c602d9e3d790d88783820cddf9b10055c22a6599'
SEO_DISCOVERY_PREVIEW_SHA256 = 'fbeb7dfe7110ab88f530937e71edd192d143c90262914b0648a7317892ef8887'

# Install dependencies before their consumers. The two robots copies are
# separate real files, not a symlink. ConsoleHost belongs to a later release.
SEO_DISCOVERY_PATHS = (
    ('website/resources/content/tools-seo.php', 'servernet_app/resources/content/tools-seo.php', 'replace'),
    ('website/app/Http/Controllers/ToolController.php', 'servernet_app/app/Http/Controllers/ToolController.php', 'replace'),
    ('website/resources/views/pages/tool.blade.php', 'servernet_app/resources/views/pages/tool.blade.php', 'replace'),
    ('website/resources/views/pages/domain-search.blade.php', 'servernet_app/resources/views/pages/domain-search.blade.php', 'replace'),
    ('website/app/Http/Controllers/SiteController.php', 'servernet_app/app/Http/Controllers/SiteController.php', 'overlay'),
    ('website/config/seo.php', 'servernet_app/config/seo.php', 'overlay'),
    ('website/public/robots.txt', 'servernet_app/public/robots.txt', 'replace'),
    ('website/public/robots.txt', 'public_html/robots.txt', 'replace'),
)

SEO_DISCOVERY_OVERLAY_COUNTS = {
    'website/app/Http/Controllers/SiteController.php': 5,
    'website/config/seo.php': 1,
}

# The current shared-site version and the reviewed RU/AZ staging version
# provide the same publishedLocales/content/url interface used by llms().
SEO_DISCOVERY_DEPENDENCY = (
    'servernet_app/app/Support/InternationalMarket.php',
    (
        '4d5713e87cc4e9e0b1507e5fe9534d3a1171d5ba5ceab69ad83bfe79648c4b4f',
        '903abb70f9ab40886976b41635f1eac717334b38343d722b6b28014f32402b79',
    ),
)
