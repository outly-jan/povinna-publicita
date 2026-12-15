# Povinná publicita

WordPress plugin pro web [skautchlumec.cz](https://www.skautchlumec.cz): evidence
dotací, jejich poskytovatelů a sponzorů a jejich výpis v sekci „Podporují nás“
shortcodem `[povinna_publicita]`. U každé dotace se povinně zobrazí logo
a údaje poskytovatele.

## Instalace

1. Nahrát složku pluginu do `wp-content/plugins/povinna-publicita/` (pak už
   automaticky, viz [Nasazení](#nasazení)) a plugin aktivovat.
2. Při aktivaci se:
   - roli **Administrátor** přidá oprávnění `pp_spravovat`,
   - pokud zatím neexistuje žádná dotace, založí poskytovatel
     **Královéhradecký kraj**, sponzor **Paracord** a dosavadní dotace kraje
     z let 2023–2026. Loga je potřeba nahrát ručně (viz níže).
3. Ostatním rolím (např. vedoucím) přidělte oprávnění `pp_spravovat` v pluginu
   **Members** (Uživatelé → Role → upravit roli → zaškrtnout `pp_spravovat`,
   případně ho tam přidat jako vlastní capability). Aby mohli vybírat a nahrávat loga, potřebují také
   `upload_files` (Média).

V administraci je pak menu **Povinná publicita** s položkami *Dotace*,
*Přidat dotaci* a *Poskytovatelé a sponzoři*.

## Jak přidat poskytovatele dotace nebo sponzora s logem

1. **Povinná publicita → Poskytovatelé a sponzoři**.
2. Vyplnit **Název** (např. „Královéhradecký kraj“) a **Typ**:
   - *Poskytovatel dotace* — lze k němu přiřazovat dotace, ve výpisu má
     vlastní skupinu se záhlavím,
   - *Sponzor* — jen logo v řadě „Za sponzoring děkujeme“.
3. **Logo** → *Vybrat logo* → nahrát nebo vybrat obrázek z knihovny médií.
   Funguje PNG, JPG i **SVG** (díky pluginu Safe SVG). Na webu se zobrazí
   s výškou do ~70 px (sponzoři ~90 px), u SVG se šířka dopočítá sama.
4. Doplnit **adresu**, **IČO**, případně **web** (logo pak odkazuje na něj),
   **text publicity** (věta nad seznamem, např. „Realizováno za finanční
   podpory Královéhradeckého kraje“) a **pořadí** (menší číslo = výš).
5. *Přidat* / *Uložit*.

Slug (zobrazený v seznamu) se dá použít v atributu `poskytovatel` shortcodu.

## Jak přidat dotaci

1. **Povinná publicita → Přidat dotaci**.
2. Název = **název projektu** (např. „Tábor Břehy 2026“).
3. V boxu *Údaje o dotaci* vyplnit:
   - **Rok** (povinné),
   - **Poskytovatel** (povinné; nabízejí se jen poskytovatelé typu
     *Poskytovatel dotace*),
   - **Číslo smlouvy**, např. `26SMR04-0033`,
   - **Částku** v Kč (nepovinné, lze psát i „20 000“),
   - **Odkaz** (nepovinné, např. článek nebo fotky z akce; název projektu
     pak bude odkazem).
4. *Publikovat*. Bez roku nebo poskytovatele se dotace uloží jen jako koncept
   a zobrazí se chyba.

Na webu se změna projeví hned — plugin po uložení dotace nebo poskytovatele
vymaže cache WP Super Cache.

## Shortcode `[povinna_publicita]`

Úvodní stránka — dotace za poslední 2 roky, starší se rozbalí odkazem
„Všechny podpořené projekty“ pod tabulkou, a sponzoři:

```
[povinna_publicita roky="2"]
```

Archivní stránka „Podporují nás“ — vše:

```
[povinna_publicita]
```

Další příklady:

```
[povinna_publicita sekce="dotace" poskytovatel="kralovehradecky-kraj"]
[povinna_publicita sekce="sponzori" nadpis_sponzori=""]
[povinna_publicita vzhled="seznam" castky="ne" udaje="ne"]
[povinna_publicita logo="skupina"]
```

| Atribut | Výchozí | Význam |
|---|---|---|
| `sekce` | `dotace,sponzori` | Co vypsat: `dotace`, `sponzori` nebo obojí. |
| `roky` | *(prázdné)* | Zobrazit jen posledních N let podle nejnovějšího roku v datech; prázdné = vše. |
| `rozbalit` | `ano` | S `roky`: starší dotace jsou skryté a pod tabulkou je odkaz „Všechny podpořené projekty (dalších N)“, který je rozbalí (a „Skrýt starší projekty“ zase sbalí). `ne` = starší dotace se vůbec nevypíšou. |
| `poskytovatel` | *(prázdné)* | Slug poskytovatele/sponzora — omezí výpis jen na něj. |
| `castky` | `ano` | Zobrazit částky (`ano` / `ne`). |
| `udaje` | `ano` | V záhlaví skupiny řádek „Poskytovatel: název, adresa, IČO“. |
| `vzhled` | `tabulka` | `tabulka` = každá dotace jako řádek se dvěma linkami (název; rok, č. smlouvy, částka a logo), `seznam` = kompaktní odrážky „Název, č. … · částka“. |
| `logo` | podle vzhledu | `radek` = klikací logo u každé dotace (výchozí pro `tabulka`), `skupina` = logo jednou v záhlaví skupiny (výchozí pro `seznam`). |
| `nadpis_dotace` | `Dotace a granty` | Nadpis sekce dotací; prázdné = bez nadpisu. |
| `nadpis_sponzori` | `Za sponzoring děkujeme` | Nadpis sekce sponzorů; prázdné = bez nadpisu. |
| `nadpis_uroven` | `3` | Úroveň nadpisů sekcí (`2`–`6` → `<h2>`–`<h6>`). |
| `logo_odkaz` | `zvetsit` | Kam vede klik na logo dotace: `zvetsit` = logo ve větší velikosti (lightbox Elementoru; bez Elementoru se otevře obrázek), `web` = web poskytovatele, `zadny` = nikam. Na web poskytovatele vždy vede jeho název v řádku „Poskytovatel: …“. Loga sponzorů vedou vždy na jejich web. |
| `archiv` | *(prázdné)* | URL (i relativní `/podporuji-nas/`); pod výpisem odkaz „Všechny podpořené projekty →“ na jinou stránku. Nezobrazí se, když je k dispozici rozbalení (`roky` + `rozbalit="ano"`). |

Výstup:

- dotace seskupené podle poskytovatele (podle pořadí, pak názvu), v záhlaví
  skupiny text publicity a údaje poskytovatele; dotace seřazené podle
  roku sestupně, pak podle názvu,
- `vzhled="tabulka"`: každá dotace je řádek tabulky — nahoře název projektu
  (odkaz, pokud je vyplněný), pod ním rok, číslo smlouvy, částka a vpravo
  klikací logo poskytovatele,
- `vzhled="seznam"`: „Název projektu, č. 26SMR04-0033 · 20 000 Kč“,
- sponzoři jako dlaždice s logy (sponzor bez loga se zobrazí jménem),
- dotace bez roku nebo poskytovatele a koncepty se nevypisují.

### Vzhled

CSS se načítá jen na stránkách se shortcodem (a vždy v náhledu editoru
Elementoru), písmo se dědí ze šablony. Barvy a velikosti jdou přepsat
v Elementoru (Vlastní CSS stránky nebo widgetu):

```css
.pp-publicita {
	--pp-text: #333;              /* barva textu (výchozí: zděděná) */
	--pp-accent: #657f6f;         /* odkazy, rok, rámečky (výchozí: zelená webu) */
	--pp-nadpis-velikost: 1.2em;  /* nadpisy „Dotace a granty“… */
	--pp-nadpis-barva: inherit;
	--pp-logo-radek-vyska: 52px;  /* logo u dotace (vzhled tabulka) */
	--pp-logo-vyska: 70px;        /* logo v záhlaví skupiny */
	--pp-sponzor-vyska: 60px;     /* loga sponzorů */
}
```

Logo u dotace je malé, proto má v rohu lupu a po kliknutí se zobrazí
ve větší velikosti (Královéhradecký kraj vyžaduje logo včetně textu
„Realizováno za finanční podpory…“). Bílé pozadí JPEG/PNG loga se na
podbarveném řádku samo zprůhlední.

Třídy mají prefix `pp-` (`.pp-skupina`, `.pp-dotace`, `.pp-sponzori`…).

## Odinstalace

Smazání pluginu data **nemaže**. Pokud je smazat chcete, přidejte před
odinstalací do `wp-config.php`:

```php
define( 'PP_SMAZAT_DATA_PRI_ODINSTALACI', true );
```

Pak se smažou dotace, poskytovatelé, sponzoři a oprávnění `pp_spravovat`.
Nahraná loga zůstanou v knihovně médií.

## Nasazení

- Po push do `main` GitHub Actions zkontroluje syntaxi (`php -l`) a zavolá
  `https://skautchlumec.cz/wp-content/plugins/povinna-publicita/deploy-webhook.php`,
  který stáhne soubory z GitHubu (podle SHA commitu) do složky pluginu.
- Token je v GitHub secret `DEPLOY_SECRET`. Soubor `deploy-webhook.php`
  se na server nahrává **ručně přes FTP** se skutečným tokenem místo
  `CHANGE_ME`; webhook sám sebe nikdy nepřepisuje.
- Správná cesta na FTP: `/public_html/wp-content/plugins/povinna-publicita/`.

## Struktura

```
povinna-publicita.php     hlavní soubor, hooky, aktivace
includes/registrace.php   typ obsahu pp_dotace, taxonomie pp_poskytovatel, meta, oprávnění
includes/admin.php        metabox dotace, kontrola povinných polí, sloupce a řazení
includes/term-meta.php    pole poskytovatele (logo přes wp.media, adresa, IČO…)
includes/shortcode.php    [povinna_publicita]
includes/assets.php       načítání CSS/JS
includes/cache.php        mazání cache WP Super Cache po změnách
includes/data.php         počáteční data při aktivaci
assets/                   CSS webu a administrace, JS výběru loga
uninstall.php             odinstalace (data jen s konstantou)
```
