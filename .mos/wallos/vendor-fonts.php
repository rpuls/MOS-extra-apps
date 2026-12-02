<?php
// Build step: serve the Barlow font files that styles/barlow.css loads from fonts.gstatic.com from the app itself, checksum-pinned.
$pins = [
    'https://fonts.gstatic.com/s/barlow/v12/7cHpv4kjgoGqM7E_A8s52Hs.woff2' => '640b08f23faab6e8f508183afe1defa8aa4ef6744daf0195cb886a4a554b8e6d',
    'https://fonts.gstatic.com/s/barlow/v12/7cHpv4kjgoGqM7E_Ass52Hs.woff2' => 'e117aea294873c889a6118be17dedae219b12e46a4a039c420fbb032aa0acde5',
    'https://fonts.gstatic.com/s/barlow/v12/7cHpv4kjgoGqM7E_DMs5.woff2' => '7c9c80a6c32c0619d61c28f28723e68c5f8f75163e77ee5cf64c39e640e0d71e',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E30-8s51os.woff2' => '2b14e8397d552f351a4396dec25ec5da1348865683100e94c4ab0faea4a9a254',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E30-8s6FospT4.woff2' => '38d039c4c2f3be41814dbf1df8da6987cfc423aac20f25f29b5d42f77c5573aa',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E30-8s6VospT4.woff2' => 'f39ee9135a2f3b7589198d1ac499c9977a3550afc819083f078bd212d762d021',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3_-gs51os.woff2' => '7c0597b1b0c771139c958982210f05b275993037f0f3ba20d7a9300a0741dc80',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3_-gs6FospT4.woff2' => '0dacb9e9ef7c1f47f05d00fcd0e50c816e0525cb2ade89e0684a98c08354b7fd',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3_-gs6VospT4.woff2' => 'c2112123d3e95728befd75dcbd262b213509a77625075eb036f3d7f5fd0295b0',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3p-ks51os.woff2' => '6563f08627fa2cd60c0c300318405b6f545f0d7f469df6ba87c9e31ecc987217',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3p-ks6FospT4.woff2' => 'ba3ed9c9bb363a8072d08d572b6bf8b74b7a526a35f2840782a7484cb73a6ad4',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3p-ks6VospT4.woff2' => '5ad49c15f3f437bc90c3ac9876571075f8c484bc39e07fd23e07c3907f264721',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3t-4s51os.woff2' => '65a47caa5183b035bf78d0f93adbe5cea500333410259c54abf2de356740df7e',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3t-4s6FospT4.woff2' => '9a81498f1a49816a9be29731ad69b89147980eb7b4f483fde6996047800e7375',
    'https://fonts.gstatic.com/s/barlow/v12/7cHqv4kjgoGqM7E3t-4s6VospT4.woff2' => '68548b453a6799bd3dbe23d6025305801713b490b839dbf6fe03736cc712b514',
];
$css = '/var/www/html/styles/barlow.css';
$dir = '/var/www/html/styles/fonts/barlow';
@mkdir($dir, 0755, true);
$text = file_get_contents($css);
foreach ($pins as $url => $sum) {
    $body = file_get_contents($url);
    if ($body === false || hash('sha256', $body) !== $sum) {
        fwrite(STDERR, "$url does not match its pinned checksum\n");
        exit(1);
    }
    file_put_contents($dir . '/' . basename($url), $body);
    $text = str_replace($url, 'fonts/barlow/' . basename($url), $text, $count);
    if ($count === 0) {
        fwrite(STDERR, "$url is no longer in barlow.css\n");
        exit(1);
    }
}
if (str_contains($text, 'fonts.gstatic.com')) {
    fwrite(STDERR, "barlow.css loads a font file this script does not pin\n");
    exit(1);
}
file_put_contents($css, $text);
echo 'vendored ', count($pins), " font files\n";
