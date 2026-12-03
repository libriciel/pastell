#!/usr/bin/env bash
dir="$CLAUDE_PROJECT_DIR/.claude"
version="$(grep -m1 -oE '^## \[[0-9]+\.[0-9]+' "$CLAUDE_PROJECT_DIR/CHANGELOG.md" | cut -c5-)"
cat "$dir/agent.md"
if [ -f "$dir/agent-$version.md" ]; then
    cat "$dir/agent-$version.md"
else
    echo "Aucune règle propre à la version « $version » (.claude/agent-$version.md absent)."
fi
