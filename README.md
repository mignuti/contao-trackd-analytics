# trackd.one für Contao

Bindet [trackd.one](https://trackd.one) – datenschutzfreundliche Reichweitenmessung ohne Cookies und ohne
Fingerprinting, gehostet in der EU – in jede Seite einer Contao-Website ein. Eingestellt wird am
**Startpunkt der Webseite** in der Seitenstruktur; jeder Startpunkt kann in eine eigene trackd.one-Website messen.

- Script mit `defer` im `<head>`, kein Template- oder Layout-Eingriff
- optional Web Vitals und Heatmaps
- angemeldete Backend-Benutzer (Vorschau) werden standardmäßig nicht gezählt, angemeldete Mitglieder optional
- ist am Startpunkt eine Content Security Policy aktiv, ergänzt das Bundle `https://trackd.one` in `script-src`
  und `connect-src`

Kompatibel: **Contao 5.3 LTS, 5.7 LTS und 6.0**. Getestet mit 5.3.54, 5.7.17 und 6.0.6.

## Installation

Das Bundle liegt auf [Packagist](https://packagist.org/packages/mignuti/contao-trackd-analytics).

- **Contao Manager:** Pakete → nach `trackd` suchen → **mignuti/contao-trackd-analytics** hinzufügen →
  Änderungen anwenden, danach die Datenbank aktualisieren (neue Felder in `tl_page`).
- **Composer:** `composer require mignuti/contao-trackd-analytics`, danach
  `vendor/bin/contao-console contao:migrate`.
- **Ohne Internetzugriff des Servers:** Contao Manager → Pakete → **Pakete hochladen** → `trackd-contao.zip`
  (von <https://trackd.one/downloads/trackd-contao.zip>).

## Einrichten

Seitenstruktur → Startpunkt der Webseite bearbeiten → Bereich **trackd.one – Reichweitenmessung**:

| Feld | Standard | Bedeutung |
|---|---|---|
| Website-ID | – | aus trackd.one → Website → Einstellungen → Installation; ohne ID wird nichts eingebunden |
| Web Vitals messen | aus | Ladezeiten echter Besuche |
| Heatmaps | aus | zusammengefasste Klickpositionen |
| Backend-Benutzer nicht zählen | an | Redakteure in der Vorschau werden nicht gezählt |
| Angemeldete Mitglieder nicht zählen | aus | |

## Datenschutz

Nenne trackd.one in der Datenschutzerklärung der Website (<https://trackd.one/docs/privacy-gdpr/>,
Auftragsverarbeitung: <https://trackd.one/legal/avv/>). Das Bundle speichert nichts außer den Einstellungen am
Startpunkt.

Doku: <https://trackd.one/docs/contao/> · Lizenz: MIT · Mignuti Media
