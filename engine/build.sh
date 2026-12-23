#!/bin/sh
# Rebuilds the WebAssembly core inside site/index.html. Needs zstd 1.6.0's single-file source and Zig (pip install ziglang).
# Usage: ZSTD=/path/to/zstd-folder ./build.sh   (the folder that holds zstd.c)
set -e
python3 -m ziglang cc -target wasm32-wasi -mexec-model=reactor -O3 -msimd128 -DZSTD_DISABLE_ASM=1 -DNDEBUG -w -I"$ZSTD" "$ZSTD/zstd.c" carboncopy.c -Wl,--strip-all -Wl,--max-memory=2147483648 -o carboncopy.wasm
echo "The page holds this file deflated and base64 encoded, in the constant ZB64."
