<?php

// Reference snapshot of resources/content/domain-transfer.php (en).
// The dedicated parity test rejects drift from the shared storefront source.
return [
    'badge' => 'Domain transfer',
    'title' => 'Move your domain to ServerNet',
    'lead' => 'Your nameservers stay the same when you transfer your domain to ServerNet. For most extensions, the transfer also adds one year to your registration.',
    'meta_desc' => 'Transfer your domain to ServerNet with 24/7 support. Check the requirements, transfer time and renewal terms for your extension before you pay.',
    'cta' => 'Start the transfer',
    'cta_note' => 'You need to sign in to start.',
    'why' => 'Why move',
    'why_items' => [
        ['Renewal on transfer', 'For most extensions, the transfer fee includes one year of renewal. Check the terms for your extension before paying.'],
        ['Keep your site and email running', 'Your nameservers stay the same. Keep your DNS, web hosting and email services active throughout the transfer.'],
        ['One panel, one invoice', 'Domains, hosting and servers sit in one account with a single billing history and one place to see every due date.'],
        ['Renewal reminders', 'We issue the invoice and notify you before expiry. A forgotten domain is a lost domain.'],
    ],
    'need' => 'Before you start',
    'need_p' => 'Prepare these four things at your current registrar. If any is missing the registry rejects the request and the only cost is lost time.',
    'need_items' => [
        ['Transfer lock off', 'In your current registrar panel, disable Transfer Lock (clientTransferProhibited).'],
        ['Authorization code (EPP)', 'Obtain it from the same panel. This code is the ownership key — never send it over public chat or unencrypted email.'],
        ['Access to the registrant email', 'Make sure you can receive approval requests at the registrant email address in the domain registration record (WHOIS).'],
        ['Check the 60-day transfer lock', 'Under ICANN rules, a transfer lock may apply for 60 days after registration or the last transfer.'],
    ],
    'how' => 'How it works',
    'how_steps' => [
        ['Enter the domain', 'We verify that we sell the extension and that the domain really is registered. No money is involved at this point.'],
        ['Pay the invoice', 'Pay the invoice before we submit the request. For most extensions, the transfer fee includes one year of renewal.'],
        ['Enter the authorization code', 'Enter the EPP code on the domain page in your account. We send it to the registrar with the request and do not store it.'],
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
        ['Will my site go down during the transfer?', 'A transfer changes your registrar and leaves your DNS records intact. Your site and email keep running as long as your DNS, hosting and email services stay active.'],
        ['Do I lose the time left on my domain?', 'No. You keep the remaining time. For most extensions, an extra year is added to it.'],
        ['Do you store the authorization code?', 'No, and that is deliberate. The code is the ownership key; it goes to the registrar in the same request and is never persisted. If the transfer is refused we ask you for it again.'],
        ['What if the transfer fails?', 'The full amount returns to your account credit. You can spend it on any other service or file the request again.'],
        ['How many domains can I transfer at once?', 'There is no limit; each domain has its own invoice and its own authorization code.'],
    ],
    'search_cta' => 'Register a new domain',
    'form_label' => 'Domain name',
];
