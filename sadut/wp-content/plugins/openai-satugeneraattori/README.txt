OpenAI Satugeneraattori
======================

WordPress-plugini, joka generoi ajastetusti lastensatuja satunnaisilla aiheilla ja liittaa niihin OpenAI:lla luodut kuvat.

Asennus
1. Kopioi kansio openai-satugeneraattori WordPressin hakemistoon wp-content/plugins/.
2. Aktivoi plugini kohdassa Lisäosat.
3. Mene kohtaan Asetukset > OpenAI Satugeneraattori.
4. Lisaa OpenAI API-avain.
5. Aseta ajastusvali ja satujen maara (esim. 5 satua / ajo).
6. Tallenna asetukset.

Kaytto
- Plugini ajaa WP-Cronilla automaattisesti valitulla valilla.
- Voit testata toimintaa napilla "Generoi nyt heti".
- Luodut sadut lisataan kategorialla "Lastensadut".
- Kuva asetetaan artikkelin artikkelikuvaksi.

Huomio
- WP-Cron vaatii sivustoliikennetta toimiakseen.
- OpenAI-kutsut aiheuttavat API-kustannuksia.
