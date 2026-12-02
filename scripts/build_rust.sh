#!/usr/bin/env bash
set -euo pipefail
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR/rust_engine"
cargo test --release
cargo build --release
mkdir -p "$ROOT_DIR/bin"
cp -f target/release/spatial_risk_engine "$ROOT_DIR/bin/spatial_risk_engine"
echo "Build complete: $ROOT_DIR/rust_engine/target/release/spatial_risk_engine"
