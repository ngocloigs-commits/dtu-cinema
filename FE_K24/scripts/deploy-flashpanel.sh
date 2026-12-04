#!/usr/bin/env bash
set -Eeuo pipefail

# Run from this site's repository (FlashPanel > frontend > Commands).
cd "$(git rev-parse --show-toplevel)"
test -f package.json && test -f src/config/tenant.json || { echo 'Sai thư mục: cần repo frontend.' >&2; exit 1; }
branch="${1:-main}"
test "$(git branch --show-current)" = "$branch" || { echo 'Nhánh hiện tại không khớp.' >&2; exit 1; }
git diff --quiet && git diff --cached --quiet || { echo 'Có thay đổi chưa commit trên server.' >&2; exit 1; }
git pull --ff-only origin "$branch"
npm ci --include=dev
VITE_API_BASE_URL=https://becinemadtu.deloydz.io.vn/api npm run build
test -f dist/index.html
echo 'Frontend build xong. Nginx Document Root phải trỏ tới thư mục dist của repo này.'
