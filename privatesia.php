<?php
require __DIR__ . '/includes/app.php';

$site = config('site_name', 'Sofra');
legal_header('Politika e privatësisë', 'Këtu shpjegohet cilat të dhëna i mbledh ' . $site . ', pse i mbledh dhe çka mund të kërkosh.');
?>
<h2>1. Kush përgjigjet për të dhënat</h2>
<p>Administratori i kësaj faqeje, si projekt studentor. Kontakti: <?= legal_contact() ?>.</p>

<h2>2. Cilat të dhëna i mbledhim</h2>
<div class="table-scroll">
<table>
    <thead><tr><th>Të dhënat</th><th>Pse</th><th>Sa ruhen</th></tr></thead>
    <tbody>
        <tr><td>Emri, email-i dhe data e regjistrimit</td><td>Për llogarinë dhe për hyrjen</td><td>Derisa të fshihet llogaria</td></tr>
        <tr><td>Fjalëkalimi, vetëm i koduar (hash)</td><td>Për hyrjen; askush nuk e lexon dot</td><td>Derisa të fshihet llogaria</td></tr>
        <tr><td>Vlerësimet: yjet, komenti, data</td><td>Për t'i shfaqur te restorantet</td><td>Derisa t'i fshish ti ose të fshihet llogaria</td></tr>
        <tr><td>Sesioni i hyrjes</td><td>Që të mbetesh i kyçur</td><td>Deri në dalje, ose fshihet pas një kohe pa përdorim</td></tr>
        <tr><td>Provat e gabuara të hyrjes, me email të koduar</td><td>Për mbrojtje nga hakimi</td><td>Vlejnë 15 minuta dhe fshihen me provat e radhës</td></tr>
        <tr><td>Hyrjet dhe provat te paneli i adminit: koha dhe lloji i shfletuesit, pa adresë IP</td><td>Që administratori t'i vërejë hyrjet e huaja</td><td>90 ditë</td></tr>
    </tbody>
</table>
</div>
<p>Nuk përdorim reklama, statistika përcjellëse ose mjete të rrjeteve sociale, dhe nuk i shesim të dhënat.</p>

<h2>3. Baza e përpunimit</h2>
<p>Të dhënat e llogarisë i përdorim për shërbimin që e kërkon kur regjistrohesh. Provat e hyrjes i përdorim sepse kemi interes të ligjshëm ta mbrojmë faqen dhe llogaritë.</p>

<h2>4. Kush i sheh</h2>
<ul>
    <li><strong>Të gjithë vizitorët:</strong> emrin tënd dhe vlerësimet e miratuara. Email-i nuk shfaqet publikisht.</li>
    <li><strong>Administratori:</strong> vlerësimet dhe të dhënat e llogarisë në databazë, për moderim dhe mirëmbajtje.</li>
    <li><strong>Wasmer:</strong> kompania ku është e hostuar faqja dhe databaza. Si çdo host, mund të regjistrojë të dhëna teknike, si adresa IP, sipas <a href="https://wasmer.io/policies/privacy" rel="noopener">politikës së vet</a>.</li>
</ul>

<h2>5. Si i mbrojmë</h2>
<p>Faqja punon vetëm me HTTPS, fjalëkalimet ruhen të koduara, provat e hyrjes janë të kufizuara dhe linku i adminit ruhet vetëm i koduar. Megjithatë, asnjë faqe nuk është plotësisht e sigurt.</p>

<h2>6. Të drejtat e tua</h2>
<p>Mund të kërkosh t'i shohësh të dhënat e tua, t'i korrigjosh, t'i fshish, t'i marrësh në kopje, si dhe ta kufizosh ose ta kundërshtosh përdorimin e tyre. Vlerësimet i ndryshon dhe i fshin vetë te <strong>Vlerësimet e mia</strong>. Fjalëkalimin e ndërron dhe llogarinë e fshin vetë te <strong>Llogaria ime</strong>, duke klikuar emrin tënd lart. Për të tjerat, na shkruaj te kontakti më lart.</p>
<p>Në Kosovë këto të drejta i mbron Ligji Nr. 06/L-082 për Mbrojtjen e të Dhënave Personale. Ankesë mund të bësh te <a href="https://aip.rks-gov.net/" rel="noopener">Agjencia për Informim dhe Privatësi</a>.</p>

<h2>7. Të miturit</h2>
<p>Nëse je i mitur, regjistrohu vetëm me lejen e prindit ose kujdestarit. Prindi mund të kërkojë fshirjen e llogarisë.</p>

<h2>8. Ndryshimet</h2>
<p>Nëse ndryshon mënyra si i përdorim të dhënat, e përditësojmë këtë faqe dhe datën lart.</p>
<?php legal_footer(); ?>
