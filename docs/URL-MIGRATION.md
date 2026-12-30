# Swapna Art Hub – URL Migration (Wix → WordPress)

This guide walks through migrating the Swapna Art Hub website from Wix to WordPress without losing search engine rankings. When URLs change, old links from Google, social media, and other sites must redirect to the new URLs.

---

## 1. Auditing the Existing Wix Site URLs

Before migrating, build a complete list of all pages and URLs on the Wix site.

### Method 1: Sitemap export

1. Visit `https://www.swapnaarthub.com/sitemap.xml` on the **Wix** site (before migration)
2. Save the page source
3. Extract all `<loc>` URLs — these are your existing pages

```bash
# Extract URLs from a saved sitemap.xml
grep -oP '(?<=<loc>)[^<]+' sitemap.xml > wix-urls.txt
cat wix-urls.txt
```

### Method 2: Screaming Frog (recommended for thoroughness)

1. Download [Screaming Frog SEO Spider](https://www.screamingfrog.co.uk/seo-spider/) (free up to 500 URLs)
2. Enter `https://www.swapnaarthub.com` and click **Start**
3. Export → **Export All** → CSV
4. Filter to Status Code 200 and save the URL column

### Method 3: Google Search Console

1. Log in to [Google Search Console](https://search.google.com/search-console)
2. Go to **Coverage** (or **Indexing → Pages**)
3. Export the list of indexed pages

### What to record

For each URL, note:
- Full URL
- Page title
- Type (home, gallery page, product, contact, etc.)
- Google ranking (if significant)

---

## 2. URL Pattern Mapping (Wix → WordPress)

Wix uses different URL structures than WordPress. Map each Wix pattern to its WordPress equivalent:

### Standard page mapping

| Wix URL | WordPress URL | Notes |
|---------|--------------|-------|
| `https://www.swapnaarthub.com/` | `https://www.swapnaarthub.com/` | Home page – no redirect needed |
| `https://www.swapnaarthub.com/about` | `https://www.swapnaarthub.com/about/` | Trailing slash added |
| `https://www.swapnaarthub.com/contact` | `https://www.swapnaarthub.com/contact/` | |
| `https://www.swapnaarthub.com/gallery` | `https://www.swapnaarthub.com/gallery/` | |

### Wix product/artwork URLs

Wix often uses these patterns for shop items:

| Wix URL pattern | WordPress URL | Notes |
|-----------------|--------------|-------|
| `https://www.swapnaarthub.com/product-page/artwork-name` | `https://www.swapnaarthub.com/shop/artwork-name/` | Products moved to /shop/ |
| `https://www.swapnaarthub.com/shop` | `https://www.swapnaarthub.com/shop/` | Shop index |

### Wix blog URLs (if applicable)

| Wix URL pattern | WordPress URL |
|-----------------|--------------|
| `https://www.swapnaarthub.com/post/post-title` | `https://www.swapnaarthub.com/blog/post-title/` |
| `https://www.swapnaarthub.com/blog` | `https://www.swapnaarthub.com/blog/` |

### Pages that may not need redirects

Some Wix system pages (member login, booking, etc.) have no WordPress equivalent. These should redirect to the homepage or most relevant page.

---

## 3. Adding Redirects Using the Redirection Plugin

The **Redirection** plugin is installed by the setup script. It manages 301 redirects (permanent redirects that transfer SEO value).

### Setup: First run

1. Log in to **wp-admin**
2. Go to **Tools → Redirection**
3. If prompted, click **Start Setup** and follow the wizard
4. At the end, click **Finish Setup**

### Adding a single redirect

1. Go to **Tools → Redirection**
2. At the top, in the **Add new redirection** section:
   - **Source URL**: the old Wix path (just the path, not the full domain)
   - **Target URL**: the new WordPress URL (full URL or just the path)
   - **Group**: select `Redirections`
3. Click **Add Redirect**

**Example:**

| Field | Value |
|-------|-------|
| Source URL | `/product-page/blue-lotus-mandala` |
| Target URL | `/shop/blue-lotus-mandala/` |

### Adding redirects in bulk (CSV import)

For many redirects at once:

1. Create a CSV file with two columns: `source,target`

```csv
/product-page/blue-lotus-mandala,/shop/blue-lotus-mandala/
/product-page/golden-sun-mandala,/shop/golden-sun-mandala/
/about-me,/about/
/gallery-1,/gallery/
/shop,/shop/
```

2. In **Tools → Redirection**, click **Import/Export**
3. Click **Import** and choose your CSV file
4. Click **Import File**

---

## 4. The SAH Redirects Admin Page

The custom `swapnaarthub-core` plugin provides a dedicated **SAH Redirects** page in wp-admin for managing migration redirects from the Wix site.

### Accessing it

1. Log in to **wp-admin**
2. Look for **SAH → Redirects** in the left menu (or under **Tools → SAH Redirects**)

### Features

- **Bulk import** – paste a list of Wix → WordPress URL pairs and import them all at once
- **Status overview** – see which redirects have been hit and how many times
- **Export** – download the redirect list as CSV for documentation
- **Test mode** – verify a redirect rule without making it live

### Adding redirects from the SAH page

1. Go to **SAH → Redirects**
2. In the text area, enter redirect pairs (one per line):
   ```
   /product-page/artwork-name /shop/artwork-name/
   /old-gallery /gallery/
   ```
3. Click **Import Redirects**

The redirects are stored in the Redirection plugin's database and take effect immediately.

---

## 5. Testing Redirects with curl

After adding redirects, verify each one works correctly.

### Test a single redirect

```bash
# -I: show headers only
# -L: follow redirects
# -s: silent
curl -IsL https://www.swapnaarthub.com/product-page/blue-lotus-mandala
```

Expected output should contain:
```
HTTP/2 301
location: https://www.swapnaarthub.com/shop/blue-lotus-mandala/
...
HTTP/2 200
```

The `301` status code confirms the permanent redirect, and the final `200` confirms the destination page exists.

### Test without following redirects (verify the 301)

```bash
curl -Is https://www.swapnaarthub.com/product-page/blue-lotus-mandala | head -5
```

Expected:
```
HTTP/2 301
location: https://www.swapnaarthub.com/shop/blue-lotus-mandala/
```

### Batch test all redirects

Create a script to test all redirects from your mapping:

```bash
#!/bin/bash
DOMAIN="https://www.swapnaarthub.com"
FAIL=0

test_redirect() {
  local SRC="$1"
  local EXPECTED_DEST="$2"
  local STATUS
  local LOCATION

  STATUS=$(curl -Is "${DOMAIN}${SRC}" | head -1 | awk '{print $2}')
  LOCATION=$(curl -Is "${DOMAIN}${SRC}" | grep -i '^location:' | tr -d '\r' | awk '{print $2}')

  if [[ "${STATUS}" == "301" && "${LOCATION}" == *"${EXPECTED_DEST}"* ]]; then
    echo "  PASS  ${SRC} → ${EXPECTED_DEST}"
  else
    echo "  FAIL  ${SRC} (status: ${STATUS}, location: ${LOCATION}, expected: ${EXPECTED_DEST})"
    FAIL=$(( FAIL + 1 ))
  fi
}

test_redirect "/product-page/blue-lotus-mandala"  "/shop/blue-lotus-mandala/"
test_redirect "/about-me"                          "/about/"
test_redirect "/gallery-1"                         "/gallery/"

echo ""
if [[ "${FAIL}" -eq 0 ]]; then
  echo "All redirects passed!"
else
  echo "${FAIL} redirect(s) failed."
  exit 1
fi
```

---

## 6. Google Search Console: Submit Updated Sitemap

After migration, tell Google about the new URLs by submitting the WordPress sitemap.

### 1. Find your sitemap URL

WordPress with RankMath generates a sitemap at:

```
https://www.swapnaarthub.com/sitemap_index.xml
```

Verify it loads in your browser before submitting.

### 2. Submit to Google Search Console

1. Go to [Google Search Console](https://search.google.com/search-console)
2. Select your property (`www.swapnaarthub.com`)
3. In the left menu, click **Sitemaps**
4. In the **Add a new sitemap** field, enter:
   ```
   sitemap_index.xml
   ```
5. Click **Submit**

Google will start crawling the new URLs within a few days.

### 3. Check for crawl errors

After submission:
1. Wait 48–72 hours
2. Go to **Search Console → Coverage** (or **Indexing → Pages**)
3. Look for any 404 errors or redirect chains
4. Fix any missing redirects

### 4. Remove old Wix sitemap

If the Wix site's sitemap was previously submitted, remove it:
1. In Search Console → Sitemaps
2. Find the old Wix sitemap URL
3. Click the three-dot menu → **Remove sitemap**

---

## 7. Monitoring 404s After Migration

404 errors after migration indicate missing redirects. Monitor them closely in the first 2–4 weeks.

### Method 1: Redirection plugin

The Redirection plugin automatically logs 404s:

1. Go to **Tools → Redirection**
2. Click the **404s** tab
3. You will see a list of URLs that returned 404 errors, along with how many times they were requested

For each significant 404 (more than a few hits), add a redirect:
- Click the URL in the list
- Click **Add Redirect**
- Set the target URL
- Click **Save**

### Method 2: Nginx logs

```bash
# Find 404 errors in Nginx access log
docker compose exec nginx grep '" 404 ' /var/log/nginx/access.log | awk '{print $7}' | sort | uniq -c | sort -rn | head -20
```

### Method 3: Google Search Console

1. Go to **Search Console → Coverage** (or **Indexing → Pages**)
2. Click **Not found (404)**
3. Review the list of URLs that Google tried to crawl and got 404s
4. Add redirects for any that have external links or search rankings

### Redirect monitoring checklist

Run this checklist in weeks 1, 2, 3, and 4 after migration:

- [ ] Check Redirection plugin's 404 log
- [ ] Check Nginx error log for 404s
- [ ] Review Google Search Console → Coverage for new 404s
- [ ] Add any missing redirects found
- [ ] Verify site traffic in Google Analytics has not dropped unexpectedly
- [ ] Check top 10 Wix URLs are redirecting correctly

### Expected timeline

| Week | Expected behaviour |
|------|-------------------|
| 1 | High 404 rate while Googlebot re-crawls old Wix URLs |
| 2–3 | 404s decrease as Google updates its index |
| 4–6 | Most old URLs now show correct redirects in Google search results |
| 2–3 months | Full transition complete; rankings stabilised |

> Rankings may temporarily dip during migration. This is normal. Well-configured 301 redirects recover most ranking signals within 2–3 months.
