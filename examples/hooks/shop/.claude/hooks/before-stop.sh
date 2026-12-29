#!/bin/sh
# Stop: whatever changed them, released migrations look as they did on main.
cd "$CLAUDE_PROJECT_DIR" || exit 2
# Compares with the commit where the branch left main; a: all but new files.
changed=$(git diff --merge-base --no-renames --name-only --diff-filter=a \
    main -- migrations/) || exit 2
[ -z "$changed" ] && exit 0
echo "Changed: $changed. Restore it from main and add a new file." >&2
exit 2
