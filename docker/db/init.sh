#!/bin/sh
# Runs once, when the Postgres container starts with an EMPTY data volume.
# Applies every migration in name order, then the demo seed (if present).
# To run it again: docker compose down -v && docker compose up -d
set -e

for file in /database/migrations/*.sql; do
    [ -e "$file" ] || continue
    echo "init.sh: applying $file"
    psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f "$file"
done

if [ -f /database/seed.sql ]; then
    echo "init.sh: loading seed.sql"
    psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /database/seed.sql
fi
