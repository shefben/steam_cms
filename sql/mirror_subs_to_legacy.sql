-- Mirror the 2009 subscription tables into the legacy pair the CMS reads.
--
-- The archive grabber writes subs / sub_apps / sub_dates / sub_languages /
-- sub_language_notes / sub_specs, but nothing in the site queries those names.
-- cms/admin/product_enhancements.php, cms/admin/storefront_product.php and
-- cms/db.php all read subscriptions(subid, name, price) and
-- subscription_apps(subid, appid), so without this step the imported packages
-- are invisible to both the storefront and the admin panel.
--
-- Re-runnable: keyed on the same primary keys, so a second pass updates in
-- place instead of duplicating. Run it after loading storefront_subs_2009.sql.

-- Package header. package_price is the archived string ("$39.98"); a few
-- captures leave it empty and carry the figure in cost_to_you instead, and
-- some concatenate the strikethrough original with the sale price
-- ("$69.95$39.99-$26.40"), so take the first money-looking run rather than
-- casting the whole field.
REPLACE INTO subscriptions (subid, name, price)
SELECT s.sub_id,
       s.title,
       CAST(
           NULLIF(
               REGEXP_SUBSTR(
                   COALESCE(NULLIF(s.package_price, ''), NULLIF(s.cost_to_you, ''), ''),
                   '[0-9]+(\\.[0-9]+)?'
               ),
               ''
           ) AS DECIMAL(10,2)
       )
FROM subs s;

-- Package membership. subscription_apps.appid is a foreign key onto
-- store_apps(appid) -- the curated storefront product list -- not onto
-- games(app_id), so a package member that was never added to the storefront
-- has nowhere legal to point. Those rows are skipped on purpose: creating
-- store_apps rows for them would make products appear in the store that the
-- site owner never added.
INSERT IGNORE INTO subscription_apps (subid, appid)
SELECT sa.sub_id, sa.app_id
FROM sub_apps sa
JOIN store_apps  st  ON st.appid  = sa.app_id
JOIN subscriptions sub ON sub.subid = sa.sub_id;
