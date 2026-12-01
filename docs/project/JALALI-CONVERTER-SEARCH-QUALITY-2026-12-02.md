# Jalali date converter — public search quality

The public `/webtools/jalali-converter` page advertised conversion to the
lunar Hijri calendar, although the actual two date fields only convert the
Iranian Solar Hijri (Jalali) and Gregorian calendars. Its Gregorian-to-Jalali
conversion was also off by one day around the transition from a leap year,
and invalid inputs could produce normalized or stale outputs.

The revised browser-only converter calculates the day offset from the actual
start of the selected Jalali year. It validates integer components, rejects
dates that cannot round-trip in their own calendar, checks the mutually
supported year range (Jalali 1–1700, corresponding Gregorian dates within
622–2322), and clears the opposite date and output when input is incomplete
or invalid. "Today" still uses the local browser date. No user date is sent
by the converter; no new API, storage, dependency or locale activation is
introduced.

The existing config and editorial data receive seven native titles and
descriptions, a clear birth-date conversion example, four steps and four
visible FAQ answers per language. The existing public template derives
structured data from the same FAQ. These are truthful descriptions of the
available two-calendar tool, not a promise of official historical or future
calendar accuracy, richer Google search display, or AI citations.

Local regression: the initial three tests reproduced a one-day error
(Gregorian 1 January 2025 mapped to 11 instead of 12 Dey 1403), acceptance
of invalid dates, and stale output. After the fix, all five Node suites pass,
including 6,800 model boundary round-trips and 744 modern month-boundary
comparisons to the independent ICU Persian calendar. The isolated CI job
also checks all seven locale entries and the actual rendered three storefront
locale pages. Production acceptance is separate: verify the exact deployed
digests, canonical/title/description/visible FAQ, valid and invalid browser
inputs, and unchanged locale gates.

Because current live config and editorial data predate the full localization
work in Git, do not overwrite either full file with develop. The release
must preserve all unrelated live sections and replace only the exact
`jalali-converter` block in each file. The Blade view matches the earlier
reviewed Git blob; use its checked preimage and the same rollback controls.
No shared route, mail middleware, purchase/KYC, price, provider, or DB changes
are in this release.
