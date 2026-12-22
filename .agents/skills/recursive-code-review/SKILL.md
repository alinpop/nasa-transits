---
name: recursive-code-review
description: Require an independent review cycle for code changes in this repository, fixing substantive findings and repeating review until only low-priority observations remain.
---

# Recursive code review

Use this workflow for every code change in this library, including changes to source, tests, build configuration, and code-related documentation.

## Skill selection

Before editing, identify the languages and task types involved, then read every available skill whose stated scope applies. Apply those workflow skills alongside this review workflow; this workflow does not replace language-specific or task-specific requirements. For example, PHP code changes also require the `php-psr1-workflow` skill.

## Review cycle

1. Finish the requested implementation and run the applicable project checks before requesting review. Review the complete diff, including untracked files.
2. Ask an independent reviewer to inspect the diff for correctness, regressions, API compatibility, test gaps, and consistency with `AGENTS.md`. Use a separate AI agent when the environment provides one. Give the reviewer the task context and diff, and ask it to classify findings by priority. The reviewer should not edit the implementation during this pass.
3. If any high- or medium-priority findings remain, fix them and run the applicable checks again. Then request a fresh independent review of the updated diff.
4. Repeat until the reviewer reports no findings or only low-priority observations. Low-priority observations may be left as-is when they do not prevent the requested behavior from being correct or adequately validated.
5. Report the review outcome and any accepted low-priority observations with the implementation summary.

If an independent reviewer is unavailable, report that review is blocked and do not present the change as fully reviewed. A self-review does not replace the required independent review. If a substantive finding cannot be resolved, explain the blocker and do not present the change as fully reviewed.

Keep each review focused on the current change. Do not expand scope to unrelated existing issues. When a fix materially changes behavior or code, review that new diff in another cycle.
