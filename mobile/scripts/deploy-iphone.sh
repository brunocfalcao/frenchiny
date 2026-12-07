#!/bin/bash
# Build Frenchiny (local or production) and install on Bruno's iPhone by cable.
#   scripts/deploy-iphone.sh local        # "Frenchiny (local)" -> Mac via mac.frenchiny.com
#   scripts/deploy-iphone.sh production   # "Frenchiny" -> https://api.frenchiny.com/api
set -euo pipefail

VARIANT="${1:-local}"
case "$VARIANT" in
  local|production) ;;
  *) echo "Usage: $0 local|production" >&2; exit 64 ;;
esac

cd "$(dirname "$0")/.."

if [ -f .env.local ]; then
  set -a
  # shellcheck disable=SC1091
  source .env.local
  set +a
fi

DEVICE="${FRENCHINY_DEVICE_UDID:?Set FRENCHINY_DEVICE_UDID in mobile/.env.local}"
DEST_ID="${FRENCHINY_DESTINATION_ID:-$DEVICE}"
TEAM_ID="${FRENCHINY_APPLE_TEAM_ID:?Set FRENCHINY_APPLE_TEAM_ID in mobile/.env.local}"
IDENTITY="${FRENCHINY_APPLE_IDENTITY:?Set FRENCHINY_APPLE_IDENTITY in mobile/.env.local}"
DERIVED="${FRENCHINY_DERIVED_DATA:-$HOME/Library/Developer/Xcode/DerivedData/Frenchiny}"
APP="$DERIVED/Build/Products/Release-iphoneos/Frenchiny.app"

export FRENCHINY_APP_VARIANT="$VARIANT"
if [ "$VARIANT" = "local" ]; then
  LAN_URLS=""
  LAN_IP="$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || true)"
  LOCAL_HOST="$(scutil --get LocalHostName 2>/dev/null || true)"
  if [ -n "$LAN_IP" ]; then
    LAN_URLS="http://${LAN_IP}:8090/api"
  fi
  if [ -n "$LOCAL_HOST" ]; then
    LAN_URLS="${LAN_URLS:+${LAN_URLS},}http://${LOCAL_HOST}.local:8090/api"
  fi
  export FRENCHINY_LOCAL_API_URLS="$LAN_URLS"
else
  unset FRENCHINY_TUNNEL_PASS
  unset FRENCHINY_LOCAL_API_URLS
fi

export EXPO_USE_PRECOMPILED_MODULES=0

PREBUILD=(npx expo prebuild --platform ios --no-install)
if [ -d ios ] && [ "$(cat ios/.frenchiny-variant 2>/dev/null || true)" != "$VARIANT" ]; then
  PREBUILD+=(--clean)
fi
"${PREBUILD[@]}"
echo "$VARIANT" > ios/.frenchiny-variant

cd ios
pod install

BUILD_LOG="$(mktemp -t frenchiny-xcodebuild)"
if ! xcodebuild -workspace Frenchiny.xcworkspace -scheme Frenchiny -configuration Release \
  -destination "platform=iOS,id=$DEST_ID" -allowProvisioningUpdates \
  DEVELOPMENT_TEAM="$TEAM_ID" \
  -derivedDataPath "$DERIVED" build > "$BUILD_LOG" 2>&1; then
  grep -E 'error:' "$BUILD_LOG" | sort -u | head -25 >&2 || true
  echo "The iPhone build failed. Full build log: $BUILD_LOG" >&2
  exit 1
fi
tail -2 "$BUILD_LOG"
rm -f "$BUILD_LOG"

if [ -d "$APP/Frameworks" ]; then
  for framework in "$APP/Frameworks"/*.framework; do
    [ -e "$framework" ] || continue
    codesign -f -s "$IDENTITY" "$framework" >/dev/null
  done
fi
codesign -f -s "$IDENTITY" --preserve-metadata=entitlements,identifier,flags "$APP" >/dev/null
codesign --verify --deep --strict "$APP"

BUILT="$(node -e '
  const c = JSON.parse(require("fs").readFileSync(process.argv[1], "utf8"));
  const e = c.extra || {};
  const urls = Array.isArray(e.apiUrls) ? e.apiUrls.join(",") : "";
  process.stdout.write([e.appVariant || "", e.apiUrl || "", e.tunnelPass ? "pass" : "nopass", urls].join(" "));
' "$APP/EXConstants.bundle/app.config")"
WANT_API="$(node -p "require('../appVariants').resolveVariant().apiUrl")"
read -r BUILT_VARIANT BUILT_API BUILT_PASS BUILT_URLS <<< "$BUILT"
if [ "$BUILT_VARIANT" != "$VARIANT" ] || [ "$BUILT_API" != "$WANT_API" ]; then
  echo "Mix-up guard: built '$BUILT_VARIANT' ($BUILT_API), expected '$VARIANT' ($WANT_API). Not installed." >&2
  exit 66
fi
if [ "$VARIANT" != "local" ] && [ "$BUILT_PASS" = "pass" ]; then
  echo "Mix-up guard: production app must never carry the Mac tunnel pass. Not installed." >&2
  exit 66
fi
if [ "$VARIANT" != "local" ] && echo "$BUILT_URLS" | grep -q 'http://'; then
  echo "Mix-up guard: production app must never carry local LAN URLs ($BUILT_URLS). Not installed." >&2
  exit 66
fi
echo "Built app checked: $BUILT_VARIANT -> $BUILT_URLS ($BUILT_PASS)."

xcrun devicectl device install app --device "$DEVICE" "$APP"
echo "Installed Frenchiny ($VARIANT) on iPhone."
