<?php
// RSS-csatorna a Napi elmélkedéshez (aa.vilix.hu/feed)
// - a napok.js-ből olvas, nincs külön adat
// - az utolsó 7 nap; az új nap reggel 6:00-kor (budapesti idő) jelenik meg
// - a józanság-üzenet szándékosan nincs benne (az a telefonon tárolt dátumból jön)

const OLDAL   = 'https://aa.vilix.hu/';
const NAPOK   = 7;
const ORA     = 6;   // ekkortól számít "mai"-nak az új nap

$tz  = new DateTimeZone('Europe/Budapest');
$most = new DateTimeImmutable('now', $tz);
$kezd = $most->setTime(0, 0);
if ((int)$most->format('G') < ORA) $kezd = $kezd->modify('-1 day');

// --- a napok.js beolvasása ---
$js = @file_get_contents(__DIR__ . '/napok.js');
$napok = [];
if ($js !== false && preg_match_all('/"(\d\d-\d\d)": \{datum: `(.*?)`, tartalom: `(.*?)`\}/s', $js, $m, PREG_SET_ORDER)) {
    foreach ($m as $t) $napok[$t[1]] = $t[3];
}
if (count($napok) < 300) {   // valami elromlott a napok.js-ben – inkább hiba, mint üres csatorna
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'A napok.js nem olvasható.';
    exit;
}

$honapok = ['január','február','március','április','május','június','július','augusztus','szeptember','október','november','december'];
$hetnapok = ['vasárnap','hétfő','kedd','szerda','csütörtök','péntek','szombat'];

function x($s) { return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8'); }
function cdata($s) { return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $s) . ']]>'; }

$elemek = '';
for ($i = 0; $i < NAPOK; $i++) {
    $nap = $kezd->modify("-$i day");
    $kulcs = $nap->format('m-d');
    if (!isset($napok[$kulcs])) continue;
    $html = trim($napok[$kulcs]);

    $cim = '';
    if (preg_match('~<h4>(.*?)</h4>~s', $html, $h)) {
        $cim = trim(html_entity_decode(strip_tags($h[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $cim = str_replace("\u{00AD}", '', $cim);   // feltételes elválasztás ki a címből
    }
    $datum = $nap->format('Y') . '. ' . $honapok[(int)$nap->format('n') - 1] . ' ' . (int)$nap->format('j') . '., ' . $hetnapok[(int)$nap->format('w')];
    $teljesCim = $datum . ($cim !== '' ? ' – ' . $cim : '');
    $link = OLDAL . '?nap=' . $nap->format('Y-m-d');

    $elemek .= "  <item>\n"
        . '    <title>' . x($teljesCim) . "</title>\n"
        . '    <link>' . x($link) . "</link>\n"
        . '    <guid isPermaLink="false">aa.vilix.hu-' . $nap->format('Y-m-d') . "</guid>\n"
        . '    <pubDate>' . $nap->setTime(ORA, 0)->format(DATE_RSS) . "</pubDate>\n"
        . '    <description>' . cdata($html) . "</description>\n"
        . "  </item>\n";
}

$utolso = $kezd->setTime(ORA, 0)->format(DATE_RSS);
$etag = '"' . md5($utolso . filemtime(__DIR__ . '/napok.js') . filemtime(__FILE__)) . '"';

header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=900');
header('ETag: ' . $etag);
if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title>Napi elmélkedés</title>
  <link><?= OLDAL ?></link>
  <atom:link href="<?= OLDAL ?>feed" rel="self" type="application/rss+xml"/>
  <description>Minden reggel egy új napi elmélkedés.</description>
  <language>hu</language>
  <lastBuildDate><?= $utolso ?></lastBuildDate>
  <ttl>60</ttl>
  <image>
    <url><?= OLDAL ?>icons/favicon-192.png</url>
    <title>Napi elmélkedés</title>
    <link><?= OLDAL ?></link>
  </image>
<?= $elemek ?></channel>
</rss>
