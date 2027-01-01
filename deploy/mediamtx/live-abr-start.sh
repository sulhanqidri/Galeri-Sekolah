#!/usr/bin/env bash
set -Eeuo pipefail

PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
export PATH

[[ "${MTX_PATH:-live}" == "live" ]] || exit 0

OUTPUT_DIR=/run/mediamtx-abr
PID_FILE="$OUTPUT_DIR/ffmpeg.pid"
LOG_FILE=/var/lib/mediamtx/live-abr.log
RTSP_PORT="${RTSP_PORT:-8554}"
STREAM_PATH="${MTX_PATH:-live}"
INPUT_URL="rtsp://127.0.0.1:$RTSP_PORT/$STREAM_PATH"
FFMPEG_BIN=/usr/bin/ffmpeg
FFPROBE_BIN=/usr/bin/ffprobe

mkdir -p "$OUTPUT_DIR"
chmod 0755 "$OUTPUT_DIR"
umask 022

if [[ -f "$PID_FILE" ]]; then
    existing_pid="$(cat "$PID_FILE" 2>/dev/null || true)"
    existing_args=""

    if [[ "$existing_pid" =~ ^[0-9]+$ ]]; then
        existing_args="$(ps -p "$existing_pid" -o args= 2>/dev/null || true)"
    fi

    if [[ "$existing_args" == *"$OUTPUT_DIR/variant_"* ]]; then
        exit 0
    fi

    rm -f "$PID_FILE"
fi

# The path hook can fire as soon as a publisher becomes available. Retry the
# probe briefly while the local RTSP reader session is being established.
probe=""
for attempt in $(seq 1 15); do
    probe="$("$FFPROBE_BIN"         -v error         -rtsp_transport tcp         -select_streams v:0         -show_entries stream=codec_name,width,height         -of csv=p=0         "$INPUT_URL" 2>/dev/null | head -n 1 || true)"

    [[ -n "$probe" ]] && break
    sleep 1
done

if [[ -z "$probe" ]]; then
    printf '%s ABR: unable to probe live source %s\n' "$(date -Is)" "$INPUT_URL" >> "$LOG_FILE"
    exit 1
fi

IFS=',' read -r VIDEO_CODEC SOURCE_WIDTH SOURCE_HEIGHT <<< "$probe"

if [[ ! "$SOURCE_WIDTH" =~ ^[0-9]+$ || ! "$SOURCE_HEIGHT" =~ ^[0-9]+$ ]]; then
    printf '%s ABR: invalid source dimensions: %s\n' "$(date -Is)" "$probe" >> "$LOG_FILE"
    exit 1
fi

HAS_AUDIO=0
if "$FFPROBE_BIN"     -v error     -rtsp_transport tcp     -select_streams a:0     -show_entries stream=index     -of csv=p=0     "$INPUT_URL" 2>/dev/null | grep -q '[0-9]'; then
    HAS_AUDIO=1
fi

# The top rendition uses the incoming H.264 stream when possible. At most two
# lower renditions are encoded, keeping the initial load suitable for a 2-vCPU VM.
if (( SOURCE_HEIGHT >= 1080 )); then
    NAMES=(1080p 720p 480p)
    WIDTHS=("$SOURCE_WIDTH" 1280 854)
    HEIGHTS=("$SOURCE_HEIGHT" 720 480)
    BITRATES=(4000k 2200k 1100k)
elif (( SOURCE_HEIGHT >= 720 )); then
    NAMES=(720p 480p 360p)
    WIDTHS=("$SOURCE_WIDTH" 854 640)
    HEIGHTS=("$SOURCE_HEIGHT" 480 360)
    BITRATES=(2500k 1100k 600k)
elif (( SOURCE_HEIGHT >= 480 )); then
    NAMES=(480p 360p)
    WIDTHS=("$SOURCE_WIDTH" 640)
    HEIGHTS=("$SOURCE_HEIGHT" 360)
    BITRATES=(1000k 600k)
else
    NAMES=("source")
    WIDTHS=("$SOURCE_WIDTH")
    HEIGHTS=("$SOURCE_HEIGHT")
    BITRATES=(600k)
fi

# If the incoming codec cannot be copied into the top rendition, limit the
# ladder to two outputs so a small VM never starts three simultaneous encoders.
if [[ "$VIDEO_CODEC" != "h264" ]] && (( ${#NAMES[@]} > 2 )); then
    NAMES=("${NAMES[@]:0:2}")
    WIDTHS=("${WIDTHS[@]:0:2}")
    HEIGHTS=("${HEIGHTS[@]:0:2}")
    BITRATES=("${BITRATES[@]:0:2}")
fi

find "$OUTPUT_DIR" -mindepth 1 -maxdepth 1 -type f -delete

args=(
    -hide_banner
    -loglevel warning
    -nostdin
    -y
    -rtsp_transport tcp
    -filter_threads 1
    -i "$INPUT_URL"
)

stream_map=""
variant_count="${#NAMES[@]}"

for ((index = 0; index < variant_count; index++)); do
    args+=( -map 0:v:0 )

    if (( HAS_AUDIO == 1 )); then
        args+=( -map 0:a:0 )
        stream_map+="v:$index,a:$index,name:${NAMES[$index]} "
    else
        stream_map+="v:$index,name:${NAMES[$index]} "
    fi
done

for ((index = 0; index < variant_count; index++)); do
    if (( index == 0 )) && [[ "$VIDEO_CODEC" == "h264" ]]; then
        args+=( -c:v:$index copy )
    else
        scale_filter="scale=w='min(${WIDTHS[$index]},iw)':h='min(${HEIGHTS[$index]},ih)':force_original_aspect_ratio=decrease:force_divisible_by=2"

        args+=(
            -c:v:$index libx264
            -preset:v:$index ultrafast
            -crf:v:$index 27
            -threads:v:$index 1
            -pix_fmt:v:$index yuv420p
            -filter:v:$index "$scale_filter"
            -force_key_frames:v:$index "expr:gte(t,n_forced*2)"
        )
    fi

    args+=( -b:v:$index "${BITRATES[$index]}" )

    if (( HAS_AUDIO == 1 )); then
        args+=(
            -c:a:$index aac
            -b:a:$index 96k
            -ac:a:$index 2
        )
    fi
done

stream_map="${stream_map% }"

args+=(
    -max_muxing_queue_size 1024
    -f hls
    -hls_time 2
    -hls_list_size 6
    -hls_delete_threshold 2
    -hls_flags delete_segments+append_list+omit_endlist
    -master_pl_name master.m3u8
    -var_stream_map "$stream_map"
    -hls_segment_filename "$OUTPUT_DIR/segment_%v_%05d.ts"
    "$OUTPUT_DIR/variant_%v.m3u8"
)

{
    printf '%s ABR: source=%sx%s codec=%s audio=%s variants=' \
        "$(date -Is)" "$SOURCE_WIDTH" "$SOURCE_HEIGHT" "$VIDEO_CODEC" "$HAS_AUDIO"
    printf '%s ' "${NAMES[@]}"
    printf '\n'
} >> "$LOG_FILE"

# Run at lower CPU priority. Each lower rendition is limited to one encoder thread.
nice -n 8 nohup "$FFMPEG_BIN" "${args[@]}" >> "$LOG_FILE" 2>&1 </dev/null &
ffmpeg_pid=$!
printf '%s\n' "$ffmpeg_pid" > "$PID_FILE"

sleep 1
if ! kill -0 "$ffmpeg_pid" 2>/dev/null; then
    rm -f "$PID_FILE"
    printf '%s ABR: FFmpeg exited during startup.\n' "$(date -Is)" >> "$LOG_FILE"
    exit 1
fi

exit 0
