#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Coverage audit for parse_wayback_store_pages.py.

Picks a stratified sample of app and sub pages: every kind / layout / year / language / page-size
combination, plus pages with rarer features (free games, coming soon, age ratings, awards,
discounts, mods, legacy videos, achievements, DLC lists, Mac/Linux requirements, ...).
Every sampled page is re-parsed in memory and checked two ways:

  1. Text / links / images: the visible text, external links and product images on the page
     that do NOT appear anywhere in what the parser extracted. Text repeated on many pages of
     the same layout (and language) is interface chrome and is ignored.
  2. Structure: each section is counted on the page and compared with the parsed record
     (developer / publisher / genre links, language grid rows, Minimum / Recommended
     requirement blocks and each requirement line, Mac / Linux requirements, achievement count
     and icons, screenshots, legal text, description, release date, rating, metascore,
     purchase boxes, platforms, DLC rows, package contents, bundle totals).

    python audit_store_parse.py                            # 1500 apps + 700 subs
    python audit_store_parse.py --apps 300 --subs 150
    python audit_store_parse.py --all                      # every page
    python audit_store_parse.py --ids app:220 sub:448

Read-only: it re-parses the saved pages in memory and writes only into
parsed_store_pages/audit/.
"""
import argparse
import html as htmlmod
import os
import random
import re
import sys
from collections import Counter, defaultdict
from concurrent.futures import ProcessPoolExecutor

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, SCRIPT_DIR)
import parse_wayback_store_pages as P  # noqa: E402

OUT = os.path.join(SCRIPT_DIR, "parsed_store_pages")

# whole sub-trees that are site chrome, never product data
SKIP_IDS = re.compile(r"^(global_header|footer|footer_text|footer_logo|v4headerBar|col_left|global_area_search|"
                      r"global_area_browse|global_area_browse_list|global_area_gift_left|cart_status_row|"
                      r"cart_status_data|global_hover|global_hover_content|store_header|store_nav_area|"
                      r"recommended_block|recommended_block_content|searchform|language_dropdown|"
                      r"account_dropdown|footer_genre_dropdown|footer_category_dropdown|store_search|"
                      r"foryou_flyout|genre_flyout|store_controls|header_notification_area|"
                      r"secondary_header|secondary_header_title|ModalContentContainer|"
                      r"steam_curators_block|latest_news_display|latest_updates_display|"
                      r"app_reviews_hash|review_histogram|reviews_filter_options|ReportAppBtn|"
                      r"queueActionsCtn|cart_status_flag|global_actions|store_header_content|gotSteamModal|"
                      r"got_steam_box|EmbedModal|widget_create|change_language_large|game_area_metalink)$")
SKIP_CLASSES = {"globalHeadBar", "globalHeadBar_logo", "leftMenu_2", "footer", "footer_content",
                "popup_block", "popup_body", "popup_menu", "hover", "share", "menuitemdiv",
                "responsive_header", "responsive_local_menu", "home_page_gutter", "store_nav",
                "user_reviews_header", "review_ctn", "steam_curators_block", "game_area_already_owned",
                "queue_actions_ctn", "page_bg", "responsive_page_menu_ctn", "mainmenu_contents",
                "supernav_container", "breadcrumbs", "apphub_OtherSiteInfo", "store_horizontal_autoslider",
                "block_responsive_horizontal_scroll", "recommendation_reasons", "glance_tags_ctn",
                # Steam user reviews (Dec 2013+), wishlist / share buttons, "recommended" capsules:
                # not product data for the CMS
                "review_box", "demo_area_button", "small_cap", "headerBar", "headerLinks",
                "game_purchase_discount_countdown", "user_reviews_filter_bar", "user_reviews_container"}


def walk_content(doc):
    """[(path, text)] for text directly inside a node, and the <a> nodes, skipping chrome sub-trees."""
    out, anchors = [], []

    def rec(n, path):
        for c in n.children:
            if isinstance(c, str):
                t = P.norm(c)
                if len(re.sub(r"\W", "", t)) >= 2:
                    out.append((" > ".join(path[-3:]) or n.tag, t))
                continue
            if c.tag in ("script", "style", "head", "noscript", "select", "option", "title"):
                continue
            if c.tag == "form" and not c.get("name", "").startswith("add_to_cart"):
                continue
            if SKIP_IDS.match(c.get("id", "")) or (c.classes & SKIP_CLASSES):
                continue
            if c.tag == "a":
                anchors.append(c)
            label = c.get("id") or ".".join(sorted(c.classes)[:2])
            rec(c, path + ([f"{c.tag}#{label}" if c.get("id") else f"{c.tag}.{label}"] if label else []))

    rec(doc.root, [])
    return out, anchors


def flatten(v, parts):
    if isinstance(v, dict):
        for x in v.values():
            flatten(x, parts)
    elif isinstance(v, list):
        for x in v:
            flatten(x, parts)
    elif v is not None:
        parts.append(str(v))
    return parts


def haystack(v):
    hs = " \n ".join(flatten(v, []))
    hs = htmlmod.unescape(re.sub(r"<[^>]+>", " ", hs))
    return re.sub(r"\s+", " ", hs).lower()


def covered(text, hs):
    t = re.sub(r"\s+", " ", htmlmod.unescape(text)).strip().lower()
    t = t.strip(" :,.|-*()[]!：")
    if not t or t in hs:
        return True
    if re.fullmatch(r"[^:：]{1,40}[:：]\s*(.+)", t):          # "Release Date: Nov 18, 2001"
        return covered(re.split(r"[:：]", t, 1)[1], hs)
    parts = [x.strip(" .*") for x in re.split(r",|;|、", t) if x.strip(" .*")]
    if len(parts) > 1:                                         # "English, French, German"
        return all(p in hs for p in parts)
    return False


# =============================================================================
# Structural checks
# =============================================================================
def _keys(names):
    return {P.name_key(P.clean_name(n)) for n in names}


def structural(typ, pid, rec, doc, raw, anchors):
    """[(check, detail)] for sections present on the page but missing / short in the record."""
    out = []
    det = rec.get("details") or {}
    ex = rec.get("extras") or {}

    def bad(check, detail=""):
        out.append((check, str(detail)[:160]))

    # ---- developer / publisher / genre / franchise links ----------------------------------------
    devs = _keys(d["name"] for d in det.get("developers", []))
    pubs = _keys(d["name"] for d in det.get("publishers", []))
    slugs = {(g.get("slug") or "").lower() for g in det.get("genres", [])} | \
            {str(g.get("legacy_id")) for g in det.get("genres", []) if g.get("legacy_id") is not None}
    for a in anchors:
        href = a.get("href")
        role = P.link_role(href)
        name = P.clean_name(a.text(" "))
        if not role or not name:
            continue
        k = P.name_key(name)
        if role == "developer" and k not in devs and k not in pubs:
            bad("developer_link_not_extracted", name)
        elif role == "publisher" and k not in pubs and k not in devs:
            bad("publisher_link_not_extracted", name)
        elif role == "genre":
            m = re.search(r"/genre(?:featured)?/([^/?#]+)", href) or re.search(r"[?&]genre=(\d+)", href)
            if m and P.unquote(m.group(1)).lower() not in slugs:
                bad("genre_link_not_extracted", P.unquote(m.group(1)))
        elif role == "franchise" and not (det.get("franchise") and (
                P.name_key(det["franchise"]) in k or
                P.name_key(det["franchise"]).replace(" ", "") in P.unquote(href).lower().replace("%20", ""))):
            # link text varies: "Mafia Franchise", "Check out the entire Mafia Franchise on Steam", "See all"
            bad("franchise_not_extracted", name)

    # ---- languages ---------------------------------------------------------------------------------
    got_langs = {P.canon_language(l["name"]) for l in det.get("languages", []) if l.get("name")} - {None}
    for t in doc.by_class("game_language_options"):
        for i, tr in enumerate(t.iter("tr")):
            cells = [c for c in tr.children if isinstance(c, P.Node) and c.tag in ("th", "td")]
            if i == 0 or len(cells) < 2:
                continue
            nm = P.norm(re.sub(r"#lang_", "", P.norm(cells[0].text(" ")), flags=re.I).split("*")[0])
            if not nm or nm.startswith("("):
                continue
            c = P.canon_language(nm)
            if c is None:
                bad("language_name_unknown", nm)
            elif c not in got_langs:
                bad("language_row_not_extracted", nm)
            else:
                flags = [bool(list(x.iter("img"))) or P.norm(x.text(" ")).lower() in ("x", "✔", "✓")
                         for x in cells[1:4]]
                same = [l for l in det["languages"] if P.canon_language(l["name"]) == c]
                union = [max((l.get(k) or 0) for l in same) for k in ("interface", "full_audio", "subtitles")]
                # a language listed twice is merged (flags OR-ed) on output, so compare per-row flags with the union
                if flags and any(l.get("interface") is not None for l in same) and \
                        any(int(f) > u for f, u in zip(flags, union)):
                    bad("language_flags_differ", f"{nm} page={flags} parsed={union}")
    if re.search(r"<b>\s*(Languages|Langues|Sprachen|Idiomas|Lingue|Языки|ภาษา)\s*:\s*</b>\s*(?!<br|</p|</div|</span)\S", raw)             and not det.get("languages"):
        bad("languages_label_but_none_extracted")

    # ---- system requirements -----------------------------------------------------------------------
    if typ == "app":
        sr = rec.get("sysreq") or {}
        sro = rec.get("sysreq_other") or {}
        sr_hs = haystack(sr)
        blocks = doc.by_id("game_area_sys_req") + doc.by_class("sysreq_content")
        n = doc.first_id("sys_req_content")
        if n is not None:
            blocks.append(n)
        for b in blocks:
            h2 = next(b.iter("h2"), None)
            htxt = (h2.text(" ") if h2 is not None else "") + " " + " ".join(i.get("src") for i in (h2.iter("img") if h2 is not None else []))
            htxt += " " + " ".join(" ".join(s.classes) for s in (h2.iter("span") if h2 is not None else []))
            os_ = b.get("data-os") or ("mac" if re.search(r"\bmac\b|os x|platform_mac", htxt, re.I) else
                                       "linux" if re.search(r"linux|steamos", htxt, re.I) else "win")
            heads = {P.sysreq_heading(x.text(" ")) for x in list(b.iter("strong")) + list(b.iter("b")) + list(b.iter("p"))} - {None}
            have = set(sr) if os_ == "win" else set(sro.get(os_, {}))
            for h in heads - have:
                bad(f"sysreq_{os_}_{h}_missing")
            if os_ != "win" and not sro.get(os_) and b.text(" ").strip():
                bad(f"sysreq_{os_}_block_missing")
            if os_ == "win":
                for li in b.iter("li"):
                    if any(x is not li for x in li.iter("li")):
                        continue
                    st = next(li.iter("strong"), None) or next(li.iter("b"), None)
                    txt = P.norm(li.text(" "))
                    val = P.norm(txt[len(P.norm(st.text(" "))):]).lstrip(":： ") if st is not None else txt
                    if val and not covered(val, sr_hs):
                        bad("sysreq_line_not_extracted", txt[:100])
        if blocks and not sr and any(P.norm(b.text(" ")) for b in blocks):
            bad("sysreq_block_but_none_extracted")

    # ---- achievements --------------------------------------------------------------------------------
    blk = next(iter(doc.by_class("communitylink_achievement_inner") + doc.by_class("communitylink_achievementblock")), None)
    if blk is not None:
        if ex.get("achievements_count") is None:
            bad("achievement_count_missing")
        imgs = {P.basename_noquery(i.get("src")) for i in blk.iter("img") if "/images/apps/" in i.get("src")}
        got = {x["filename"] for x in ex.get("achievement_icons") or []}
        if imgs - got:
            bad("achievement_icons_missing", len(imgs - got))
    elif re.search(r"Steam Achievements</|ico_achievements", raw) and typ == "app" and \
            re.search(r"Includes\s+\d+\s+Steam Achievements", raw) and ex.get("achievements_count") is None:
        bad("achievement_count_missing_noblock")

    # ---- simple presence checks ----------------------------------------------------------------------
    if typ == "app":
        ss = set(re.findall(r"(?:gfx|steam)/apps/%d/(ss_[0-9a-f]{40})" % pid, raw))
        if ss - set(rec.get("screenshots", [])):
            bad("screenshots_missing", len(ss - set(rec.get("screenshots", []))))
    lg = doc.first_id("game_area_legal")
    if lg is not None and P.norm(lg.text(" ")) and not ex.get("legal_html"):
        bad("legal_missing")
    dsc = doc.first_id("game_area_description")
    if dsc is not None and len(P.norm(dsc.text(" "))) > 40 and not rec.get("description_html"):
        bad("description_missing")
    if det.get("release_raw") and not rec.get("release_date"):
        bad("release_date_unparsed", det["release_raw"])
    if re.search(r"/ratings/(esrb|pegi|usk|bbfc|oflc|cero|dejus|crl)", raw, re.I) and not rec.get("rating"):
        bad("rating_missing")
    ms = doc.first_id("game_area_metascore")
    if ms is not None and re.search(r"\b\d{2,3}\b", ms.text(" ")) and rec.get("metascore") is None:
        bad("metascore_missing")
    if not rec.get("title"):
        bad("title_missing")

    pkgs = rec.get("packages") if typ == "app" else rec.get("purchase")
    nboxes = len([b for b in doc.by_class("game_area_purchase_game")
                  if not any(x.get("id") == "game_area_dlc_expanded" for x in P._ancestors(b))])
    if nboxes and len(pkgs or []) < nboxes:
        bad("purchase_boxes_short", f"page={nboxes} parsed={len(pkgs or [])}")
    for b in (pkgs or []):
        if b.get("price_raw") and b.get("price") is None and re.search(r"\d", b["price_raw"]):
            bad("price_unparsed", b["price_raw"])
    if typ == "app":
        pb = next(iter(doc.by_class("game_area_purchase_game")), None)
        if pb is not None and (re.search(r'class="platform_img (win|mac|linux)', doc.outer_html(pb))) and not ex.get("platforms"):
            bad("platforms_missing")
        dl = {int(m) for m in re.findall(r'game_area_dlc_row[^>]*?(?:data-ds-appid="|href="[^"]*/app/)(\d+)', raw)} - {pid}
        got = {d["appid"] for d in ex.get("dlc", [])}
        if dl - got:
            bad("dlc_rows_missing", len(dl - got))
    else:
        got = {a["appid"] for a in rec.get("apps", [])}
        rows = doc.by_class("tab_row") + doc.by_class("tab_item") + doc.by_class("global_area_tabs_item")
        missing = []
        for row in rows:
            cands = {int(x) for x in re.findall(r"(?:/app/|gfx/apps/|data-ds-appid=\")(\d+)", doc.outer_html(row))}
            if cands and not cands & got:
                missing.append(sorted(cands))
        if len(rec.get("apps", [])) < len(rows):
            bad("package_rows_short", f"page rows={len(rows)} parsed={len(rec.get('apps', []))}")
        missing += [[int(m)] for m in re.findall(r'<tr[^>]+id="row_(\d+)"', raw) if int(m) not in got]
        if missing:
            bad("package_apps_missing", missing[:10])
        t = rec.get("totals") or {}
        if (doc.by_class("package_totals_row") or doc.first_id("col_package_subTotals") is not None):
            pp = t.get("package_price") or t.get("cost_to_you")
            if pp and P.parse_money(pp)[1] is None:
                bad("bundle_price_unparsed", pp)
            rows = doc.by_class("package_totals_row")
            last = next((n for n in rows[-1].iter() if "price" in n.classes), None) if len(rows) > 1 else None
            if not pp and last is not None and re.search(r"\d", last.text(" ")):
                bad("bundle_price_missing")
    return out


# =============================================================================
def audit_page(job):
    typ, pid, path, url = job
    try:
        with open(path, "rb") as f:
            raw = P.decode_page(f.read())
        rec = P.parse_app_page(raw, pid, url) if typ == "app" else P.parse_sub_page(raw, pid, url)
        doc = P.Doc(raw)
        segs, anchors = walk_content(doc)
        hs = haystack(rec)
        segs = [(where, t, covered(t, hs)) for where, t in segs]
        struct = structural(typ, pid, rec, doc, raw, anchors)
        miss_links = []
        for m in re.finditer(r'<a\b[^>]*href="([^"]+)"', raw, re.I):
            href = htmlmod.unescape(m.group(1))
            if not re.match(r"https?://", href) or re.search(
                    r"steampowered\.com|steamcommunity\.com|valvesoftware|adobe\.com|archive\.org|steamstatic|"
                    r"akamai|facebook|twitter|reddit|digg|google|youtube\.com/user|w3\.org|valvesoftware",
                    href, re.I):
                continue
            if P.drop_tracking(href).lower() not in hs and href.lower() not in hs:
                miss_links.append(href)
        miss_imgs = []
        folder = "apps" if typ == "app" else "subs"
        known = set(rec.get("images", {})) | set(rec.get("screenshots", []))
        for m in re.finditer(r'(?:gfx|steam)/' + folder + r'/' + str(pid) +
                             r'/((?:extras/)?[^"\'?#\s)]+\.(?:jpg|jpeg|png|gif))', raw, re.I):
            fn = m.group(1)
            base = os.path.basename(fn)
            if base in known or fn in known or any(base.startswith(s) for s in rec.get("screenshots", [])):
                continue
            if fn not in miss_imgs:
                miss_imgs.append(fn)
        return {"ok": True, "segs": segs, "struct": struct, "links": sorted(set(miss_links)), "imgs": miss_imgs,
                "title": rec.get("title"), "kind": rec.get("kind", "")}
    except Exception as e:
        return {"ok": False, "error": f"{type(e).__name__}: {e}"}


FLAG_RX = (("free", r"free to play|play game</|>\s*free\s*<|free demo|price.{0,40}free"),
           ("comingsoon", r"game_area_comingsoon|coming soon|pre-?purchase|pre-?load"),
           ("rating", r"/ratings/(esrb|pegi|usk)"),
           ("awards", r"awardsdefault|>awards<|game_area_awards"),
           ("discount", r"discount_pct|discount_original_price"),
           ("metascore", r"game_area_metascore\"?>\s*<?[^<]{0,40}\d"),
           ("earlyaccess", r"early access"),
           ("dlclist", r"game_area_dlc_row|dlc_header|downloadable content for this game"),
           ("drm", r"drm_notice|3rd-party drm|third-party drm|eula"),
           ("video", r"\.flv|highlight_movie|webm"),
           ("legal", r"game_area_legal"),
           ("achievements", r"communitylink_achievement|steam achievements"),
           ("reviews", r"game_area_reviews"),
           ("mod", r"ico_mod_hl"),
           ("macreq", r"platform_mac|data-os=\"mac\""),
           ("linuxreq", r"platform_linux|data-os=\"linux\""),
           ("langgrid", r"game_language_options"),
           ("multidev", r"(developer=[^\"]+\"[^<]*</a>\s*,\s*<a[^>]+developer=)"),
           ("bundle", r"package_totals_row|col_package_subtotals"))


def pick_sample(report, n_apps, n_subs, seed, everything=False):
    rnd = random.Random(seed)
    rows = [r for r in report if r["layout"] not in ("from_app_page", "from_parent_page") and r.get("file")]
    for r in rows:
        r["year"] = r["capture_ts"][:4]
        r["en"] = "en" if r["page_language"] == "english" else "xx"
        r["flags"] = set()
        try:
            r["size"] = os.path.getsize(r["file"])
        except OSError:
            r["size"] = 0
    for typ in ("app", "sub"):
        sizes = sorted(r["size"] for r in rows if r["type"] == typ)
        cuts = [sizes[int(len(sizes) * q / 8)] for q in range(1, 8)] if sizes else []
        for r in rows:
            if r["type"] == typ:
                r["sizeb"] = sum(1 for c in cuts if r["size"] >= c)
    if everything:
        return rows
    for r in rows:
        try:
            with open(r["file"], "rb") as f:
                low = f.read().decode("utf-8", "replace").lower()
        except OSError:
            continue
        for flag, rx in FLAG_RX:
            if re.search(rx, low):
                r["flags"].add(flag)
    picked = []
    for typ, n in (("app", n_apps), ("sub", n_subs)):
        pool = [r for r in rows if r["type"] == typ]
        chosen, ids = [], set()

        def take(r):
            if id(r) not in ids:
                ids.add(id(r))
                chosen.append(r)

        strata = defaultdict(list)
        for r in pool:
            strata[(r["kind"], r["layout"], r["year"], r["en"], r["sizeb"])].append(r)
        for key in sorted(strata):
            take(rnd.choice(strata[key]))
        # each page language and each rare feature at least 8 times
        for attr, vals in (("page_language", {r["page_language"] for r in pool}),
                           ("flags", {f for r in pool for f in r["flags"]})):
            for v in sorted(vals):
                hit = (lambda r: v in r["flags"]) if attr == "flags" else (lambda r: r["page_language"] == v)
                cands = [r for r in pool if hit(r) and id(r) not in ids]
                rnd.shuffle(cands)
                for r in cands[:max(0, 8 - sum(1 for c in chosen if hit(c)))]:
                    take(r)
        # top up evenly across size buckets
        by_size = defaultdict(list)
        for r in pool:
            if id(r) not in ids:
                by_size[r["sizeb"]].append(r)
        for v in by_size.values():
            rnd.shuffle(v)
        b = 0
        while len(chosen) < n and any(by_size.values()):
            if by_size[b % 8]:
                take(by_size[b % 8].pop())
            b += 1
        picked += chosen
    return picked


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--apps", type=int, default=1500)
    ap.add_argument("--subs", type=int, default=700)
    ap.add_argument("--seed", type=int, default=2013)
    ap.add_argument("--all", action="store_true", help="audit every saved page")
    ap.add_argument("--ids", nargs="*")
    ap.add_argument("--workers", type=int, default=max(1, (os.cpu_count() or 2) - 1))
    args = ap.parse_args()

    with open(os.path.join(OUT, "parse_report.tsv"), encoding="utf-8") as f:
        hdr = f.readline().rstrip("\n").split("\t")
        report = [dict(zip(hdr, ln.rstrip("\n").split("\t"))) for ln in f]
    report = [r for r in report if r.get("id", "").isdigit()]
    if args.ids:
        want = {(x.split(":")[0], x.split(":")[1]) for x in args.ids}
        sample = pick_sample([r for r in report if (r["type"], r["id"]) in want], 0, 0, args.seed, everything=True)
    else:
        sample = pick_sample(report, args.apps, args.subs, args.seed, everything=args.all)

    manifests = {}
    for d in ("wayback_store_pre2014", "wayback_store_missing"):
        for k, v in P.load_manifest(os.path.join(SCRIPT_DIR, d)).items():
            manifests.setdefault(k, v)
    jobs = []
    for r in sample:
        url = re.sub(r"^https?://web\.archive\.org/web/\d+[a-z_]*/", "",
                     manifests.get((r["type"], int(r["id"])), {}).get("wayback_url", ""))
        jobs.append((r["type"], int(r["id"]), r["file"], url))
    print(f"Auditing {len(jobs)} pages ({sum(1 for j in jobs if j[0] == 'app')} apps, "
          f"{sum(1 for j in jobs if j[0] == 'sub')} subs) with {args.workers} workers", flush=True)
    with ProcessPoolExecutor(max_workers=args.workers) as ex:
        results = list(ex.map(audit_page, jobs, chunksize=8))

    # chrome = text on >= 35% of the sampled pages of the same layout, or of the same layout + language
    groups = defaultdict(list)
    for r, res in zip(sample, results):
        if res["ok"]:
            groups[("L", r["layout"])].append(res)
            groups[("LL", r["layout"], r["page_language"])].append(res)
    chrome = {}
    for key, rs in groups.items():
        if len(rs) < 4:
            continue
        cnt = Counter()
        for res in rs:
            cnt.update({t.lower() for _, t, _ in res["segs"]})
        lim = max(3, int(len(rs) * 0.35 + 0.999))
        chrome[key] = {t for t, n in cnt.items() if n >= lim}

    os.makedirs(os.path.join(OUT, "audit"), exist_ok=True)
    agg, agg_ex = Counter(), defaultdict(list)
    sagg, sagg_ex, spages = Counter(), defaultdict(list), defaultdict(set)
    lines, summary, errors = [], [], []
    for r, res in zip(sample, results):
        if not res["ok"]:
            errors.append(f"{r['type']} {r['id']}: {res['error']}")
            continue
        ch = chrome.get(("L", r["layout"]), set()) | chrome.get(("LL", r["layout"], r["page_language"]), set())
        miss = [(w, t) for w, t, ok in res["segs"] if not ok and t.lower() not in ch]
        for w, t in miss:
            key = (r["type"], r["layout"], " > ".join(w.split(" > ")[-2:]))
            agg[key] += 1
            if len(agg_ex[key]) < 5:
                agg_ex[key].append(f"{r['type']} {r['id']} ({r['page_language']}): {t[:110]}")
        for check, detail in res["struct"]:
            key = (r["type"], check)
            sagg[key] += 1
            spages[key].add(r["id"])
            if len(sagg_ex[key]) < 8:
                sagg_ex[key].append(f"{r['type']} {r['id']} ({r['layout']}, {r['page_language']}): {detail}")
        summary.append((r, len(miss), len(res["struct"]), len(res["links"]), len(res["imgs"])))
        if miss or res["struct"] or res["links"] or res["imgs"]:
            lines.append(f"\n===== {r['type']} {r['id']}  kind={res['kind']} layout={r['layout']} year={r['year']} "
                         f"lang={r['page_language']} size={r['size']} flags={','.join(sorted(r['flags']))}")
            lines.append(f"      title={res['title']!r}  file={r['file']}")
            for check, detail in res["struct"]:
                lines.append(f"  CHECK {check}  {detail}")
            for w, t in miss:
                lines.append(f"  TEXT  [{w}]  {t[:200]}")
            for h in res["links"]:
                lines.append(f"  LINK  {h[:200]}")
            for i in res["imgs"]:
                lines.append(f"  IMG   {i}")

    adir = os.path.join(OUT, "audit")
    with open(os.path.join(adir, "audit_pages.txt"), "w", encoding="utf-8") as f:
        f.write("Per page: failed structural checks, and text / links / product images the parser did NOT extract\n")
        f.write("\n".join(lines) + "\n")
    with open(os.path.join(adir, "audit_structural.txt"), "w", encoding="utf-8") as f:
        f.write("occurrences\tpages\ttype\tcheck\texamples\n")
        for key, n in sagg.most_common():
            f.write(f"{n}\t{len(spages[key])}\t{key[0]}\t{key[1]}\t" + " || ".join(sagg_ex[key]) + "\n")
    with open(os.path.join(adir, "audit_by_section.txt"), "w", encoding="utf-8") as f:
        f.write("count\ttype\tlayout\tsection\texamples\n")
        for key, n in agg.most_common():
            f.write(f"{n}\t{key[0]}\t{key[1]}\t{key[2]}\t" + " || ".join(agg_ex[key]) + "\n")
    with open(os.path.join(adir, "audit_sample.tsv"), "w", encoding="utf-8") as f:
        f.write("type\tid\tlayout\tyear\tlanguage\tsize\tflags\tmissed_text\tfailed_checks\tmissed_links\tmissed_images\n")
        for r, a, s, b, c in summary:
            f.write(f"{r['type']}\t{r['id']}\t{r['layout']}\t{r['year']}\t{r['page_language']}\t{r['size']}\t"
                    f"{','.join(sorted(r['flags']))}\t{a}\t{s}\t{b}\t{c}\n")
    if errors:
        with open(os.path.join(adir, "audit_errors.txt"), "w", encoding="utf-8") as f:
            f.write("\n".join(errors) + "\n")
    cov = Counter()
    for r, *_ in summary:
        cov[(r["type"], r["layout"])] += 1
    print(f"Audited {len(summary)} pages ({len(errors)} errors) -> {adir}")
    print("  by layout: " + ", ".join(f"{t}/{l}={n}" for (t, l), n in sorted(cov.items())))
    print(f"  pages with missed text: {sum(1 for s in summary if s[1])}, failed checks: "
          f"{sum(1 for s in summary if s[2])}, links: {sum(1 for s in summary if s[3])}, "
          f"images: {sum(1 for s in summary if s[4])}")
    print("  failed checks: " + (", ".join(f"{t}:{c}={len(spages[(t, c)])}" for (t, c), n in sagg.most_common()) or "none"))


if __name__ == "__main__":
    sys.exit(main())
