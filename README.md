# carevna.rs

WordPress + WooCommerce prodavnica srebrnog nakita.

- `theme/` – tema **carevna** (klasična PHP tema, WooCommerce šabloni)
- `plugin/` – plugin **carevna-core** (srpska podešavanja za Woo, IPS QR, placeholder proizvodi)
- `.cpanel.yml` – deploy na hosting preko cPanel Git Version Control

## Deploy

1. Push na `main`
2. cPanel → Git™ Version Control → carevna → Pull or Deploy → *Update from Remote* → *Deploy HEAD Commit*

## Pravila

- Nikad ne commitovati lozinke, API ključeve ni `wp-config.php`.
- Repo je javan.
