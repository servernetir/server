#!/usr/bin/python3 -B
"""Read aggregate session metadata only, without selecting message content."""
import argparse
from contextlib import closing
import json
from pathlib import Path
import sqlite3
import time

METRICS = ("input_tokens", "output_tokens", "reasoning_tokens", "cache_read_tokens", "cache_write_tokens", "estimated_cost_usd")


def summarize(database):
    if not database.is_file() or database.is_symlink():
        return {"status": "unavailable", "reason": "session_database_missing"}
    with closing(sqlite3.connect(database.resolve().as_uri() + "?mode=ro", uri=True, timeout=3)) as db:
        db.execute("PRAGMA query_only=ON")
        tables = {r[0] for r in db.execute("SELECT name FROM sqlite_master WHERE type='table'")}
        if "sessions" not in tables:
            return {"status": "unavailable", "reason": "sessions_table_missing"}
        columns = {r[1] for r in db.execute("PRAGMA table_info(sessions)")}
        result = {"status": "completed", "as_of": int(time.time()), "session_count": db.execute("SELECT COUNT(*) FROM sessions").fetchone()[0],
                  "scope": "session_metadata_aggregates_only", "window": "all_session_records", "metrics": {}, "models": []}
        for column in METRICS:
            if column not in columns:
                result["metrics"][column] = {"value": None, "rows_with_value": 0, "state": "column_unavailable"}
                continue
            total, observed = db.execute(f'SELECT SUM("{column}"), COUNT("{column}") FROM sessions').fetchone()
            result["metrics"][column] = {"value": total, "rows_with_value": observed,
                "state": "observed" if observed else "unavailable", "kind": "estimate" if column == "estimated_cost_usd" else "counter"}
        if "model" in columns:
            result["models"] = [{"model": r[0] or "unknown", "session_count": r[1]} for r in db.execute(
                "SELECT model,COUNT(*) AS n FROM sessions GROUP BY model ORDER BY n DESC LIMIT 10")]
        if "ended_at" in columns:
            result["records_without_end_timestamp"] = db.execute("SELECT COUNT(*) FROM sessions WHERE ended_at IS NULL").fetchone()[0]
        result["interpretation"] = "Missing end timestamps do not prove a running or stuck process. Estimated cost is not settled billing."
        return result


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--db", type=Path, default=Path.home() / ".hermes/state.db")
    args = parser.parse_args()
    try:
        result = summarize(args.db)
    except sqlite3.Error as error:
        result = {"status": "unavailable", "reason": type(error).__name__}
    print(json.dumps(result, ensure_ascii=False))
    return 0 if result["status"] == "completed" else 2


if __name__ == "__main__":
    raise SystemExit(main())
