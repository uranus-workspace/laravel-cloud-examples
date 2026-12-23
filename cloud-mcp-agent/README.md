# Laravel Cloud from a coding agent

Configuration and rules for connecting Claude Code, Cursor or Codex to the
[Laravel Cloud MCP server](https://laravel.com/cloud/docs/mcp-server), used in the tutorial
[Managing Laravel Cloud from Claude Code, Cursor and Codex](https://uranus.com.br/blog/laravel-cloud-mcp-claude-code-cursor-codex).

| File | For |
| --- | --- |
| `.mcp.json` | Claude Code, project scope. Run `/mcp` and pick `laravel-cloud` to sign in. |
| `.cursor/mcp.json` | Cursor, project scope. Click **Needs login** next to the server. |
| (none) | Codex CLI keeps servers in your home folder: run `codex mcp add laravel-cloud --url https://cloud.laravel.com/mcp`. |
| `AGENTS.md` | Rules the agent reads before it touches your Cloud account. |
| `PROMPT.md` | The prompt used in the tutorial to deploy `laravel-go-ledger` end to end. |

There is no application in this folder. Point the agent at one of the other folders
in this repository, such as `laravel-go-ledger`.
