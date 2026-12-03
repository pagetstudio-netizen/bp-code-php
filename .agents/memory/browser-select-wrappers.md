---
name: Browser select wrappers
description: Authentication phone layout can differ between preview screenshots and interactive browser tests.
---

Interactive browser tests can introduce a custom-select wrapper around native selects that is absent from the Blade source and static app screenshots. Wrapper class names are not stable; do not rely on a specific generated class.

**Why:** A phone-country row looked normal in the static preview but its phone input became unreadably narrow in the interactive browser because the generated wrapper, not the select, was the flex item.

**How to apply:** When these views disagree, inspect the rendered DOM and computed flex items before changing the design. Ensure responsive country controls work both natively and inside the generated wrapper.
