# WeScaleUp® Hydraulic Parts

WordPress-plugin voor het post type **Hydraulic Parts** (merken, ACF-velden, shortcodes, CSV-import, schema, GitHub-updates). Vereist ACF (Pro).

## Shortcodes
- `[hydraulic_part_details]` – compleet blok met alle gegevens van een onderdeel
- `[hydraulic_part field="artikelnummer_avt"]` – één veld (merk, artikelnummer_avt, artikelnummer_leverancier, equivalent_nummer, description, aantal)
- `[hydraulic_parts_search]` – live zoeken met merkfilter
- `[hydraulic_parts_table_with_pdf]` – tabel van alle onderdelen met zoeken, merkfilter, paginering en Download PDF (attributen: per_page, show_quantity, pdf, brand_filter, pdf_label, placeholder, th_*)
- `[hydraulic_part_request text="Request quote" url=""]` – offerte-link met `?part=`; voeg bij het formulierveld de CSS-class `wsu-hp-prefill` toe

## Import
Hydraulic Parts > Import (CSV, kolommen: artikelnummer_avt, merk, artikelnummer_leverancier, equivalent_nummer, description, aantal).

## Updates
Nieuwe release op GitHub (tag `vX.Y.Z`, hoger dan de huidige versie) verschijnt automatisch onder Plugins. Optioneel in wp-config.php: `WSU_HP_GITHUB_REPO`, `WSU_HP_GITHUB_TOKEN` (privé-repo).
