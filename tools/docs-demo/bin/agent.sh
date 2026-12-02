#!/usr/bin/env bash
# The Agent page of Fernway (/larapilot/agent): an Artisan that works where an agent stands, the
# stand-in agents of the demo, and the state a turn starts from.
#
#   tools/docs-demo/bin/agent.sh <target-dir>
#
# The page starts its runner as `php artisan larapilot:agent-run`, and an agent types
# `php artisan larapilot:…` in the root of the project — but Fernway's Artisan is testbench, with the
# prepend file of the kit (bin/tb). So the app gets an `artisan` that is exactly that, kept out of its
# history. The agents are bin/fernway-agent: Claude Code signed in as Sam, Cursor installed and not
# signed in, Codex not installed — whatever this machine has.
set -euo pipefail
KIT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REPO="$(cd "$KIT/../.." && pwd)"
TARGET="$(cd "${1:?usage: agent.sh <target-dir>}" && pwd -P)"
APP="$TARGET/fernway"
WORK="$TARGET/work"

cat > "$APP/artisan" <<PHP
#!/usr/bin/env php
<?php

// Fernway demo: Artisan through testbench, as tools/docs-demo/bin/tb runs it. Written by bin/agent.sh
// for the Agent page of the dashboard, and left out of the history of the app (skip-worktree).
chdir(__DIR__);
putenv('TESTBENCH_WORKING_PATH=$WORK');
\$command = [PHP_BINARY, '-d', 'memory_limit=1G', '-d', 'auto_prepend_file=$WORK/prepend.php', '$REPO/vendor/bin/testbench', ...array_slice(\$_SERVER['argv'], 1)];

if (function_exists('pcntl_exec')) {
    pcntl_exec(\$command[0], array_slice(\$command, 1), array_merge(getenv(), ['TESTBENCH_WORKING_PATH' => '$WORK']));
}

\$process = proc_open(\$command, [STDIN, STDOUT, STDERR], \$pipes);
exit(is_resource(\$process) ? proc_close(\$process) : 1);
PHP
# Tracked since the first commit of the app: the change stays out of `git status`, and of every picture.
if git -C "$APP" ls-files --error-unmatch artisan >/dev/null 2>&1; then
  git -C "$APP" update-index --skip-worktree artisan
fi

# The command lines the page looks for. `pace` is how fast the stand-in types: 1 as recorded.
mkdir -p "$WORK/agents"
for agent in claude:claude cursor-agent:cursor; do
  printf '#!/bin/sh\nDEMO_AGENT_PACE="$(cat "$(dirname "$0")/pace" 2>/dev/null || echo 1)" exec php %s %s "$@"\n' "'$KIT/bin/fernway-agent'" "${agent#*:}" > "$WORK/agents/${agent%%:*}"
  chmod +x "$WORK/agents/${agent%%:*}"
done
rm -f "$WORK/agents/codex"
echo 1 > "$WORK/agents/pace"

python3 - "$APP/.env" "$WORK/agents" <<'PY'
import sys
path, agents = sys.argv[1], sys.argv[2]
lines = [l for l in open(path).read().splitlines() if not l.startswith("LARAPILOT_AGENT")]
lines += [f"LARAPILOT_AGENT_CLAUDE_BIN={agents}/claude", f"LARAPILOT_AGENT_CURSOR_BIN={agents}/cursor-agent",
          # A path with nothing at its end: Codex is "not installed" also where it is.
          f"LARAPILOT_AGENT_CODEX_BIN={agents}/codex"]
open(path, "w").write("\n".join(lines) + "\n")
PY

"$KIT/bin/agent-reset.sh" "$TARGET" --save
echo "agent: php artisan works in $APP; Claude Code (stand-in, signed in), Cursor (not signed in), Codex (not installed)"
