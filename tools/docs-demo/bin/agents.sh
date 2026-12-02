#!/usr/bin/env bash
# The agents of Fernway: Boost's guidelines and skills, and the skills of the larapilot package.
#   tools/docs-demo/bin/agents.sh <target-dir>
# Runs before seed.sh: Boost calls artisan in subprocesses that load no prepend file, and their
# "class not found" would otherwise land in the log the Logs page shows.
set -euo pipefail
KIT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REPO="$(cd "$KIT/../.." && pwd)"
TARGET="$(cd "${1:?usage: agents.sh <target-dir>}" && pwd -P)"
APP="$TARGET/fernway"
TB="$KIT/bin/tb"

# Boost: guidelines and the skills of the agents it finds — the ones installed on this machine, and the
# ones the project already has a folder for. Fernway's team uses Cursor: its folder is there first, so
# the demo is the same on a machine with no agent installed (a CI runner). Boost looks for that folder
# in the working path, which under testbench is not the app ...
mkdir -p "$APP/.cursor" "$TARGET/work/.cursor"
"$TB" "$TARGET" boost:install --guidelines --skills -n >/dev/null
if [ ! -e "$APP/AGENTS.md" ]; then
  echo "boost:install wrote no AGENTS.md: it found no agent to set up, on this machine or in $APP." >&2
  exit 1
fi
# ... and the skills Boost publishes from the larapilot package once the app installs it from Packagist.
# The repository's vendor/ cannot list the package itself, so they are copied the way boost:update does.
for agent in .claude .cursor; do
  mkdir -p "$APP/$agent/skills"
  cp -R "$REPO/resources/boost/skills/"larapilot-* "$APP/$agent/skills/"
  [ -e "$APP/$agent/skills/studio-release-notes" ] || cp -R "$APP/.ai/skills/studio-release-notes" "$APP/$agent/skills/"
done
cp "$APP/AGENTS.md" "$APP/CLAUDE.md"

