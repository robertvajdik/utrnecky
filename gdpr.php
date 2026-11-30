<?php
require __DIR__ . '/inc/bootstrap.php';

$active = 'gdpr';
$title = t('gdpr.title');
$op = gdpr_operator();
$months = gdpr_retention_months();
$ga = ga_id() !== '';
$rc = recaptcha_site_key() !== '';
$cs = lang() === 'cs';

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 class="h1"><?= e(t('gdpr.title')) ?></h1>
    <p class="lead"><?= e(t('gdpr.lead')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap narrow prose legal">
<?php if ($cs): ?>
    <h2>1. Kdo vaše údaje zpracovává</h2>
    <p>Správcem osobních údajů je <strong><?= e($op['name']) ?></strong><?= $op['ico'] !== '' ? ', IČO ' . e($op['ico']) : '' ?>, <?= e($op['address']) ?>,
      provozovatel vinotéky <?= e(cfg('site_name')) ?> (dále „my“).
      Kontakt: <?= cfg('email') ? protected_contact('email') : '' ?><?= cfg('phone') ? ', ' . protected_contact('phone') : '' ?>.</p>

    <h2>2. Jaké údaje, proč a na jakém základě</h2>
    <table class="legal-table">
      <thead><tr><th>Účel</th><th>Údaje</th><th>Právní základ</th></tr></thead>
      <tbody>
        <tr><td>Rezervace stolu a rezervace na akci</td><td>jméno, e-mail, telefon, počet osob, datum a čas, poznámka</td><td>plnění smlouvy / jednání o ní (čl. 6 odst. 1 písm. b) GDPR)</td></tr>
        <tr><td>Poptávka soukromé akce</td><td>jméno, e-mail, telefon, typ a datum akce, počet osob, catering, zpráva</td><td>jednání o smlouvě na vaši žádost (čl. 6 odst. 1 písm. b) GDPR)</td></tr>
        <tr><td>Potvrzovací a provozní e-maily</td><td>e-mail, údaje rezervace</td><td>plnění smlouvy (čl. 6 odst. 1 písm. b) GDPR)</td></tr>
        <tr><td>Fotografie z akcí a z vinotéky ve <a href="galerie">fotogalerii</a></td><td>podoba osob zachycených na fotografii, případně popisek</td><td>oprávněný zájem na prezentaci vinotéky a jejích akcí (čl. 6 odst. 1 písm. f) GDPR); u fotografií, kde je konkrétní osoba hlavním motivem, váš souhlas (čl. 6 odst. 1 písm. a) GDPR) – <a href="#fotografie">více níže</a></td></tr>
        <tr><td>Ochrana formulářů před spamem<?= $rc ? ' (Google reCAPTCHA)' : '' ?></td><td>technické údaje prohlížeče, IP adresa</td><td>oprávněný zájem na bezpečnosti webu (čl. 6 odst. 1 písm. f) GDPR)</td></tr>
        <?php if ($ga): ?><tr><td>Měření návštěvnosti (Google Analytics)</td><td>anonymizované údaje o návštěvě, cookies</td><td>váš souhlas (čl. 6 odst. 1 písm. a) GDPR) – jen pokud ho udělíte v liště cookies</td></tr><?php endif; ?>
      </tbody>
    </table>
    <p>Údaje nám poskytujete dobrovolně; bez jména a kontaktu však rezervaci nemůžeme přijmout ani potvrdit. Nepoužíváme je k marketingu, nepředáváme je k reklamním účelům a neprovádíme automatizované rozhodování ani profilování.</p>

    <h2>3. Jak dlouho údaje uchováváme</h2>
    <p>Údaje z rezervací a poptávek uchováváme <strong><?= $months ?> měsíců</strong> od data rezervace či akce; poté se automaticky smažou. Pokud z rezervace vznikne účetní doklad, uchováváme jej po dobu stanovenou zákonem.
      Fotografie ve fotogalerii zůstávají zveřejněné, dokud je sami neodstraníme nebo dokud nás o jejich odstranění nepožádáte.</p>

    <h2 id="fotografie">4. Fotografie ve fotogalerii</h2>
    <p>Na akcích a ve vinotéce občas fotografujeme a vybrané fotky zveřejňujeme ve <a href="galerie">fotogalerii</a> na tomto webu a u příslušné akce. Fotíme hlavně atmosféru, prostor a skupiny hostů; fotografie, na které je výrazně zachycen konkrétní host (portrét), zveřejníme jen s jeho souhlasem.</p>
    <ul>
      <li><strong>Nechcete být na fotkách?</strong> Řekněte to prosím na místě obsluze nebo fotografovi – nebudeme vás fotit, případně fotky s vámi nezveřejníme.</li>
      <li><strong>Jste na zveřejněné fotce a nechcete tam být?</strong> Napište nám na kontakt výše a pošlete odkaz na fotku (u každé fotky je tlačítko „Sdílet“ → „Kopírovat odkaz“). Fotku bez zbytečného odkladu odstraníme nebo vás na ní znečitelníme – obvykle do několika dní, nejpozději do jednoho měsíce. Důvod uvádět nemusíte.</li>
      <li>Fotky nepoužíváme k identifikaci osob, k rozpoznávání obličejů ani k reklamě třetích stran a jména hostů k nim neuvádíme.</li>
      <li>Fotky mohou návštěvníci webu sdílet odkazem (např. na Facebook nebo WhatsApp). Po odstranění z galerie přestane odkaz fotku zobrazovat; kopie, které si někdo uložil nebo nahrál jinam, už bohužel ovlivnit nemůžeme.</li>
    </ul>

    <h2>5. Kdo k údajům má přístup</h2>
    <p>K údajům mají přístup jen naši pověření pracovníci (správci webu). Dále je zpracovávají tito zpracovatelé a poskytovatelé služeb:</p>
    <ul>
      <li>poskytovatel webhostingu a e-mailu (uložení dat a doručení e-mailů v rámci EU),</li>
      <li>Google Ireland Ltd. – mapa (Google Maps), písma (Google Fonts)<?= $rc ? ', ochrana formulářů (reCAPTCHA)' : '' ?><?= $ga ? ' a měření návštěvnosti (Google Analytics, jen s vaším souhlasem)' : '' ?>. Při jejich použití může dojít k předání údajů do USA na základě rámce EU–USA Data Privacy Framework.</li>
    </ul>

    <p class="small">Aktuální počasí na webu načítá náš server ze služby <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo.com</a> (licence CC BY 4.0); vaše údaje se jí nepředávají.</p>

    <h2>6. Cookies</h2>
    <ul>
      <li><strong>Nezbytné</strong> – cookie relace (zapamatování jazyka a ochrana formulářů). Bez nich web nefunguje, souhlas nevyžadují.</li>
      <?php if ($ga): ?><li><strong>Analytické</strong> – Google Analytics, pouze s vaším souhlasem. Souhlas můžete kdykoli změnit přes odkaz „<a href="#" data-cookie-open><?= e(t('cookies.settings')) ?></a>“ v patičce webu.</li><?php endif; ?>
      <li><strong>Třetích stran</strong> – vložená mapa Google<?= $rc ? ' a reCAPTCHA' : '' ?> mohou ukládat vlastní cookies podle zásad společnosti Google.</li>
    </ul>

    <h2>7. Vaše práva</h2>
    <p>Máte právo na přístup ke svým údajům, jejich opravu, výmaz, omezení zpracování, přenositelnost a právo vznést námitku. Pokud zpracování probíhá na základě souhlasu, můžete ho kdykoli odvolat. Stačí nám napsat na kontakt výše – vyřídíme to bez zbytečného odkladu, nejpozději do jednoho měsíce.</p>
    <p>Máte také právo podat stížnost u dozorového úřadu: Úřad pro ochranu osobních údajů, Pplk. Sochora 27, 170 00 Praha 7, <a href="https://uoou.gov.cz" target="_blank" rel="noopener">uoou.gov.cz</a>.</p>
<?php else: ?>
    <h2>1. Who processes your data</h2>
    <p>The data controller is <strong><?= e($op['name']) ?></strong><?= $op['ico'] !== '' ? ', company ID ' . e($op['ico']) : '' ?>, <?= e($op['address']) ?>,
      operator of the wine bar <?= e(cfg('site_name')) ?> (“we”).
      Contact: <?= cfg('email') ? protected_contact('email') : '' ?><?= cfg('phone') ? ', ' . protected_contact('phone') : '' ?>.</p>

    <h2>2. What data, why and on what legal basis</h2>
    <table class="legal-table">
      <thead><tr><th>Purpose</th><th>Data</th><th>Legal basis</th></tr></thead>
      <tbody>
        <tr><td>Table and event bookings</td><td>name, email, phone, number of guests, date and time, note</td><td>performance of a contract (Art. 6(1)(b) GDPR)</td></tr>
        <tr><td>Private event enquiries</td><td>name, email, phone, event type and date, guests, catering, message</td><td>steps prior to a contract at your request (Art. 6(1)(b) GDPR)</td></tr>
        <tr><td>Confirmation and service emails</td><td>email, booking details</td><td>performance of a contract (Art. 6(1)(b) GDPR)</td></tr>
        <tr><td>Photos from events and the wine bar in the <a href="galerie">photo gallery</a></td><td>the likeness of people in the photo, possibly a caption</td><td>legitimate interest in presenting the wine bar and its events (Art. 6(1)(f) GDPR); for photos where a specific person is the main subject, your consent (Art. 6(1)(a) GDPR) – <a href="#photos">see below</a></td></tr>
        <tr><td>Spam protection of forms<?= $rc ? ' (Google reCAPTCHA)' : '' ?></td><td>browser technical data, IP address</td><td>legitimate interest in website security (Art. 6(1)(f) GDPR)</td></tr>
        <?php if ($ga): ?><tr><td>Visitor statistics (Google Analytics)</td><td>anonymised visit data, cookies</td><td>your consent (Art. 6(1)(a) GDPR) – only if given in the cookie bar</td></tr><?php endif; ?>
      </tbody>
    </table>
    <p>Providing data is voluntary, but without a name and contact we cannot accept or confirm a booking. We do not use your data for marketing, do not pass it on for advertising and do not carry out automated decision-making or profiling.</p>

    <h2>3. How long we keep data</h2>
    <p>Booking and enquiry data are kept for <strong><?= $months ?> months</strong> from the booking or event date and are then deleted automatically. Accounting documents are kept for the period required by law.
      Photos in the gallery stay published until we remove them or until you ask us to remove them.</p>

    <h2 id="photos">4. Photos in the gallery</h2>
    <p>We sometimes take photos at events and in the wine bar and publish selected ones in the <a href="galerie">photo gallery</a> on this website and with the relevant event. We mainly capture the atmosphere, the venue and groups of guests; a photo where a specific guest is clearly the main subject (a portrait) is published only with their consent.</p>
    <ul>
      <li><strong>Don’t want to be photographed?</strong> Just tell our staff or the photographer on the spot – we won’t photograph you, or we won’t publish photos of you.</li>
      <li><strong>You are in a published photo and don’t want to be?</strong> Contact us using the details above and send the link to the photo (each photo has a “Share” → “Copy link” button). We will remove the photo or blur you without undue delay – usually within a few days, within one month at the latest. You don’t have to give a reason.</li>
      <li>We do not use the photos to identify people, for face recognition or for third-party advertising, and we do not name guests in them.</li>
      <li>Visitors can share photos by link (e.g. on Facebook or WhatsApp). Once a photo is removed from the gallery, the link stops showing it; unfortunately we cannot control copies that someone has saved or uploaded elsewhere.</li>
    </ul>

    <h2>5. Who has access</h2>
    <p>Only our authorised staff (website administrators). Data are also processed by these service providers:</p>
    <ul>
      <li>our web hosting and email provider (data storage and email delivery within the EU),</li>
      <li>Google Ireland Ltd. – map (Google Maps), fonts (Google Fonts)<?= $rc ? ', form protection (reCAPTCHA)' : '' ?><?= $ga ? ' and visitor statistics (Google Analytics, only with your consent)' : '' ?>. This may involve transfers to the USA under the EU–US Data Privacy Framework.</li>
    </ul>

    <p class="small">The current weather shown on the site is fetched by our server from <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo.com</a> (CC BY 4.0); none of your data is passed to it.</p>

    <h2>6. Cookies</h2>
    <ul>
      <li><strong>Necessary</strong> – session cookie (language and form protection). Required for the site to work; no consent needed.</li>
      <?php if ($ga): ?><li><strong>Analytics</strong> – Google Analytics, only with your consent. You can change it any time via “<a href="#" data-cookie-open><?= e(t('cookies.settings')) ?></a>” in the footer.</li><?php endif; ?>
      <li><strong>Third party</strong> – the embedded Google map<?= $rc ? ' and reCAPTCHA' : '' ?> may set their own cookies under Google’s policies.</li>
    </ul>

    <h2>7. Your rights</h2>
    <p>You have the right of access, rectification, erasure, restriction of processing, data portability and the right to object. Where processing is based on consent, you may withdraw it at any time. Just contact us using the details above – we will respond without undue delay and within one month at the latest.</p>
    <p>You may also lodge a complaint with the supervisory authority: Úřad pro ochranu osobních údajů (Office for Personal Data Protection), Pplk. Sochora 27, 170 00 Praha 7, Czech Republic, <a href="https://uoou.gov.cz" target="_blank" rel="noopener">uoou.gov.cz</a>.</p>
<?php endif; ?>
    <p class="muted small"><?= e(t('gdpr.updated')) ?> <?= e(date('j. n. Y', (int) setting('gdpr_updated_ts', filemtime(__FILE__)))) ?></p>
  </div>
</section>
<?php require ROOT . '/inc/footer.php';
