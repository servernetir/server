---
name: cross-browser-typography-qa
description: "Check Persian and Arabic shaping, RTL, font clipping, hero spacing, wrapping and mobile overflow across Chromium and WebKit. Use when text or layout differs between browsers or site languages."
---

# Cross-browser typography and locale QA

Check the exact browser family, font, viewport and text before changing CSS. Inspect actual glyph paint as well as element bounds. Read computed font family, line height, overflow, loaded fonts and the stylesheet currently served.

## Commands
```bash
/home/hermes/.local/share/servernet-araz-skills/approved-v1-20261202/node/bin/node /home/hermes/.hermes/skills/servernet-approved/cross-browser-typography-qa/scripts/site_qa.cjs
```
The runner visits only public ServerNet home pages in fa/en/tr/az/ar/fr/ru, in Chromium and WebKit at 390 and 1440 CSS pixels. It blocks non-GET/HEAD requests, records language, direction, width, headings, broken images and script errors, and saves private screenshots with a JSON result. It closes each context and browser. For local verification, pass --fixture /absolute/path/sample.html and an explicit --output directory.

Read [font-paint pitfalls](references/gradient-text-descenders.md) for clipped text and [responsive state checks](references/responsive-heading-wrap-and-ui-state.md) when menus or wrapping differ. Match the requested viewport before accepting mobile screenshots. Review the saved images before calling a visual defect fixed.

## Pitfalls
The runner is a bounded diagnostic, not a complete checkout test. WebKit is not native Safari. A DOM geometry pass does not prove correct Persian shaping. Keep findings from existing pages separate from defects in the QA tool. Do not hide overflow to make a check pass; diagnose its source.

## Verify
The synthetic multilingual fixture should pass all 28 cases. A real-site run reports passed, completed_with_findings, or failed explicitly. Preserve case details and screenshot names; do not convert findings into a clean pass.

Source: [AtlasOmnia/hermes-custom-pack at bc1376b3c911](https://github.com/AtlasOmnia/hermes-custom-pack/blob/bc1376b3c911d882f3e3b14f4a4af29c04ab1b7f/skills/cross-browser-typography-qa/SKILL.md). ServerNet adaptation for the approved installation; retain the accompanying LICENSE.
