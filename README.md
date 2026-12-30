# Brute-Force-Schutz

Sperrt die Anmeldung vorübergehend, wenn von derselben IP-Adresse zu viele
Fehlversuche für ein Konto kommen. Damit läuft ein Angriff, der Passwörter
durchprobiert, nach wenigen Versuchen ins Leere.

## Wie es wirkt

Die App zählt fehlgeschlagene Anmeldungen je Kombination aus Benutzername und
IP-Adresse. Überschreitet die Zahl innerhalb eines Zeitfensters die erlaubte
Toleranz, wird die Anmeldung für diese Kombination für die eingestellte Dauer
abgewiesen — mit einem Hinweis, wie lange noch. Andere Nutzer und andere
Adressen sind davon nicht betroffen. Für falsche Kennwörter an öffentlichen
Links gilt dasselbe je Link und IP-Adresse.

Ein Hintergrundauftrag (`OCA\BruteForceProtection\Jobs\ExpireOldAttempts`)
räumt abgelaufene Einträge auf. Er läuft mit dem normalen Cron des Servers;
ohne funktionierenden Cron wächst die Tabelle.

**Zusammenspiel mit owncloud.online:** Ist diese App aktiv, übernimmt sie die
Anmeldebremse vollständig. Der im Server eingebaute Schutz tritt dann zurück
und zählt nicht doppelt mit. Ist die App deaktiviert, greift wieder der Server.
Beide Wege zeigen dieselbe Meldung samt Link zum Zurücksetzen des Passworts.

## Voraussetzungen

* owncloud.online ab 11.1
* PHP 8.4
* ein laufender Cron (`occ background:cron` empfohlen)

## Installation

Über den Market in den Server-Einstellungen, oder von Hand:

```bash
cd /var/www/owncloud.online/apps
git clone https://github.com/BWTECH-github/brute_force_protection.git
chown -R www-data:www-data brute_force_protection
sudo -u www-data php8.4 ../occ app:enable brute_force_protection
```

## Einstellungen

Einstellungen → Sicherheit. Drei Werte:

| Einstellung | Schlüssel | Standard | Bedeutung |
| --- | --- | --- | --- |
| Erlaubte Fehlversuche | `brute_force_protection_fail_tolerance` | `3` | Ab dem wievielten Fehlversuch gesperrt wird |
| Zeitfenster | `brute_force_protection_time_threshold` | `60` | Über wie viele Sekunden die Fehlversuche gezählt werden |
| Sperrdauer | `brute_force_protection_ban_period` | `300` | Wie lange die Sperre gilt, in Sekunden |

Auch per Kommandozeile setzbar:

```bash
sudo -u www-data php8.4 occ config:app:set brute_force_protection \
  brute_force_protection_fail_tolerance --value=5
```

## Umzug von einer älteren Instanz

Die Einstellungen stehen in `oc_appconfig` unter `appid=brute_force_protection`
und werden nach einem Umzug der Datenbank unverändert weiter gelesen, die
Tabellen `oc_bfp_failed_logins` und `oc_bfp_link_accesses` ebenso.

Kommt die Datenbank noch aus der Zeit der Vorgänger-App **security** (ownCloud
bis 10.0.8), liegen die drei Werte dort unter `appid=security` mit denselben
Schlüsselnamen. Wird brute_force_protection auf so einer Datenbank zum ersten
Mal installiert und hat noch keinen eigenen Wert, übernimmt sie diese Werte
(Reparaturschritt `ImportLegacySecuritySettings`, Hinweis im Serverprotokoll).
Die Werte werden so gelesen wie von security selbst (ganzzahliger Anteil, also
`600.0` → 600); nur was dabei nicht größer als 0 ist, bleibt beim Standard.
Eigene Werte werden nie überschrieben, der Altbestand bleibt liegen. War die App
in der alten Datenbank schon installiert, gilt ihr eigener Stand.

Achtung: security drosselte nur Anmeldungen. brute_force_protection wendet
dieselben drei Werte auch auf falsche Kennwörter an öffentlichen Links an (je
Link und Adresse). Wer in security etwa nur einen Fehlversuch erlaubt hatte,
sperrt nach dem Umzug auch Link-Besucher nach dem ersten Tippfehler für die
ganze Sperrdauer.

Die App ist nicht standardmäßig eingeschaltet. Kennt die alte Datenbank sie
noch nicht, installiert `occ upgrade` sie deshalb nicht; die Übernahme läuft
erst, wenn sie nach dem Upgrade eingeschaltet wird:

```bash
sudo -u www-data php8.4 occ app:enable brute_force_protection
```

## Hinweise zum Betrieb

**Hinter einem Reverse-Proxy** sieht der Server als Absender jeder Anfrage den
Proxy. Ohne korrekt gesetztes `trusted_proxies` in der `config.php` landen alle
Fehlversuche auf einer einzigen Adresse — dann sperrt die App entweder alle
gemeinsam oder gar nicht. Das ist die häufigste Fehlkonfiguration.

**Hinter einer Firewall, die Absenderadressen ersetzt** (Quell-NAT), passiert
dasselbe, und `trusted_proxies` hilft dort nicht: Die echte Adresse kommt gar
nicht erst an. Dann muss die Firewall sie durchlassen oder ein Proxy davor sie
in `X-Forwarded-For` mitgeben. Unter welcher Adresse der Server die eigene
Anfrage sieht, zeigt die Karte unter Einstellungen → Sicherheit; bei
fehlgeschlagenen Anmeldungen steht sie in `owncloud.log` unter `remoteAddr`. Ist
es bei allen dieselbe, trifft eine Sperre alle, die dasselbe Konto oder denselben
Link benutzen.

**Die Sperre ersetzt keine starken Passwörter.** Sinnvoll ergänzt wird sie
durch die Passwortrichtlinie und eine Zwei-Faktor-Anmeldung.

## Fehlersuche

| Symptom | Ursache | Abhilfe |
| --- | --- | --- |
| Ein Konto wird von fremden Fehlversuchen mitgesperrt | Alle Anfragen kommen mit derselben Adresse an | `trusted_proxies` auf die Proxy-Adresse setzen; bei einer Firewall siehe oben |
| Ein Konto wird immer wieder gesperrt | Ein Gerät oder Programm (Kalender, Netzlaufwerk, Synchronisation) meldet sich weiter mit dem alten Kennwort an | Kennwort dort ändern; `owncloud.log` nennt Zeit und Adresse |
| Ein Konto wird trotz richtigen Kennworts gesperrt | Anmeldung mit der E-Mail-Adresse: Bis owncloud.online 11.1.4 zählt sie als Fehlversuch | Mit dem Benutzernamen anmelden oder auf 11.1.5 aktualisieren |

## Herkunft

Fork der gleichnamigen ownCloud-App, gepflegt von der BW-Tech GmbH für
owncloud.online und PHP 8.4. Lizenz: GPLv2.
