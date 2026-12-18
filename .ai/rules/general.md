---
paths:
  - '{AGENTS,CLAUDE,GEMINI}.md'
---

# General

## AGENTS.md is the source of truth; keep custom content outside the Boost block
`CLAUDE.md` is a one-line `See @AGENTS.md ...` pointer, and `boost:update` leaves it alone. `boost:update` rewrites the `<laravel-boost-guidelines>...</laravel-boost-guidelines>` block in `AGENTS.md` in place, so add custom guidance after the closing tag, never inside it. If a guidelines block ever reappears in `CLAUDE.md` or `GEMINI.md`, replace it with the one-line pointer.
