#!/usr/bin/env bash
# Puts Fernway back where a turn of the Agent page found it: agent-reset.sh <target-dir> [--save]
#
# The turn of the demo is real — US-015 gets its answer and its plan — so the Board would read
# 2 TODO and 3 PLANNED for every picture taken after it. `--save` keeps .larapilot/ as it is now
# (bin/agent.sh does, at the end of the build); without it, that copy is put back: the chats, the
# accounts, and what the turn wrote are gone, and .gitignore loses the line the chat added.
set -euo pipefail
TARGET="$(cd "${1:?usage: agent-reset.sh <target-dir> [--save]}" && pwd -P)"
APP="$TARGET/fernway"
STATE="$TARGET/state-agent"

if [ "${2:-}" = "--save" ]; then
  rm -rf "$STATE" && cp -R "$APP/.larapilot" "$STATE"
  exit 0
fi

[ -d "$STATE" ] || { echo "No saved state: run bin/agent.sh $TARGET first." >&2; exit 2; }
# A runner still waiting for the next message of a chat is let go first.
pkill -f "$TARGET/work/prepend.php .*larapilot:agent-run" 2>/dev/null || true
rsync -a --delete "$STATE/" "$APP/.larapilot/"
git -C "$APP" checkout -q -- .gitignore
