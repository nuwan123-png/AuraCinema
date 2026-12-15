#!/usr/bin/env bash
# Make a video play on every phone and browser before uploading it to R2.
# Usage: tools/r2-ready.sh input.mkv [output.mp4]
# Needs ffmpeg + ffprobe. Re-encodes only what is not already phone-friendly
# (H.264 8-bit video + AAC stereo audio in an MP4 with the index at the front).
set -euo pipefail
in="${1:?usage: $0 input [output.mp4]}"
out="${2:-${in%.*}.r2.mp4}"

vcodec=$(ffprobe -v error -select_streams v:0 -show_entries stream=codec_name -of csv=p=0 "$in")
pixfmt=$(ffprobe -v error -select_streams v:0 -show_entries stream=pix_fmt -of csv=p=0 "$in")
acodec=$(ffprobe -v error -select_streams a:0 -show_entries stream=codec_name -of csv=p=0 "$in")

if [[ "$vcodec" == "h264" && "$pixfmt" == "yuv420p" ]]; then v=(-c:v copy); else v=(-c:v libx264 -preset slow -crf 20 -profile:v high -level 4.1 -pix_fmt yuv420p); fi
if [[ "$acodec" == "aac" ]]; then a=(-c:a copy); else a=(-c:a aac -b:a 160k -ac 2); fi

echo "video: $vcodec/$pixfmt -> ${v[1]}   audio: $acodec -> ${a[1]}"
ffmpeg -hide_banner -i "$in" -map 0:v:0 -map 0:a:0 "${v[@]}" "${a[@]}" -movflags +faststart "$out"
echo "Done: $out  (upload this file to R2)"
