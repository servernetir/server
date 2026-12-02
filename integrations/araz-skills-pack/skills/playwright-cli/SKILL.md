---
name: playwright-cli
description: "Use the installed Microsoft Playwright CLI for browser navigation, snapshots, screenshots and public web QA. Use for reproducible browser checks; do not use Bash-only host instructions in Hermes."
---

# Playwright CLI for Hermes

Use the terminal tool and the fixed installed CLI; no npm install or npx network bootstrap is needed.

## Commands
```bash
/home/hermes/.local/bin/playwright-cli --help
/home/hermes/.local/bin/playwright-cli -s=araz-review open https://servernet.cloud/en --browser=chromium
/home/hermes/.local/bin/playwright-cli -s=araz-review snapshot
/home/hermes/.local/bin/playwright-cli -s=araz-review screenshot
/home/hermes/.local/bin/playwright-cli -s=araz-review close
```
Check installed help when an option differs. Keep a distinct named session for each task. Use snapshots to locate elements; screenshots provide visual evidence. Close that session in a finally step. Use cross-browser-typography-qa for the bounded seven-language public-page runner.

## Pitfalls
A screenshot is not an assertion. Chromium is not WebKit and WebKit is not native Safari. Browser automation can change an application; follow the owner's concrete task and stop before an unauthorized submission or purchase. Keep session state private, do not export cookies or credentials, and do not close unrelated browser sessions.

## Verify
Open an approved public page, read its real title and viewport, capture a screenshot and close the named session. Report errors and state the actual browser family. An installed CLI alone does not prove a usable browser.

Source: [microsoft/playwright-cli at bca79d3697a7](https://github.com/microsoft/playwright-cli/blob/bca79d3697a752a0b7fbfaeb09bcff18b9dab0a2/skills/playwright-cli/SKILL.md). ServerNet adaptation for the approved installation; retain the accompanying LICENSE.
