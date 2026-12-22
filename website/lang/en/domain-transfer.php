<?php

// Reference snapshot of resources/content/domain-transfer.php (en).
// The dedicated parity test rejects drift from the shared storefront source.
return [
    'badge' => 'Domain transfer',
    'title' => 'Move your domain to ServerNet',
    'lead' => 'A transfer does not take your domain offline: your site and email keep running throughout, and one year is added to the registration.',
    'meta_desc' => 'Transfer your domain to ServerNet with no downtime for your site or email, one extra year included, and 24/7 support. Step-by-step guide and requirements.',
    'cta' => 'Start the transfer',
    'cta_note' => 'You need to sign in to start.',
    'why' => 'Why move',
    'why_items' => [
        ['One year is added', 'A completed transfer adds a year to the registration, so what you pay is effectively a renewal rather than a moving fee.'],
        ['No downtime', 'Your current nameservers move across untouched. Nothing changes until you decide to change it.'],
        ['One panel, one invoice', 'Domains, hosting and servers sit in one account with a single billing history and one place to see every due date.'],
        ['Renewal reminders', 'We issue the invoice and notify you before expiry. A forgotten domain is a lost domain.'],
    ],
    'need' => 'Before you start',
    'need_p' => 'Prepare these four things at your current registrar. If any is missing the registry rejects the request and the only cost is lost time.',
    'need_items' => [
        ['Transfer lock off', 'In your current registrar panel, disable Transfer Lock (clientTransferProhibited).'],
        ['Authorization code (EPP)', 'Obtain it from the same panel. This code is the ownership key — never send it over public chat or unencrypted email.'],
        ['Access to the registrant email', 'The registry sends the approval request to the address on the WHOIS record.'],
        ['Domain older than 60 days', 'ICANN rule: a newly registered or recently transferred domain cannot move for 60 days.'],
    ],
    'how' => 'How it works',
    'how_steps' => [
        ['Enter the domain', 'We verify that we sell the extension and that the domain really is registered. No money is involved at this point.'],
        ['Pay the invoice', 'The transfer fee includes one year of renewal. The registrar charges us the moment the request is filed, so payment comes first.'],
        ['Enter the authorization code', 'On that domain page in your panel. We do not retain the code; it goes to the registrar in the same request and leaves memory.'],
        ['Approval and handover', 'The losing registrar usually approves within five business days. You are notified of the outcome either way.'],
    ],
    'honest' => 'What we will not hide',
    'honest_items' => [
        'A transfer is not instant. The registry approval window is up to five business days and is not under our control.',
        'If the losing registrar or the registrant refuses, the transfer does not happen and **the full amount returns to your account credit**.',
        'Iranian national extensions (.ir and its subdomains) are not transferred through this channel; they are managed directly at IRNIC.',
        'A few extensions do not add a year on transfer — that is the registry policy, not ours. The price and terms for your specific extension are shown before you pay.',
    ],
    'faq' => 'Frequently asked',
    'faqs' => [
        ['Will my site go down during the transfer?', 'No. Your nameservers and DNS records are unchanged; a transfer only moves the registration. Site and email keep running throughout.'],
        ['Do I lose the time left on my domain?', 'No. The current expiry date is preserved and one year is added on top.'],
        ['Do you store the authorization code?', 'No, and that is deliberate. The code is the ownership key; it goes to the registrar in the same request and is never persisted. If the transfer is refused we ask you for it again.'],
        ['What if the transfer fails?', 'The full amount returns to your account credit. You can spend it on any other service or file the request again.'],
        ['How many domains can I transfer at once?', 'There is no limit; each domain has its own invoice and its own authorization code.'],
    ],
    'search_cta' => 'Register a new domain',
    'form_label' => 'Domain name',
];
