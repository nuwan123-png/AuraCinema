# Make a video play on every phone and browser before uploading it to R2.
# Usage:  .\tools\r2-ready.ps1 "D:\movies\film.mkv"   (output: film.r2.mp4 next to it)
# Needs ffmpeg + ffprobe on PATH. Re-encodes only what is not already phone-friendly.
param([Parameter(Mandatory=$true)][string]$In, [string]$Out)
if (-not $Out) { $Out = [System.IO.Path]::ChangeExtension($In, $null).TrimEnd('.') + '.r2.mp4' }

$vcodec = (ffprobe -v error -select_streams v:0 -show_entries stream=codec_name -of csv=p=0 $In).Trim()
$pixfmt = (ffprobe -v error -select_streams v:0 -show_entries stream=pix_fmt -of csv=p=0 $In).Trim()
$acodec = (ffprobe -v error -select_streams a:0 -show_entries stream=codec_name -of csv=p=0 $In).Trim()

if ($vcodec -eq 'h264' -and $pixfmt -eq 'yuv420p') { $v = @('-c:v','copy') }
else { $v = @('-c:v','libx264','-preset','slow','-crf','20','-profile:v','high','-level','4.1','-pix_fmt','yuv420p') }
if ($acodec -eq 'aac') { $a = @('-c:a','copy') } else { $a = @('-c:a','aac','-b:a','160k','-ac','2') }

Write-Host "video: $vcodec/$pixfmt   audio: $acodec"
ffmpeg -hide_banner -i $In -map 0:v:0 -map 0:a:0 @v @a -movflags +faststart $Out
Write-Host "Done: $Out  (upload this file to R2)"
