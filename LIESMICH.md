<p align="center">
  <img src="logo.png" alt="Logo der Kursverwaltung" width="480">
</p>

# Kursverwaltung für Joomla 6 (Course Manager)

Kurs- und Buchungsverwaltung für Joomla: Termine veröffentlichen, Besucher online buchen lassen,
Buchungen, Wartelisten und Zahlungen verwalten und Einnahmen und Kosten im Blick behalten.

Die Kursverwaltung ist ein Paket aus vier Erweiterungen, die zusammenarbeiten:

| Erweiterung | Aufgabe |
|---|---|
| **Komponente** `com_coursemanager` | Verwaltung im Backend, öffentliche Terminliste mit Buchung, Storno-Seite, Verwalter-Bereich im Frontend |
| **Modul** `mod_coursemanager` | Terminliste mit Buchung an einer Template-Position |
| **Administrator-Modul** `mod_coursemanager_dashboard` | Eine Karte der Übersichtsseite im Backend (Handlungsbedarf, nächste Termine, Geld, Verlauf, …) |
| **Inhalts-Plugin** `plg_content_coursemanager` | Terminliste mit Buchung in Beiträgen über `{coursemanager}` |

Modul und Plugin haben keine eigene Buchungslogik, sie nutzen die Komponente. Deshalb verhalten
sich alle Einbindungen gleich, und mehrere Listen mit verschiedenen Filtern können auf einer Seite
stehen.

## Neu seit der ersten Veröffentlichung (1.3.0)

| Version | Neu |
|---|---|
| 1.19 | **Suchfeld ausblendbar:** `searchbox="0"` im Platzhalter des Inhalts-Plugins, z. B. für eine feste Terminliste zu einem Kurs im Beitrag |
| 1.18 | **Übersichtsseite mit Karten, die Sie selbst anordnen:** Handlungsbedarf (offene Zahlungen, Erstattungen, Anfragen, Wartelisten), nächste Termine, Termine mit Aufmerksamkeitsbedarf, Buchungen pro Woche, Geld im Monat, Aktivitäten. Die Karten sind Administrator-Module (Reihenfolge, Titel, Symbol und Veröffentlichung unter System → Administrator-Module); seit 1.18.1 im Joomla-eigenen Dashboard; seit 1.18.5 blendet die Terminliste inaktive Termine aus und zeigt die neuesten oben (1.18.6: die Terminanzahl in der Kursliste öffnet alle Termine des Kurses) |
| 1.16 | **Stornobestätigung:** Besucher, die über den Link der Buchungsmail stornieren, bekommen eine Bestätigungsmail; 1.16.1: Datum und Uhrzeit folgen der Sprache der Seite (Joomla-Sprachkonstanten); 1.17: Anmeldeschluss ist Pflicht und beendet die kostenfreie Stornierung (`{CANCEL_UNTIL}` in den Mails), Wartelisteneinträge sind zurückziehbar |
| 1.15 | **Joomla-Standard überall:** Mail-Absender und Antwortadresse je Mail-Vorlage, Rechte nur über Joomla-Berechtigungen, Spam-Schutz durch das Joomla-Captcha (eigener Honeypot und Rate-Limit entfallen). 1.15.5 behebt den Mailversand und die beim Update angelegten Mail-Vorlagen; Mail-Vorlagen → Optionen → Mail-Format auf „Beide“ oder „HTML“ stellen |
| 1.14 | **Mails nutzen die Joomla-Mail-Vorlagen** (System → Mail-Vorlagen): der eigene Vorlageneditor entfällt, bearbeitete Texte werden beim Update übernommen |
| 1.13 | **Buchungsformular auf Joomlas Formular-Framework** mit dem Captcha aus der Globalen Konfiguration |
| 1.12 | **SEF-URLs** mit Frontend-Router (Storno-Link `/<Menü-Alias>/<Token>`); bei der Installation wird keine Benutzergruppe mehr angelegt |
| 1.11 | **Beitrag je Kurs:** „Mehr erfahren“ in der Terminliste und in der Buchungsmaske. **Neue Buchungsmaske** in zwei Spalten mit wählbarer Farbe |
| 1.9 | Veranstaltungsliste im Backend zeigt je Termin, ob alle in Fotos eingewilligt haben |
| 1.8 | Freiwillige **Fotoeinwilligung** im Buchungsformular, gespeichert an der Buchung |
| 1.7 | Optionales Pflicht-Häkchen für die **AGB** |
| 1.6 | **Termin absagen** informiert auf Wunsch die Teilnehmer per Mail |
| 1.5 | **Kursreihen**, Preis je Buchung, Erstattungen, Kosten pro Einheit, Finanzen nach Zahlungseingang. Abgesichertes Buchungsformular (1.5.1) |
| 1.4 | Einfachere Verwaltung: Kontaktdaten direkt in der Buchung, „Anonymisieren“ in der Buchungsliste |

Einzelheiten im [Änderungsprotokoll](CHANGELOG.md) (englisch).

## Funktionen

**Für Besucher**
- Liste der kommenden Termine mit Live-Suche, freien Plätzen, Preis, Ort und Kursbeschreibung.
- Kursreihen zeigen die Anzahl der Einheiten, die Regel (z. B. „montags“) und alle Termine.
- Link „Mehr erfahren“ zu einem Joomla-Beitrag über den Kurs, in der Liste und in der Buchungsmaske.
- Buchung in einer zweispaltigen Maske (am Handy untereinander) mit Kurs, Zeitraum, Ort und Umfang
  neben dem Formular. Die Farbe ist in den Optionen wählbar. Kein Konto nötig.
- Name, E-Mail, Telefon (optional), Datenschutz-Häkchen; auf Wunsch Pflicht-Häkchen für die AGB und
  freiwillige Fotoeinwilligung.
- Platz frei → Buchung sofort bestätigt. Termin voll oder Anmeldeschluss vorbei → Eintrag auf der
  Warteliste.
- Bestätigungsmail mit persönlichem Storno-Link. Stornieren geht bis zum Anmeldeschluss (ohne
  Anmeldeschluss bis Terminbeginn).
- Barrierearm (Tastatur, Screenreader, Fokusführung im Dialog) und für Handys geeignet.

**Für Kursverwalter (Backend)**
- Kurse, Termine, Trainer, Buchungen (mit Name, E-Mail und Telefon der Person).
- Je Kurs ein Joomla-Beitrag mit weiteren Informationen; beim Kurs steht der Code, der die Termine
  des Kurses im Beitrag anzeigt.
- Fotoeinwilligung: je Buchung sichtbar, je Termin in der Veranstaltungsliste (alle oder nicht) und
  bei Widerruf löschbar.
- Termine mit Platzzahl (leer = unbegrenzt), Preis, Anmeldeschluss, Ort, Trainer, Notizen und
  beliebig vielen Kostenposten (z. B. Raummiete, Material), einmalig oder pro Einheit.
- Kursreihen: ein Termin mit mehreren Einheiten (z. B. zehn Wochen jeden Montag), erzeugt aus
  einer Regel mit Ausnahmetagen und nur als Ganzes buchbar. Einzelne Einheiten lassen sich
  verschieben, absagen oder ergänzen.
- Buchungen: Status ändern (offen, bestätigt, Anfrage, Warteliste, storniert), Wartelistenplatz,
  Preis der Buchung, „Bezahlt am“, Erstattungen, Name, E-Mail und Telefon korrigieren. Buchungen von Hand eintragen, z. B. bei telefonischer Anmeldung (ohne Mails).
- Übersichtsseite aus Karten, die Sie selbst anordnen (Administrator-Module): Handlungsbedarf, nächste Termine mit Belegung, Termine mit Aufmerksamkeitsbedarf, Buchungen pro Woche, Geld im Monat und die letzten Aktivitäten.
- Finanzübersicht je Jahr, nach Kursbeginn oder nach Zahlungseingang (Zuflussprinzip):
  durchgeführte Termine, bestätigte Buchungen, erwartete und bezahlte Einnahmen, offene Beträge,
  Erstattungen, Kosten, Ergebnis. CSV-Export für die Buchhaltung (öffnet direkt in
  Excel).
- Die Mail-Texte (Teilnehmer-Mail, Verwalter-Mail, „Platz frei“-Mail, Absage-Mail) sind Joomla-Mail-Templates
  (**System → Mail-Templates**), mit Platzhaltern.
- Termin stornieren: nach Rückfrage können alle Angemeldeten und Wartenden per Mail informiert
  werden.
- Buchungen anonymisieren: Name, E-Mail und Telefon werden entfernt, Buchungen und Zahlungen
  bleiben.
- Import vorhandener Daten (siehe unten).

**Für Kursverwalter (Frontend)**
- Menüeintrag „Kursverwaltung (Verwalter-Bereich)“: Kennzahlen, kommende und vergangene Termine.
- Teilnehmerliste je Termin mit Kontakt-Links, Statuswechsel, „bezahlt“ und Buchung eintragen.
  Druckbar (mit Spalte „Anwesend“) und am Handy bedienbar. Zeigt, wer fotografiert werden darf.
- Liste aller Buchungen mit Suche und Statusfilter.

**Sicherheit**
- Eine Datenbank-Sperre verhindert Überbuchung, auch bei gleichzeitigen Buchungen.
- CSRF-Token bei allen schreibenden Aktionen; Spamschutz über das Joomla-Captcha (Standard-Captcha in der Globalen Konfiguration wählen).
- Namen dürfen keine Internet-Adressen enthalten, Telefonnummern nur Ziffern und `+ - / ( )`.
- E-Mail-Adressen der Verwalter erscheinen nie in öffentlichen Antworten.
- Kurse mit Terminen und Termine mit Buchungen lassen sich nicht löschen; beim Löschen von
  Buchungen kommt eine Rückfrage.

## Voraussetzungen

- Joomla 6.2 oder neuer
- PHP 8.3 oder neuer
- MySQL oder MariaDB
- funktionierender Mailversand in der globalen Joomla-Konfiguration

Sprachen: Deutsch (de-DE) und Englisch (en-GB).

## Installation

1. `pkg_coursemanager-<version>.zip` von den [Releases](../../releases) herunterladen.
2. Im Joomla-Backend **System → Installieren → Erweiterungen** öffnen und die ZIP-Datei hochladen.
3. Das Paket installiert Komponente, beide Module und Inhalts-Plugin. Außerdem
   - legt es die Joomla-Mail-Templates für die vier Mails an (**System → Mail-Templates**),
   - aktiviert es das Inhalts-Plugin,
   - legt es die Karten der Übersichtsseite an (Administrator-Module in der Position `cpanel-coursemanager`).

Das Paket legt **keine** Benutzergruppen, Benutzer oder Menüeinträge an und ändert keine globalen
Rechte. Das richten Sie im nächsten Abschnitt ein.

Updates werden genauso installiert; Daten und Einstellungen bleiben erhalten.

> **Deinstallieren löscht alle Kursdaten** (Kurse, Termine, Buchungen, Teilnehmer). Vorher eine
> Sicherung machen.

## Einrichtung nach der Installation

Die Schritte in dieser Reihenfolge ausführen. Die Schritte 1 bis 3 sind einmalig nötig, bevor Besucher buchen können.

### 1. Spamschutz (Captcha)

Das Buchungsformular wird durch das Joomla-Captcha geschützt. Ohne Captcha schützt nur das CSRF-Token.

1. **System → Plugins:** prüfen, dass ein Captcha-Plugin aktiv ist. Ab Joomla 6.1 ist
   „CAPTCHA – Proof of Work“ enthalten; es braucht keine Schlüssel, aber HTTPS.
2. **System → Globale Konfiguration → Website → Standard-Captcha:** auswählen und speichern.
3. **Optional – Captcha-Text ändern:** Nach der Prüfung zeigt das Feld „Verifiziert“. Gefällt der Standardtext
   nicht, die Sprachkonstante unter **System → Sprachen → Overrides** überschreiben (Sprache, Bereich *Seite*,
   „Neu“; die Konstante von Hand eintragen, die Suche findet sie nicht): `PLG_CAPTCHA_POWCAPTCHA_VERIFIED`
   (nach der Prüfung), `PLG_CAPTCHA_POWCAPTCHA_LABEL` (davor), `PLG_CAPTCHA_POWCAPTCHA_VERIFYING` (währenddessen),
   `PLG_CAPTCHA_POWCAPTCHA_WAITALERT` (für Screenreader). Beispiel: „Spam-Schutz bestanden“. Die Texte stammen
   aus dem Joomla-Plugin, nicht aus der Kursverwaltung; Overrides gelten je Website und Sprache und bleiben bei
   Updates erhalten.

Das Dashboard der Kursverwaltung zeigt eine Warnung, solange kein Standard-Captcha gewählt ist.

### 2. Optionen

**Komponenten → Kursverwaltung → Optionen** (nur für Administratoren):

- *Adresse der Website*: z. B. `https://www.example.org`, für den Storno-Link in den Mails.
  Unbedingt ausfüllen, wenn `live_site` in der Joomla-Konfiguration leer ist.
- *Datenschutzseite*: Menüeintrag der Datenschutzerklärung, verlinkt im Buchungsformular (Pflicht).
- *AGB-Seite* (optional): Menüeintrag der AGB. Ist er gewählt, müssen sie bei der Buchung akzeptiert werden.
- *Fotoeinwilligung* (optional): freiwillige Checkbox, eigener Text möglich (`{{privacy_link}}`). Widerruf: Feld an der Buchung leeren. Die Veranstaltungsliste zeigt je Termin, ob alle eingewilligt haben.
- *Farbe der Buchungsmaske*: Farbe der Kursspalte, Knöpfe und Häkchen (dunkel wählen, darauf steht weiße Schrift).

### 3. Verwalter und Rechte

Super-Benutzer dürfen alles und brauchen keine Einrichtung. Für weitere Personen, die Kurse betreuen:

1. **Benutzer → Gruppen → Neu:** eine Gruppe anlegen, z. B. „Kursverwalter“ (übergeordnet: *Registered*).
2. **Benutzer → Verwalten:** die Konten dieser Gruppe zuordnen.
3. **Komponenten → Kursverwaltung → Optionen → Berechtigungen**, die Gruppe wählen und setzen
   - *Administrationszugriff* = Erlaubt (Backend und Verwalter-Bereich im Frontend),
   - *Bearbeiten* = Erlaubt (Status und Zahlungen ändern); *Erstellen* und *Löschen* nach Bedarf.
4. Nur wenn die Personen im **Backend** arbeiten sollen: **System → Globale Konfiguration → Berechtigungen**,
   die Gruppe wählen und *Administrator-Login* = Erlaubt setzen. Für den Verwalter-Bereich im Frontend allein ist das nicht nötig.
5. Verwalter, die die **Buchungsmails bekommen** sollen, brauchen in ihrem Benutzerkonto
   *System-E-Mails empfangen* = Ja (**Benutzer → Verwalten → Bearbeiten**). Der Trainer eines Termins
   bekommt die Mails zu seinen Terminen immer.

Die Joomla-Gruppen *Manager* und *Administrator* erben diese Rechte bereits; Sie können sie statt einer
eigenen Gruppe verwenden.

### 4. Inhalte und Seiten

1. **Inhalte anlegen:** Trainer, Kurse, dann Termine. Optional je Kurs einen Beitrag mit weiteren
   Informationen wählen; die Terminliste verlinkt ihn.
2. **Öffentliche Seite:** Menüeintrag vom Typ **Kursverwaltung → Terminliste mit Buchung** anlegen.
3. **Verwalter-Bereich (optional):** Menüeintrag vom Typ
   **Kursverwaltung → Kursverwaltung (Verwalter-Bereich)** anlegen, am besten in einem Menü, das nur
   angemeldeten Benutzern angezeigt wird.

### 5. Mails

Die Mail-Texte sind Joomla-Mail-Templates: **System → Mail-Templates** (Erweiterung „Kursverwaltung“;
auch als Knopf im Dashboard der Kursverwaltung).

- Texte anpassen. In der Teilnehmer-Vorlage `{CANCEL_LINK}` behalten, damit Besucher stornieren können.
- Joomla sendet standardmäßig Nur-Text. Für den HTML-Text **Mail-Templates → Optionen** öffnen und
  *Mail-Format* auf „Beide“ (oder HTML) stellen.
- Absender und Antwort-Adresse sind die globalen Joomla-Werte (**Globale Konfiguration → Server → Mail**). Für andere
  Werte bei diesen Mails in **Mail-Templates → Optionen** *Per Template Mail Settings* einschalten,
  dann die Vorlage öffnen und den Bereich *Mail Settings* nutzen. (Die Bezeichnungen können in der deutschen Joomla-Oberfläche abweichen.)

### 6. Prüfen

Eine Testbuchung auf der öffentlichen Seite mit der eigenen Mailadresse machen. Sie sollten die
Bestätigung bekommen, der Storno-Link darin sollte funktionieren und die Verwalter die Benachrichtigung
erhalten. Wenn etwas fehlt:

| Beobachtung | Wahrscheinliche Ursache |
|---|---|
| Warnung im Dashboard | Kein Standard-Captcha gewählt (Schritt 1) |
| Buchungsformular zeigt kein Captcha | Das gewählte Captcha-Plugin ist deaktiviert |
| Gar keine Mails | Mailversand in der Globalen Konfiguration funktioniert nicht; siehe `administrator/logs/com_coursemanager.php` |
| Teilnehmer-Mail kommt, Verwalter-Mail nicht | Dem Verwalter fehlt *Administrationszugriff* für die Komponente oder *System-E-Mails empfangen* |
| Storno-Link führt auf die falsche Adresse | Option *Adresse der Website* (Schritt 2) |
| Mails nur als Nur-Text | *Mail-Format* (Schritt 5) |
| Verwalter kommt nicht in den Verwalter-Bereich | Gruppe hat kein *Administrationszugriff* (Schritt 3) oder der Menüeintrag ist für den Benutzer nicht sichtbar |

## Die Übersichtsseite

**Komponenten → Kursverwaltung → Übersicht.** Jede Karte ist ein Administrator-Modul (Typ „Kursverwaltung –
Übersichtskarte“) in der Position `cpanel-coursemanager`. Sie bearbeiten die Karten wie die der Joomla-Startseite:

- **Auf der Seite:** das Zahnrad einer Karte bietet *Bearbeiten* und *Veröffentlichung aufheben*; *Modul zum
  Dashboard hinzufügen* ergänzt eine Karte.
- **System → Administrator-Module** (Position `cpanel-coursemanager` filtern): Karten per Drag & Drop
  verschieben, veröffentlichen oder ausblenden, umbenennen, Zugriffsebene setzen.
- **In einer Karte:** *Karte* wählt, was sie zeigt (Handlungsbedarf, nächste Termine, braucht Aufmerksamkeit,
  Buchungen pro Woche, Geld im laufenden Monat, beliebteste Kurse, Aktivitäten, Bestand), *Symbol* ist eine
  Joomla-Symbolklasse wie `icon-bell`. Eine Karte kann mehrfach angelegt werden.
- **Schwellwerte** der Hinweise (unbestätigt nach wie vielen Tagen, fast leer, Anmeldeschluss nah):
  Komponenten → Kursverwaltung → Optionen → *Übersicht*.

Die Einstellung gilt für alle Verwalter gemeinsam (Joomla kennt keine Anordnung pro Benutzer). Die Standardkarten
werden bei der Installation angelegt, bei einem Update nur, wenn die Position noch keine Karte hat; spätere
Updates ändern Ihre Karten nicht. Die Kartentitel werden als Text in der Sprache des installierenden
Administrators gespeichert. Die Karten sehen nur Personen, die die Kursverwaltung verwalten dürfen.

## Terminliste einbinden

### Menüeintrag „Terminliste mit Buchung“

| Option | Bedeutung |
|---|---|
| Kurse | Nur Termine dieser Kurse (leer = alle aktiven Kurse) |
| Suche vorbelegen | Suchfeld mit diesem Text vorausfüllen |
| Anzahl Termine | Höchstens so viele Termine (0 = alle) |
| Eingebettete Darstellung | Transparente Darstellung ohne Hintergrund |
| Button-Texte | Eigene Texte für „Buchen“ und „Warteliste“ |

Auch der URL-Parameter `?search=…` füllt die Suche vor.

### Modul

**Inhalt → Site-Module → Neu → Kursverwaltung – Terminliste.** Dieselben Optionen wie beim
Menüeintrag. Der Modul-Cache ist immer aus, damit die freien Plätze stimmen.

### Inhalts-Plugin

Platzhalter in einen Beitrag schreiben:

```
{coursemanager}
{coursemanager search="Yoga" limit="3"}
{coursemanager search="Kinder-Yoga" searchbox="0"}
{coursemanager courses="3,5" book="Anmelden" waitlist="Auf die Warteliste" embed="1"}
```

| Attribut | Bedeutung |
|---|---|
| `search` | Suche vorbelegen |
| `searchbox` | `0` = Suchfeld ausblenden; die vorbelegte Suche filtert weiter |
| `courses` | Kurs-IDs, mit Komma getrennt |
| `limit` | Anzahl Termine |
| `book`, `waitlist` | Button-Texte |
| `embed` | `1` = ohne Hintergrund |

In den Plugin-Optionen lässt sich ein zweiter Platzhaltername festlegen, z. B. `kurse` für
`{kurse …}`.

## Buchungsregeln

| Status | Belegt einen Platz | Gesetzt durch |
|---|---|---|
| Bestätigt | ja | öffentliche Buchung mit freiem Platz oder Verwalter |
| Offen | ja | Verwalter (und importierte Daten) |
| Warteliste | nein | öffentliche Buchung bei vollem Termin oder nach Anmeldeschluss, oder Verwalter |
| Anfrage | nein | Verwalter (und importierte Daten) |
| Storniert | nein | Besucher über den Storno-Link oder Verwalter |

- Freie Plätze = Platzzahl − (bestätigt + offen).
- Ohne Anmeldeschluss gilt der Terminbeginn als Anmeldeschluss.
- Vergangene Termine und Termine inaktiver Kurse werden öffentlich nicht angezeigt.
- Mails gehen bei öffentlichen Buchungen raus (Teilnehmer + Verwalter + Trainer des Termins) und
  bei Storno über den Link („Platz frei“ an die Verwalter). Statuswechsel einer Buchung durch
  Verwalter verschicken keine Mails.
- Wird ein **Termin** auf „Storniert“ gesetzt, fragt das Formular zweimal nach: ob wirklich
  storniert werden soll und ob benachrichtigt werden soll. Alle Buchungen mit Status Bestätigt,
  Offen, Warteliste oder Anfrage werden auf „Storniert“ gesetzt; bei Zustimmung bekommen sie
  eine Mail. Zahlungen bleiben erfasst. Reaktivieren stellt die alten Status nicht wieder her. Termine in der Vergangenheit
  verschicken nichts. Ein Mailfehler bricht nie eine Buchung ab; Fehler stehen in
  `administrator/logs/com_coursemanager.php`.
- Kein automatisches Nachrücken von der Warteliste: Verwalter entscheiden, wer einen frei
  gewordenen Platz bekommt.

## Platzhalter in Mails

In den Mail-Templates stehen die Platzhalter in geschweiften Klammern, z. B. `{PARTICIPANT_NAME}`:

`{PARTICIPANT_NAME}`, `{PARTICIPANT_EMAIL}`, `{PARTICIPANT_PHONE}`, `{COURSE_TITLE}`,
`{COURSE_LOCATION}`, `{TRAINER_NAME}`, `{START_AT}`, `{END_AT}`, `{SESSIONS}` (Kursreihen), `{SESSIONS_ROW}`,
`{PRICE}`, `{STATUS_LABEL}`,
`{CANCEL_LINK}` (Teilnehmer-Mail), `{OPEN_REQUESTS}` („Platz frei“-Mail).

Im HTML-Text werden die Werte maskiert. Joomlas Standard-Mailformat ist „Nur Text“; für den HTML-Text unter Mail-Templates → Optionen „Beide“ oder HTML wählen.

## Finanzen

**Kursverwaltung → Finanzen** zeigt ein Kalenderjahr. Jede Buchung behält den Preis, zu dem sie
gebucht wurde (je Buchung änderbar).

- *Nach Kursbeginn*: Termine mit Beginn im Jahr.
- *Nach Zahlungseingang* (Zuflussprinzip): Zahlungen und Erstattungen mit Datum im Jahr, egal wann
  der Kurs stattfindet. Ausgaben haben kein Zahlungsdatum und zählen im Jahr des Kursbeginns.

- *Erwartete Einnahmen* = Summe der Preise bestätigter Buchungen
- *Bezahlte Einnahmen* = Preise der Buchungen mit „Bezahlt am“, abzüglich Erstattungen
- *Offen* = bestätigt, aber noch nicht bezahlt
- *Ausgaben* = Kostenposten der Termine (Posten „pro Einheit“ × stattfindende Einheiten)
- *Ergebnis* = bezahlte Einnahmen − Ausgaben
- *Durchgeführt* = Termine, deren Beginn vorbei ist und die nicht abgesagt sind

Der CSV-Export nutzt Semikolon, Dezimalkomma und UTF-8 mit BOM.

## Datenschutz

- Jede Buchung legt einen eigenen Teilnehmer-Datensatz an. Teilnehmer werden nicht per E-Mail
  zusammengeführt (eine Adresse wird oft für mehrere Personen genutzt). Deshalb gibt es keine
  eigene Teilnehmerverwaltung: Kontaktdaten werden in der Buchung gepflegt.
- **Anonymisieren** entfernt Name, E-Mail und Telefon und macht Storno-Links ungültig, behält die
  Buchung aber für die Buchhaltung. **Löschen** entfernt die Buchung samt ihrem Teilnehmer-Datensatz.
- Eine Fotoeinwilligung wird mit dem Zeitpunkt gespeichert; bei Widerruf wird das Feld geleert.

## Import

**Kursverwaltung → Import** liest eine JSON-Datei im Format `coursemanager-import`, Version 1. Der Import ist Benutzern mit dem Recht „Optionen“ vorbehalten (normalerweise Administratoren).
Zuerst mit „Nur prüfen“ einen Probelauf machen.

- Vorhandene Daten werden nie geändert oder gelöscht; importierte Datensätze bekommen neue IDs.
- Die Zuordnung alte → neue ID wird je `source` gespeichert. Ein erneuter Import derselben Quelle
  übernimmt nur, was noch fehlt; ein neuerer Export lässt sich also beim Umstieg ohne Dubletten
  nachziehen.
- Alles oder nichts: Bei einem Fehler wird nichts gespeichert.
- Zeiten werden aus `timezone` nach UTC umgerechnet.
- Mail-Vorlagen werden nur für Typen übernommen, für die es noch keine Vorlage gibt.
- Option „Offene Buchungen als bestätigt übernehmen“.

Ein vollständiges Beispiel der Datei steht in der englischen `README.md` (Abschnitt *Import*).
Kurz:

- `id`-Werte sind die IDs des Quellsystems und dienen nur für Verweise und die Zuordnung.
- Datum/Zeit: `JJJJ-MM-TT HH:MM:SS` in `timezone`; `null` oder `0000-00-00…` = leer.
- Termin-`status`: `active`, `inactive`, `cancelled`. Buchungs-`status`: `offen`, `bestaetigt`,
  `anfrage`, `warteliste`, `storniert`.
- Vorlagen-`type`: `participant`, `admin`, `slot_freed`, `date_cancelled`.

## Ausgabe anpassen

Template-Overrides werden unterstützt:

- Terminliste (alle drei Einbindungen): `templates/<template>/html/layouts/com_coursemanager/datelist.php`
- Ansichten: `templates/<template>/html/com_coursemanager/<ansicht>/…`
- Modul: `templates/<template>/html/mod_coursemanager/default.php`

Styles: `media/com_coursemanager/css/datelist.css` und `manage.css` (über den Media-Ordner des
Templates überschreibbar).

## Rechte

Die Komponente nutzt ausschließlich die Joomla-Rechte (Optionen → Berechtigungen). Bei der Installation wird nichts angelegt oder verändert. Den Verwalter-Bereich im Frontend dürfen Benutzer mit dem Recht „Administrationszugriff“ für die Komponente nutzen; Status und Zahlungen ändern braucht zusätzlich „Bearbeiten“. Die Verwalter-Benachrichtigungen gehen an Benutzer mit „Administrationszugriff“, die „System-E-Mails empfangen“ aktiviert haben, und an den Trainer des Termins.

## Lizenz

GNU General Public License Version 2 oder später, siehe `LICENSE.txt`.

© 2026 CourseManager Contributors
