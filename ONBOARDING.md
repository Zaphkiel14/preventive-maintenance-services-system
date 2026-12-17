# Onboarding

The agent files and skills live in `.claude/`, which is not committed. Copy that folder from a teammate before starting.

## Team Tips

- **Orchestrator plus seven teammates.** Start feature work with `claude --agent orchestrator`. The main session then runs as the Opus orchestrator (`.claude/agents/orchestrator.md`), which plans the work, splits it up and checks the results. A `SessionStart` hook names the session after the agent (here **orchestrator**), so it's easy to find in `/resume`. Seven teammates help, each on Sonnet. Two are read-only advisers, three do the hands-on work, one handles security and one judges the UI:
  - **planning** (`.claude/agents/planning.md`) — read-only. Turns a request into a file-by-file plan split by owner, with the shared interface, order, domain rules, risks and what "done" means.
  - **coder** (`.claude/agents/coder.md`) — PHP: models, migrations, Livewire components and Form objects, services, enums, routes.
  - **designer** (`.claude/agents/designer.md`) — Blade views, Flux UI, mail templates, Alpine JS.
  - **tester** (`.claude/agents/tester.md`) — writes and runs Pest tests and reports failures to whoever owns the code.
  - **quality-assurance** (`.claude/agents/quality-assurance.md`) — read-only. Reviews the finished diff against the plan and domain rules, runs `composer test`, `composer types:check` and `npm run build`, checks the feature in the app, and reports findings by owner.
  - **security-engineer** (`.claude/agents/security-engineer.md`) — audits code and diffs for vulnerabilities, pen tests the local Herd site, probes abuse of the maintenance rules, runs `composer audit` and `npm audit`, and writes regression tests only in `tests/Feature/Security/`. Reports findings by owner.
  - **critique** (`.claude/agents/critique.md`) — read-only. Judges finished screens and flows for usability, hierarchy, wording and accessibility, and reports scored findings by owner. It may start impeccable's own subagents, on Sonnet or Haiku only. Optional: start it with `claude --agent critique` when you want a screen judged.
- **You choose who runs; the orchestrator never spawns teammates on its own.** Start only the roles the task needs, either in their own terminals (`claude --agent coder`) or by naming them to the orchestrator ("spawn a coder and a tester"), which then starts exactly those, once each. The orchestrator checks `ListAgents`, hands work to the active roles with `SendMessage`, and **does the work of every missing role itself** (planning, code, views, tests, QA review or security pass), so nothing is done twice. For example, with only a coder running, the orchestrator plans, writes the views and tests, and reviews the diff itself. For a full audit: start a security-engineer and say "Have security-engineer pen test the maintenance log pages." For setting up and running a team, see **Running an Agent Team** below.

## Running an Agent Team

Agent teams are an experimental Claude Code feature, so check the [docs](https://code.claude.com/docs/en/agent-teams) when versions change. Each teammate is a separate Claude session with its own context. Teammates message each other and share a task list. They load CLAUDE.md and the project settings when they start, but **they don't see the orchestrator's conversation**: the orchestrator's task message is all they get.

### Team, subagent or neither?
- **One session:** a small change or a single Form/Livewire component edit.
- **One subagent:** a focused task where only the result matters. This costs far fewer tokens.
- **A team:** a cross-layer feature (model and migration, form and component, view, route and tests), a review from several angles (data correctness, UI, test coverage), or debugging with competing explanations.
- **Not a team:** work that has to happen in sequence, edits to the same file, or several teammates editing `routes/web.php`.

### Enable it
Add this to `.claude/settings.local.json` or your user settings, or set it in your shell:
```json
{ "env": { "CLAUDE_CODE_EXPERIMENTAL_AGENT_TEAMS": "1" } }
```
- It works only in interactive sessions. With `claude -p`, no teammates spawn.
- While it's on, **any named subagent launches as a teammate**, with no confirmation. Set it to `0` to get plain subagents back.
- On Windows, use the default in-process display. Split panes need tmux or iTerm2.

### Driving the team
| Key | Action |
|---|---|
| Up/Down | Select a teammate |
| Enter | Open its transcript and message it |
| Esc | Interrupt the teammate you're viewing |
| `x` | Stop the selected teammate |
| Ctrl+T | Toggle the task list |
| Shift+Tab | Cycle the permission mode (on a teammate, plan mode makes the lead review its plan) |

- **Models:** a model named in the spawn prompt wins, then the agent file's `model`, then the lead's model. Our agent files set `sonnet` for the teammates and `opus` for the orchestrator.
- **Permissions:** teammates start in the lead's permission mode, and their permission prompts appear in the lead session. Pre-approve common commands such as `php artisan test`, `composer test` and `graphify` to avoid a flood of prompts. A teammate's message is never your approval.
- **Plan review:** teammate plans are auto-approved unless you put that teammate in plan mode with Shift+Tab.
- **Quality gates:** a `TaskCompleted` hook that exits with code 2 blocks completion. For example, it can require `composer test` to pass.
- **Cost:** tokens grow roughly in line with the number of active teammates.

### Playbook
1. Start only the teammates the task needs; the orchestrator covers every role you leave out and never spawns extra ones. Each task message it sends carries the goal, the files the teammate owns, the rules, which teammates are active, what "done" means, and how to report back.
2. Keep it to 3–5 named teammates running at once, with about 5–6 self-contained tasks each. `planning` runs before the build and `quality-assurance` and `security-engineer` after it, so they rarely overlap with the other three.
3. **Give each file one owner.** Two teammates editing the same file overwrite each other's work. Migrations need a single owner too.
4. Tell the lead to wait for its teammates before moving on, and keep an eye on them. Don't leave a team running unattended.

Example request to the orchestrator:
```text
Spawn a coder and a tester for the X page. Cover planning, the views and the QA review yourself.
coder owns app/Livewire/Forms/XForm.php, app/Models/X.php and its migration.
You own resources/views/livewire/x/*.
tester owns tests/Feature/X/*.
No one edits files outside their set.
Report back when it passes.
```

### Limitations
- `/resume` and `/rewind` don't bring back teammates. Start the ones you still want again (or name them to the lead); until then the lead covers their roles.
- Each session has one team and a fixed lead, and teams can't be nested.
- Task status can lag. If a dependent task is stuck, check whether a teammate forgot to mark its task complete.
- If a teammate stops early, open it and give it instructions. The lead won't spawn a replacement on its own: it messages the teammate once, then takes over the unfinished work and tells you.
