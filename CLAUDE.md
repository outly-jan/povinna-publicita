# Pravidla pro práci na tomto projektu

Samostatný WordPress plugin **Povinná publicita** pro web skautchlumec.cz:
evidence dotací, poskytovatelů a sponzorů a výpis shortcodem
`[povinna_publicita]` v sekci „Podporují nás“ na úvodní stránce.

## Konvence
- Slug `povinna-publicita`, prefix funkcí/meta/tříd `pp_` (CSS `pp-`),
  text domain `povinna-publicita`, oprávnění `pp_spravovat`
- Kompatibilita s PHP 8.1+; veškerý výstup escapovat, žádné inline skripty
- Jako `sanitize_callback` nepoužívat vestavěné funkce PHP (`intval`…) —
  WP jim předává 4 argumenty a PHP 8 spadne; použít vlastní funkci

## Workflow
- Po každé smysluplné změně: commit → push → PR → squash merge do `main`
- Commity a PR popisky piš česky

## Před každým mergem — povinná kontrola
Před vytvořením PR vždy spusť:
```
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
```
Pokud PHP hlásí chybu, nesmíš mergovat.

## Deploy
- Po mergi do `main` GitHub Actions spustí `php -l` a zavolá
  `https://skautchlumec.cz/wp-content/plugins/povinna-publicita/deploy-webhook.php`
- Token je uložen v GitHub secret `DEPLOY_SECRET` tohoto repozitáře
- Soubor `deploy-webhook.php` na serveru má token nastaven ručně a webhook
  sám sebe nikdy nestahuje — změny jeho kódu je nutné nahrát na server ručně
  (FTP), nikdy v něm přes git neměň `CHANGE_ME`
- Webhook nestahuje `.github/`, `CLAUDE.md` ani sám sebe; vše ostatní v repu
  se nasadí do `wp-content/plugins/povinna-publicita/`
- Po mergi ověř v logu Actions, že deploy prošel a velikosti souborů
  odpovídají commitu (`git cat-file -s <sha>:<soubor>`); 522 od Cloudflare
  se opakuje automaticky
- Na FTP je správná cesta `/public_html/wp-content/plugins/povinna-publicita/`
