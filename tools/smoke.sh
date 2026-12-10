#!/usr/bin/env bash
# End-to-end smoke test: boots the app and requests every main page as guest,
# customer and admin. Fails on any HTTP status other than the expected one.
set -u
BASE=${BASE:-http://127.0.0.1:8000}
FAIL=0
check() { # check <expected-status> <path> [cookiejar]
  local exp=$1 path=$2 jar=${3:-}
  local code
  code=$(curl -s -o /tmp/smoke-body -w '%{http_code}' ${jar:+-b $jar -c $jar} "$BASE$path")
  if [ "$code" != "$exp" ]; then
    echo "FAIL $code (want $exp) $path"; grep -m3 -iE "exception|error" /tmp/smoke-body | cut -c1-300; FAIL=1
  else
    echo "ok   $code $path"
  fi
}
login() { # login <jar> <login-page> <post-path> <email>
  local jar=$1
  curl -s -c $jar -b $jar "$BASE$2" -o /tmp/login-page
  local token; token=$(grep -o 'name="_token" value="[^"]*"' /tmp/login-page | head -1 | sed 's/.*value="//;s/"//')
  local res; res=$(curl -s -c $jar -b $jar -o /tmp/login-res -w '%{http_code} %{redirect_url}' -X POST "$BASE$3" --data-urlencode "_token=$token" --data-urlencode "email=$4" --data-urlencode "password=password")
  echo "login $4 -> $res"
  case "$res" in 302*) ;; *) grep -m3 -iE "exception|message" /tmp/login-res | cut -c1-300;; esac
}
csrf() { curl -s -b $1 -c $1 "$BASE$2" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }

echo "== Guest pages"
for p in / "/search?category=hotels" "/search?category=hotels&destination=Goa" "/search?category=flights&origin=Delhi&destination=Goa" \
         "/search?category=buses&origin=Delhi&destination=Manali" /planner /guides /partners "/partners/apply" "/partners/apply?type=sponsorship" \
         /destinations /about /contact /assistant /login /login/otp /register /admin/login \
         /privacy /terms /refund /cookies /disclaimer /affiliate-disclosure /cashback-terms /sponsor-terms /grievance \
         /sitemap.xml /robots.txt /llms.txt /llms-full.txt /up \
         /api/v1/app/config "/api/v1/search?category=hotels&destination=Goa" /api/v1/categories "/api/v1/cities?q=go" \
         /api/v1/destinations /api/v1/guides /api/v1/legal/privacy /api/v1/sponsored; do check 200 "$p"; done
check 302 /dashboard
check 401 /api/v1/trips

echo "== Partner application (listing) end to end"
J=/tmp/guest.jar; rm -f $J
T=$(csrf $J /partners/apply)
code=$(curl -s -o /dev/null -w '%{http_code}' -b $J -c $J -X POST "$BASE/partners/apply" --data-urlencode "_token=$T" \
  -d type=listing -d business_name=SmokeStay -d contact_name=Tester -d email=smoke@example.com -d phone=+919876543210 \
  -d city=Goa -d category=hotels -d accept_terms=1 -d company_website= \
  --data-urlencode "description=A small family run homestay near the beach with six rooms and breakfast.")
[ "$code" = 302 ] && echo "ok   302 partner apply" || { echo "FAIL $code partner apply"; FAIL=1; }

echo "== Customer pages"
U=/tmp/user.jar; rm -f $U; login $U /login /login user@trivcash.test
for p in /dashboard /dashboard/trips /dashboard/wallet /dashboard/cashback /dashboard/bookings /dashboard/saved /dashboard/referrals \
         /dashboard/withdrawals /dashboard/kyc /dashboard/notifications /dashboard/support /dashboard/profile; do check 200 "$p" $U; done
T=$(csrf $U /dashboard/trips)
loc=$(curl -s -o /dev/null -w '%{redirect_url}' -b $U -c $U -X POST "$BASE/dashboard/trips" --data-urlencode "_token=$T" \
  -d title="Smoke Goa" -d destination=Goa -d start_date=2030-01-10 -d end_date=2030-01-12 -d travellers=2 -d budget=20000)
TRIP=${loc#$BASE}
if [ -n "$TRIP" ] && [ "$TRIP" != "/dashboard/trips" ]; then
  T=$(csrf $U "$TRIP")
  curl -s -o /dev/null -b $U -c $U -X POST "$BASE$TRIP/items" --data-urlencode "_token=$T" -d day=1 -d type=stay -d title="Beach hotel" -d category=hotels -d est_cost=4000 -d booking_status=none
  for tab in itinerary budget checklist bookings; do check 200 "$TRIP?tab=$tab" $U; done
  pdf=$(curl -s -b $U -o /tmp/trip.pdf -w '%{http_code} %{content_type}' "$BASE$TRIP/pdf")
  case "$pdf" in "200 application/pdf"*) [ "$(head -c4 /tmp/trip.pdf)" = "%PDF" ] && echo "ok   trip PDF" || { echo "FAIL pdf body"; FAIL=1; };; *) echo "FAIL trip PDF: $pdf"; FAIL=1;; esac
  T=$(csrf $U "$TRIP")
  share=$(curl -s -o /dev/null -w '%{http_code}' -b $U -c $U -X POST "$BASE$TRIP/share" --data-urlencode "_token=$T" -d enabled=1)
  slug=$(curl -s -b $U "$BASE$TRIP" | grep -o '/t/[a-z0-9]\{16\}' | head -1)
  [ -n "$slug" ] && { check 200 "$slug"; check 200 "$slug/pdf"; } || { echo "FAIL share link ($share)"; FAIL=1; }
else
  echo "FAIL create trip (redirect: $loc)"; FAIL=1
fi

echo "== Admin pages"
A=/tmp/admin.jar; rm -f $A; login $A /admin/login /admin/login admin@trivcash.test
for p in /admin /admin/analytics "/admin/analytics?days=7" /admin/providers /admin/providers/create /admin/providers/1/edit /admin/networks /admin/cashback-rules \
         /admin/ai /admin/ai-providers /admin/ai-providers/create "/admin/ai-providers/create?preset=groq" /admin/ai-providers/1/edit \
         /admin/sponsors "/admin/sponsors?status=submitted" /admin/sponsors/listings /admin/seo-pages /admin/seo-pages/create \
         /admin/legal-pages /admin/legal-pages/terms/edit /admin/ops /admin/ops/errors "/admin/ops/errors?status=all" \
         /admin/settings /admin/integrations /admin/users /admin/staff /admin/kyc /admin/bookings /admin/cashbacks /admin/withdrawals \
         /admin/offers /admin/destinations /admin/reviews /admin/support /admin/contact /admin/notifications /admin/audit /admin/guide; do check 200 "$p" $A; done
APP=$(curl -s -b $A "$BASE/admin/sponsors?status=draft" | grep -o '/admin/sponsors/[0-9a-f-]\{36\}' | head -1)
[ -n "$APP" ] && check 200 "$APP" $A || { echo "FAIL find sponsor application"; FAIL=1; }

exit $FAIL
