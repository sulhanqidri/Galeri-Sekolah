#!/usr/bin/env bash
set -Eeuo pipefail

OUTPUT_DIR=/run/mediamtx-abr
PID_FILE="$OUTPUT_DIR/ffmpeg.pid"
LOG_FILE=/var/lib/mediamtx/live-abr.log

if [[ -f "$PID_FILE" ]]; then
    pid="$(cat "$PID_FILE" 2>/dev/null || true)"

    if [[ "$pid" =~ ^[0-9]+$ ]]; then
        args="$(ps -p "$pid" -o args= 2>/dev/null || true)"

        # Never signal a reused PID unless it is still our live HLS process.
        if [[ "$args" == *"$OUTPUT_DIR/variant_"* ]]; then
            kill -TERM "$pid" 2>/dev/null || true

            for _attempt in $(seq 1 8); do
                kill -0 "$pid" 2>/dev/null || break
                sleep 1
            done

            if kill -0 "$pid" 2>/dev/null; then
                kill -KILL "$pid" 2>/dev/null || true
            fi
        fi
    fi

    rm -f "$PID_FILE"
fi

if [[ -d "$OUTPUT_DIR" ]]; then
    find "$OUTPUT_DIR" -mindepth 1 -maxdepth 1 -type f -delete
fi

printf '%s ABR: stopped and temporary HLS files removed.\n' "$(date -Is)" >> "$LOG_FILE"
