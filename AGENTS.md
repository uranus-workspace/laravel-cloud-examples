# AGENTS.md

Guidance for AI agents working in this repository.

## Commit authorship

Every commit in this repository is authored and committed as:

    Gustavo Bertoi <gustavobertoi@outlook.com>

- Set it in the repo before committing:
  `git config user.name "Gustavo Bertoi"` and
  `git config user.email "gustavobertoi@outlook.com"`.
- No `Co-Authored-By`, `Claude-Session` or "Generated with" lines in commit
  messages, pull request descriptions or comments.
- If a commit with another author reaches a branch, rewrite it with
  `git rebase --exec 'git commit --amend --no-edit --reset-author'` (and strip
  the trailers), then push with `--force-with-lease`.

## Writing

Text published here (commits, READMEs, PRs) is plain English: no em dashes, no
emoji, and no mention of internal projects or tools.

## Layout

One folder per tutorial. Each folder is a self-contained app that Laravel Cloud
deploys with its root directory set to that folder.
