# First two weeks on a large modular Symfony monolith (~50 packages)

I did not write this codebase. The goal of the first two weeks is not to “understand everything”, but to become useful quickly without breaking production: map the system, earn trust with small safe changes, and build a mental model that scales.

## Week 1 — Orient and reduce risk

**Day 1–2: Make it run, then make it observable.**  
Clone, follow the internal README, get the app bootable locally (or in the shared docker/dev setup). Confirm I can run the test suite and hit a non-critical endpoint. Identify how config, secrets, and environments are managed (`.env`, Vault, Symfony secrets, Flex recipes). Note the PHP/Symfony versions and which packages are “leaf” vs foundational.

**Day 2–3: Draw the map, not the encyclopedia.**  
Inventory the ~50 packages: purpose, ownership, dependencies, and public APIs between them. Prefer a one-page diagram (bounded contexts / package graph) over reading every class. Locate the request path for 2–3 core business flows (HTTP → controller/messenger → domain → Doctrine → side effects). Find shared kernels: auth, multi-tenancy, auditing, error handling, and async (Messenger).

**Day 3–4: Learn how change is supposed to happen.**  
Read contribution docs, coding standards, CI pipelines, deployment, feature flags, and incident runbooks. Skim recent PRs and post-mortems — they teach real failure modes faster than architecture decks. Identify who owns which packages and where questions should go.

**Day 4–5: First safe contribution.**  
Pick a low-blast-radius task (docs fix, test gap, obvious bug in a leaf package, observability improvement). Use it to learn the PR checklist, review culture, and release path. In parallel, keep a personal “gotchas” note: naming conventions, forbidden shortcuts, cross-package rules.

## Week 2 — Earn depth through a thin vertical slice

**Choose one meaningful flow end-to-end** (e.g. “create order” or “sync catalogue”) that touches several packages. Trace it with Xdebug/logging/Messenger profiling until I can explain inputs, invariants, persistence, and outbound events. Add or improve a characterization test where coverage is thin — especially around isolation/authorization boundaries.

**Clarify boundaries before adding features.**  
In a modular monolith, the main risk is accidental coupling. I would document existing package contracts as I find them (events, interfaces, shared entities to avoid) and ask maintainers where the intended seams are when reality diverges from the diagram.

**Plan the next month with the team.**  
By the end of week two I should be able to: run and debug locally, name the major packages and their owners, explain one critical flow, ship a small production change, and propose 2–3 improvements (test gaps, unclear boundaries, operability) ranked by risk/value.

## Working principles

- Prefer reading production paths and failing tests over abstract architecture docs.
- Change leaf packages first; treat shared “platform” packages as high-risk.
- Never cross merchant/tenant boundaries “just for convenience” — verify isolation in tests.
- Ask early, write it down, and leave the map better than I found it.
