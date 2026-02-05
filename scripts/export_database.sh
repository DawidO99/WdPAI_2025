#!/bin/bash

# ================================================
# DevLift - Database Export Script
# ================================================
# Eksportuje pełną bazę danych z danymi do pliku SQL
# Użycie: ./scripts/export_database.sh
# ================================================

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
OUTPUT_DIR="$PROJECT_DIR/src/Database"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
OUTPUT_FILE="$OUTPUT_DIR/devlift_dump.sql"

echo "================================================"
echo "DevLift - Database Export"
echo "================================================"

# Sprawdź czy Docker działa
if ! docker compose -f "$PROJECT_DIR/docker-compose.yaml" ps | grep -q "db"; then
    echo "❌ Kontener bazy danych nie działa!"
    echo "   Uruchom: docker compose up -d"
    exit 1
fi

echo "📦 Eksportowanie bazy danych..."

# Eksport schema + dane (użytkownik 'docker' ma pełne uprawnienia)
docker compose -f "$PROJECT_DIR/docker-compose.yaml" exec -T db \
    pg_dump -U docker -d devlift \
    --clean \
    --if-exists \
    --no-owner \
    --no-privileges \
    2>/dev/null > "$OUTPUT_FILE"

# Sprawdź czy plik został utworzony
if [ -f "$OUTPUT_FILE" ] && [ -s "$OUTPUT_FILE" ]; then
    SIZE=$(du -h "$OUTPUT_FILE" | cut -f1)
    LINES=$(wc -l < "$OUTPUT_FILE")
    echo "✅ Eksport zakończony!"
    echo "   Plik: $OUTPUT_FILE"
    echo "   Rozmiar: $SIZE"
    echo "   Linii: $LINES"
else
    echo "❌ Błąd eksportu - plik pusty lub nie istnieje"
    exit 1
fi

echo "================================================"
echo "Aby zaimportować bazę na innym systemie:"
echo "  docker compose exec -T db psql -U docker -d devlift < src/Database/devlift_dump.sql"
echo "================================================"
