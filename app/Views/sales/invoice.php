<?php
$pdfMode = !empty($pdfMode);

$totalTtc = (float)($sale['total_ttc'] ?? 0);
$totalHt = 0.0;
$totalTva = 0.0;
$tvaBreakdown = [];

foreach ($items as $calcItem) {
    $itemRate = (float)($calcItem['tva_rate'] ?? 20);
    $itemTtc = (float)($calcItem['sous_total'] ?? 0);
    $itemHt = $itemRate > 0 ? round($itemTtc / (1 + ($itemRate / 100)), 2) : $itemTtc;
    $itemTva = round($itemTtc - $itemHt, 2);

    $totalHt += $itemHt;
    $totalTva += $itemTva;

    $rateKey = number_format($itemRate, 2, '.', '');
    if (!isset($tvaBreakdown[$rateKey])) {
        $tvaBreakdown[$rateKey] = ['base_ht' => 0.0, 'montant_tva' => 0.0];
    }
    $tvaBreakdown[$rateKey]['base_ht'] += $itemHt;
    $tvaBreakdown[$rateKey]['montant_tva'] += $itemTva;
}

ksort($tvaBreakdown, SORT_NUMERIC);
$totalHt = round($totalHt, 2);
$totalTva = round($totalTva, 2);

if (!function_exists('invoiceDecode')) {
    function invoiceDecode($value): string
    {
        return html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('invoiceEscape')) {
    function invoiceEscape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('invoiceClip')) {
    function invoiceClip($value, int $max = 180): string
    {
        $text = trim(invoiceDecode($value));
        if ($text === '') {
            return '';
        }
        if (function_exists('mb_substr') && function_exists('mb_strlen')) {
            return mb_strlen($text, 'UTF-8') > $max ? mb_substr($text, 0, $max, 'UTF-8') . '…' : $text;
        }
        return strlen($text) > $max ? substr($text, 0, $max) . '…' : $text;
    }
}

if (!function_exists('invoiceMoney')) {
    function invoiceMoney(float $amount, string $currency = 'MAD'): string
    {
        return number_format($amount, 2, ',', ' ') . ' ' . trim($currency ?: 'MAD');
    }
}

if (!function_exists('invoiceFrenchUnderHundred')) {
    function invoiceFrenchUnderHundred(int $number): string
    {
        $units = [0 => 'zéro', 1 => 'un', 2 => 'deux', 3 => 'trois', 4 => 'quatre', 5 => 'cinq', 6 => 'six', 7 => 'sept', 8 => 'huit', 9 => 'neuf', 10 => 'dix', 11 => 'onze', 12 => 'douze', 13 => 'treize', 14 => 'quatorze', 15 => 'quinze', 16 => 'seize'];
        $tens = [20 => 'vingt', 30 => 'trente', 40 => 'quarante', 50 => 'cinquante', 60 => 'soixante'];

        if ($number <= 16) {
            return $units[$number];
        }
        if ($number < 20) {
            return 'dix-' . $units[$number - 10];
        }
        if ($number < 70) {
            $ten = intdiv($number, 10) * 10;
            $unit = $number % 10;
            if ($unit === 0) {
                return $tens[$ten];
            }
            if ($unit === 1) {
                return $tens[$ten] . ' et un';
            }
            return $tens[$ten] . '-' . $units[$unit];
        }
        if ($number < 80) {
            if ($number === 71) {
                return 'soixante et onze';
            }
            return 'soixante-' . invoiceFrenchUnderHundred($number - 60);
        }
        if ($number === 80) {
            return 'quatre-vingts';
        }
        if ($number < 100) {
            return 'quatre-vingt-' . invoiceFrenchUnderHundred($number - 80);
        }
        return (string)$number;
    }
}

if (!function_exists('invoiceFrenchNumber')) {
    function invoiceFrenchNumber(int $number): string
    {
        if ($number === 0) {
            return 'zéro';
        }
        if ($number < 0) {
            return 'moins ' . invoiceFrenchNumber(abs($number));
        }

        $parts = [];

        $billions = intdiv($number, 1000000000);
        if ($billions > 0) {
            $parts[] = $billions === 1 ? 'un milliard' : invoiceFrenchNumber($billions) . ' milliards';
            $number %= 1000000000;
        }

        $millions = intdiv($number, 1000000);
        if ($millions > 0) {
            $parts[] = $millions === 1 ? 'un million' : invoiceFrenchNumber($millions) . ' millions';
            $number %= 1000000;
        }

        $thousands = intdiv($number, 1000);
        if ($thousands > 0) {
            $parts[] = $thousands === 1 ? 'mille' : invoiceFrenchNumber($thousands) . ' mille';
            $number %= 1000;
        }

        if ($number > 0) {
            $hundreds = intdiv($number, 100);
            $remainder = $number % 100;

            if ($hundreds > 0) {
                if ($hundreds === 1) {
                    $parts[] = 'cent';
                } else {
                    $parts[] = $remainder === 0 ? invoiceFrenchUnderHundred($hundreds) . ' cents' : invoiceFrenchUnderHundred($hundreds) . ' cent';
                }
            }

            if ($remainder > 0) {
                $parts[] = invoiceFrenchUnderHundred($remainder);
            }
        }

        return trim(implode(' ', $parts));
    }
}

if (!function_exists('invoiceAmountInWords')) {
    function invoiceAmountInWords(float $amount, string $currency): string
    {
        $integer = (int)floor($amount);
        $decimals = (int)round(($amount - $integer) * 100);

        if ($decimals === 100) {
            $integer++;
            $decimals = 0;
        }

        $currencyUpper = strtoupper(trim($currency));
        $mainUnit = $currencyUpper === 'MAD' ? ($integer > 1 ? 'dirhams' : 'dirham') : strtolower($currency ?: 'MAD');
        $subUnit = $currencyUpper === 'MAD' ? ($decimals > 1 ? 'centimes' : 'centime') : ($decimals > 1 ? 'centimes' : 'centime');

        $words = invoiceFrenchNumber($integer) . ' ' . $mainUnit;
        if ($decimals > 0) {
            $words .= ' et ' . invoiceFrenchNumber($decimals) . ' ' . $subUnit;
        }

        return ucfirst($words);
    }
}

if (!function_exists('invoicePreparePdfLogo')) {
    function invoicePreparePdfLogo(string $absolutePath): string
    {
        $absolutePath = trim($absolutePath);
        if ($absolutePath === '' || !is_file($absolutePath) || !is_readable($absolutePath)) {
            return '';
        }

        $normalized = str_replace('\\', '/', $absolutePath);
        $size = @filesize($absolutePath) ?: 0;
        $info = @getimagesize($absolutePath);
        if (!$info) {
            return $normalized;
        }

        [$width, $height, $type] = $info;
        if ($size <= 850000 && $width <= 900 && $height <= 360) {
            return $normalized;
        }

        if (!function_exists('imagecreatetruecolor')) {
            return $normalized;
        }

        $cacheDir = ROOT . '/storage/mpdf';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $cacheBase = 'logo_' . md5($absolutePath . '|' . (@filemtime($absolutePath) ?: 0)) . '.jpg';
        $cachePath = $cacheDir . '/' . $cacheBase;
        if (is_file($cachePath) && is_readable($cachePath)) {
            return str_replace('\\', '/', $cachePath);
        }

        switch ($type) {
            case IMAGETYPE_JPEG:
                $src = @imagecreatefromjpeg($absolutePath);
                break;
            case IMAGETYPE_PNG:
                $src = @imagecreatefrompng($absolutePath);
                break;
            case IMAGETYPE_WEBP:
                $src = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absolutePath) : false;
                break;
            default:
                $src = false;
                break;
        }

        if (!$src) {
            return $normalized;
        }

        $maxWidth = 700;
        $maxHeight = 240;
        $ratio = min($maxWidth / max(1, $width), $maxHeight / max(1, $height), 1);
        $newWidth = max(1, (int)round($width * $ratio));
        $newHeight = max(1, (int)round($height * $ratio));

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        $saved = @imagejpeg($dst, $cachePath, 82);

        imagedestroy($src);
        imagedestroy($dst);

        // Nettoyer les anciens fichiers de cache logo (>30 jours)
        $oldFiles = glob($cacheDir . '/logo_*.jpg') ?: [];
        $cutoff   = time() - 30 * 86400;
        foreach ($oldFiles as $oldFile) {
            if ($oldFile !== $cachePath && (@filemtime($oldFile) ?: 0) < $cutoff) {
                @unlink($oldFile);
            }
        }

        return $saved ? str_replace('\\', '/', $cachePath) : $normalized;
    }
}

if (!function_exists('invoiceLogoSrc')) {
    function invoiceLogoSrc(string $logoPath, bool $pdfMode = false): string
    {
        $logoPath = trim($logoPath);
        if ($logoPath === '') {
            return '';
        }

        if (str_starts_with($logoPath, 'data:')) {
            return '';
        }

        $relativePath = preg_replace('#^public/#', '', ltrim($logoPath, '/'));
        $absolutePath = ROOT . '/public/' . $relativePath;

        if (is_file($absolutePath) && is_readable($absolutePath)) {
            return $pdfMode ? invoicePreparePdfLogo($absolutePath) : (function_exists('asset') ? asset($logoPath) : '');
        }

        return $pdfMode ? '' : (function_exists('asset') ? asset($logoPath) : '');
    }
}

$invoiceDate    = !empty($sale['date_vente']) ? date('d/m/Y', strtotime((string)$sale['date_vente'])) : date('d/m/Y');
$invoiceDueDate = $invoiceDate;
$invoiceRef     = $invoiceRef ?? ('FAC-' . date('Y', strtotime((string)($sale['date_vente'] ?? 'now'))) . '-00000');

$storeSettings = function_exists('storeSettings') ? storeSettings() : [];
$company       = function_exists('companyProfile') ? companyProfile() : [];

$brandName = invoiceClip($storeSettings['store_name'] ?? $company['name'] ?? 'Gestion Magasin', 80);
$logoPath  = invoiceClip((string)($storeSettings['logo_path'] ?? ''), 255);
$logoSrc   = invoiceLogoSrc($logoPath, $pdfMode);
$tagline   = invoiceClip($storeSettings['store_tagline'] ?? '', 90);

$currency     = strtoupper(invoiceClip((string)($storeSettings['company_capital_currency'] ?? $company['capital_currency'] ?? 'MAD'), 8) ?: 'MAD');
$capitalValue = invoiceClip($storeSettings['company_capital'] ?? $company['capital'] ?? '', 40);
$capitalDisplay = trim($capitalValue . ($capitalValue !== '' ? ' ' . $currency : ''));

$companyName      = invoiceClip($company['name'] ?? $brandName, 90);
$companyLegalForm = invoiceClip($company['legal_form'] ?? '', 70);
$companyAddress   = invoiceClip($company['address'] ?? '', 160);
$companyCity      = invoiceClip($company['city'] ?? '', 70);
$companyPhone     = invoiceClip($company['phone'] ?? '', 40);
$companyEmail     = invoiceClip($company['email'] ?? '', 90);
$companyIce       = invoiceClip($company['ice'] ?? '', 40);
$companyIf        = invoiceClip($company['if'] ?? '', 40);
$companyRc        = invoiceClip($company['rc'] ?? '', 40);
$companyPatente   = invoiceClip($company['patente'] ?? '', 40);
$companyCnss      = invoiceClip($company['cnss'] ?? '', 40);
$companyBank      = invoiceClip($company['bank'] ?? '', 70);
$companyRib       = invoiceClip($company['rib'] ?? '', 80);

$clientName    = invoiceClip($sale['client_nom'] ?? 'Client', 90);
$clientPhone   = invoiceClip($sale['client_telephone'] ?? '', 40);
$clientAddress = invoiceClip($sale['client_adresse'] ?? '', 180);
$clientIce     = invoiceClip($sale['client_ice'] ?? '', 40);

$mainTvaRate = '0';
if (!empty($tvaBreakdown)) {
    $firstRate = array_key_first($tvaBreakdown);
    if ($firstRate !== null) {
        $mainTvaRate = number_format((float)$firstRate, 0, ',', ' ');
    }
}

$companyAddressLine = trim($companyAddress . ($companyCity !== '' ? ', ' . $companyCity : ''));
$amountInWords = invoiceAmountInWords($totalTtc, $currency);
$invoiceUrl    = BASE_URL . '/sales/' . (int)($sale['id'] ?? 0) . '/invoice';

// Palette — uniquement couleurs HEX (mPDF ne supporte pas rgba)
$C1 = '#1a3a5c'; // bleu foncé corporate (header, th, footer bg)
$C2 = '#e8f0f8'; // bleu très clair (meta box bg, lignes paires)
$C3 = '#2d5478'; // bleu moyen (ref box bg dans header)
$C4 = '#4a6d8c'; // bleu moyen clair (ref box border)
$C5 = '#dde3ea'; // gris clair (bordures, séparateurs)
$C6 = '#f7f9fc'; // gris très clair (words bg, lignes impaires)
$C7 = '#555555'; // texte secondaire
$C8 = '#c8d8e8'; // texte footer (bleu clair)
$C9 = '#7a9cb8'; // labels footer
$C0 = '#2d5078'; // séparateur footer
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Facture <?= invoiceEscape($invoiceRef) ?></title>
  <style>
    body {
      margin: 0; padding: 0;
      font-family: dejavusans, DejaVu Sans, Arial, sans-serif;
      font-size: 10.5px; color: #222; line-height: 1.45;
      background: <?= $pdfMode ? '#ffffff' : '#eef2f7' ?>;
    }
    /* Toolbar web uniquement */
    .toolbar {
      text-align: right; padding: 10px 18px; background: #fff;
      border-bottom: 2px solid <?= $C1 ?>; margin-bottom: 0;
    }
    .btn {
      display: inline-block; padding: 7px 14px; font-size: 11px;
      font-weight: bold; text-decoration: none; margin-left: 6px;
      border: 2px solid <?= $C1 ?>; color: <?= $C1 ?>; background: #fff;
    }
    .btn-primary { background: <?= $C1 ?>; color: #fff; }
    /* Conteneur */
    .wrap {
      width: <?= $pdfMode ? '100%' : '210mm' ?>;
      margin: 0 auto; background: #fff;
      /* Espace réservé en bas pour le footer (navigateur uniquement, mPDF utilise sa marge) */
      padding-bottom: <?= $pdfMode ? '0' : '0' ?>;
    }
    /* Toutes les tables */
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; word-wrap: break-word; }
    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .wrap { width: 100%; padding-bottom: 26mm; }
      /* Forcer l'impression des couleurs de fond */
      * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
      }
      /* Footer fixé en bas à l'impression navigateur */
      .footer-fixed {
        position: fixed;
        bottom: 0; left: 0; right: 0;
        width: 100%;
      }
    }
  </style>
</head>
<body>

<?php if (!$pdfMode): ?>
<div class="toolbar">
  <a class="btn" href="<?= BASE_URL ?>/sales/<?= (int)($sale['id'] ?? 0) ?>">&#8592; Retour</a>
  <button class="btn" onclick="window.print()" style="cursor:pointer;">&#128438; Imprimer</button>
  <a class="btn btn-primary" href="<?= invoiceEscape($invoiceUrl) ?>?pdf=1">&#11015; Télécharger PDF</a>
</div>
<?php endif; ?>

<div class="wrap">

<!-- ════════════════════════════════════════════
     HEADER — bande bleue : logo | FACTURE + ref
     ════════════════════════════════════════════ -->
<table style="background-color:<?= $C1 ?>; width:100%;">
  <tr>
    <!-- Logo + nom société -->
    <td style="width:55%; padding:6mm 5mm 5mm 6mm; vertical-align:middle;">
      <?php if ($logoSrc !== ''): ?>
        <div style="margin-bottom:2mm;">
          <img src="<?= invoiceEscape($logoSrc) ?>"
               alt="<?= invoiceEscape($companyName ?: $brandName) ?>"
               style="height:16mm; width:auto; max-width:50mm; display:block;">
        </div>
      <?php endif; ?>
      <div style="font-size:14px; font-weight:bold; color:#ffffff; text-transform:uppercase;">
        <?= invoiceEscape($companyName ?: $brandName) ?>
      </div>
      <?php if ($tagline !== ''): ?>
        <div style="font-size:9px; color:#a8c4dc; margin-top:1mm;">
          <?= invoiceEscape($tagline) ?>
        </div>
      <?php endif; ?>
    </td>
    <!-- Titre FACTURE + numéro -->
    <td style="width:45%; padding:6mm 6mm 5mm 0; vertical-align:middle; text-align:right;">
      <div style="font-size:30px; font-weight:bold; color:#ffffff; text-transform:uppercase;">
        FACTURE
      </div>
      <table style="width:auto; margin-left:auto; margin-top:3mm;">
        <tr>
          <td style="background-color:<?= $C3 ?>; border:1px solid <?= $C4 ?>;
                     color:#ffffff; font-size:10px; font-weight:bold;
                     padding:2mm 4mm; text-align:center;">
            <?= invoiceEscape($invoiceRef) ?>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

<!-- ════════════════════════════════════════════
     PARTIES + META — émetteur | destinataire + infos facture
     ════════════════════════════════════════════ -->
<table style="margin-top:5mm; padding:0 6mm;">
  <tr>

    <!-- Émis par -->
    <td style="width:48%; padding:0 4mm 0 6mm; vertical-align:top;">
      <div style="font-size:8px; font-weight:bold; text-transform:uppercase;
                  color:<?= $C1 ?>; border-bottom:1px solid <?= $C1 ?>;
                  padding-bottom:1mm; margin-bottom:2mm;">
        Émis par
      </div>
      <div style="font-size:11px; font-weight:bold; color:#111111; margin-bottom:1mm;">
        <?= invoiceEscape($companyName ?: $brandName) ?>
      </div>
      <?php if ($companyLegalForm !== ''): ?>
        <div style="color:<?= $C7 ?>; margin-bottom:0.8mm;"><?= invoiceEscape($companyLegalForm) ?></div>
      <?php endif; ?>
      <?php if ($companyAddressLine !== ''): ?>
        <div style="color:<?= $C7 ?>; margin-bottom:0.8mm;"><?= invoiceEscape($companyAddressLine) ?></div>
      <?php endif; ?>
      <?php if ($companyPhone !== ''): ?>
        <div style="color:<?= $C7 ?>; margin-bottom:0.8mm;">Tél : <?= invoiceEscape($companyPhone) ?></div>
      <?php endif; ?>
      <?php if ($companyEmail !== ''): ?>
        <div style="color:<?= $C7 ?>; margin-bottom:0.8mm;">Email : <?= invoiceEscape($companyEmail) ?></div>
      <?php endif; ?>
    </td>

    <!-- Facturé à + Infos facture -->
    <td style="width:52%; padding:0 6mm 0 4mm; vertical-align:top;">

      <!-- Bloc infos facture -->
      <table style="width:100%; margin-bottom:4mm; border:1px solid <?= $C5 ?>; background-color:<?= $C2 ?>;">
        <tr>
          <td style="padding:2mm 3mm 1mm; border-bottom:1px solid <?= $C5 ?>;
                     font-size:8px; font-weight:bold; text-transform:uppercase;
                     color:<?= $C1 ?>;" colspan="2">
            Informations de facturation
          </td>
        </tr>
        <tr>
          <td style="padding:1.5mm 3mm; color:<?= $C7 ?>; font-weight:bold; width:45%; border-bottom:1px solid <?= $C5 ?>;">N° Facture</td>
          <td style="padding:1.5mm 3mm; font-weight:bold; color:#111; border-bottom:1px solid <?= $C5 ?>;"><?= invoiceEscape($invoiceRef) ?></td>
        </tr>
        <tr>
          <td style="padding:1.5mm 3mm; color:<?= $C7 ?>; font-weight:bold; border-bottom:1px solid <?= $C5 ?>;">Date</td>
          <td style="padding:1.5mm 3mm; color:#111; border-bottom:1px solid <?= $C5 ?>;"><?= invoiceEscape($invoiceDate) ?></td>
        </tr>
        <tr>
          <td style="padding:1.5mm 3mm; color:<?= $C7 ?>; font-weight:bold;">Échéance</td>
          <td style="padding:1.5mm 3mm; color:#111;"><?= invoiceEscape($invoiceDueDate) ?></td>
        </tr>
      </table>

      <!-- Facturé à -->
      <div style="font-size:8px; font-weight:bold; text-transform:uppercase;
                  color:<?= $C1 ?>; border-bottom:1px solid <?= $C1 ?>;
                  padding-bottom:1mm; margin-bottom:2mm;">
        Facturé à
      </div>
      <div style="font-size:11px; font-weight:bold; color:#111111; margin-bottom:1mm;">
        <?= invoiceEscape($clientName ?: 'Client') ?>
      </div>
      <div style="color:<?= $C7 ?>; margin-bottom:0.8mm;">
        <?= $clientAddress !== '' ? nl2br(invoiceEscape($clientAddress)) : '<span style="color:#aaa;">Adresse non renseignée</span>' ?>
      </div>
      <?php if ($clientPhone !== ''): ?>
        <div style="color:<?= $C7 ?>; margin-bottom:0.8mm;">Tél : <?= invoiceEscape($clientPhone) ?></div>
      <?php endif; ?>
      <?php if ($clientIce !== ''): ?>
        <div style="color:<?= $C7 ?>; font-size:9px; margin-bottom:0.8mm;">ICE : <?= invoiceEscape($clientIce) ?></div>
      <?php endif; ?>

    </td>
  </tr>
</table>

<!-- ════════════════════════════════════════════
     TABLEAU DES ARTICLES
     ════════════════════════════════════════════ -->
<table style="margin-top:5mm; border-collapse:collapse; width:100%;">
  <thead>
    <tr>
      <th style="width:7%; background-color:<?= $C1 ?>; color:#ffffff; padding:5px 6px;
                 text-align:center; font-size:9px; text-transform:uppercase; border:0;">Qté</th>
      <th style="width:33%; background-color:<?= $C1 ?>; color:#ffffff; padding:5px 6px;
                 text-align:left; font-size:9px; text-transform:uppercase; border:0;">Désignation</th>
      <th style="width:16%; background-color:<?= $C1 ?>; color:#ffffff; padding:5px 6px;
                 text-align:right; font-size:9px; text-transform:uppercase; border:0;">P.U. HT</th>
      <th style="width:8%; background-color:<?= $C1 ?>; color:#ffffff; padding:5px 6px;
                 text-align:center; font-size:9px; text-transform:uppercase; border:0;">TVA</th>
      <th style="width:18%; background-color:<?= $C1 ?>; color:#ffffff; padding:5px 6px;
                 text-align:right; font-size:9px; text-transform:uppercase; border:0;">Montant HT</th>
      <th style="width:18%; background-color:<?= $C1 ?>; color:#ffffff; padding:5px 6px;
                 text-align:right; font-size:9px; text-transform:uppercase; border:0;">Montant TTC</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $rowIndex = 0;
    foreach ($items as $item):
      $qty      = (float)($item['quantite']  ?? 0);
      $rate     = (float)($item['tva_rate']  ?? 20);
      $lineTtc  = (float)($item['sous_total'] ?? 0);
      $lineHt   = $rate > 0 ? round($lineTtc / (1 + $rate / 100), 2) : $lineTtc;
      $unitHt   = $qty > 0 ? round($lineHt / $qty, 2) : 0;
      $prodName = invoiceClip($item['product_nom'] ?? 'Article', 120);
      $rowBg    = ($rowIndex % 2 === 0) ? '#ffffff' : $C2;
      $rowIndex++;
    ?>
    <tr>
      <td style="background-color:<?= $rowBg ?>; border-bottom:1px solid <?= $C5 ?>;
                 padding:5px 6px; text-align:center;">
        <?= invoiceEscape(number_format($qty, 0, ',', ' ')) ?>
      </td>
      <td style="background-color:<?= $rowBg ?>; border-bottom:1px solid <?= $C5 ?>;
                 padding:5px 6px;">
        <?= invoiceEscape($prodName) ?>
      </td>
      <td style="background-color:<?= $rowBg ?>; border-bottom:1px solid <?= $C5 ?>;
                 padding:5px 6px; text-align:right;">
        <?= invoiceEscape(invoiceMoney($unitHt, $currency)) ?>
      </td>
      <td style="background-color:<?= $rowBg ?>; border-bottom:1px solid <?= $C5 ?>;
                 padding:5px 6px; text-align:center;">
        <?= invoiceEscape(number_format($rate, 0)) ?>%
      </td>
      <td style="background-color:<?= $rowBg ?>; border-bottom:1px solid <?= $C5 ?>;
                 padding:5px 6px; text-align:right;">
        <?= invoiceEscape(invoiceMoney($lineHt, $currency)) ?>
      </td>
      <td style="background-color:<?= $rowBg ?>; border-bottom:1px solid <?= $C5 ?>;
                 padding:5px 6px; text-align:right; font-weight:bold;">
        <?= invoiceEscape(invoiceMoney($lineTtc, $currency)) ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <!-- Ligne de fermeture accent -->
    <tr>
      <td colspan="6" style="background-color:<?= $C1 ?>; height:2px; padding:0; border:0;"></td>
    </tr>
  </tbody>
</table>

<!-- ════════════════════════════════════════════
     BAS : MONTANT EN LETTRES + TOTAUX
     ════════════════════════════════════════════ -->
<table style="margin-top:5mm; page-break-inside:avoid;">
  <tr>
    <!-- Gauche : Montant en lettres + Signature -->
    <td style="width:52%; vertical-align:top; padding-right:5mm;">
      <div style="background-color:<?= $C6 ?>; border:1px solid <?= $C5 ?>;
                  padding:3mm 4mm; font-size:9.5px; color:#444; line-height:1.6;">
        <span style="font-size:8.5px; color:<?= $C7 ?>;">Arrêtée la présente facture à la somme de :</span><br>
        <strong><?= invoiceEscape(invoiceClip($amountInWords, 220)) ?></strong>
      </div>
      <table style="margin-top:5mm; width:100%;">
        <tr>
          <td style="width:40%;"></td>
          <td style="width:60%; border:1px solid #bbbbbb; height:20mm; vertical-align:bottom;
                     text-align:center; padding:2mm; font-size:9px; color:#777777;">
            Signature &amp; cachet
          </td>
        </tr>
      </table>
    </td>

    <!-- Droite : Totaux -->
    <td style="width:48%; vertical-align:top;">
      <table style="border:1px solid <?= $C5 ?>; width:100%;">
        <tr>
          <td style="padding:4px 8px; border-bottom:1px solid <?= $C5 ?>; color:<?= $C7 ?>; font-weight:bold;">Total HT</td>
          <td style="padding:4px 8px; border-bottom:1px solid <?= $C5 ?>; text-align:right; font-weight:bold; color:#111;">
            <?= invoiceEscape(invoiceMoney($totalHt, $currency)) ?>
          </td>
        </tr>
        <tr>
          <td style="padding:6px 8px; background-color:<?= $C1 ?>; color:#ffffff;
                     font-size:12px; font-weight:bold; border:0;">
            Total TTC
          </td>
          <td style="padding:6px 8px; background-color:<?= $C1 ?>; color:#ffffff;
                     font-size:12px; font-weight:bold; text-align:right; border:0;">
            <?= invoiceEscape(invoiceMoney($totalTtc, $currency)) ?>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

</div><!-- /wrap -->


<?php if ($pdfMode): ?>
<!-- ════════════════════════════════════════════
     FOOTER LÉGAL — mPDF natif (htmlpagefooter)
     Rendu dans la marge basse de chaque page.
     ════════════════════════════════════════════ -->
<htmlpagefooter name="legal-footer">
<table style="width:100%; border-collapse:collapse;">
  <tr>
    <td colspan="5" style="background-color:<?= $C1 ?>; color:#ffffff;
                            text-align:center; font-size:9.5px; font-weight:bold;
                            padding:2mm 6mm; border:0;">
      Merci de votre confiance &nbsp;—&nbsp; <?= invoiceEscape($companyName ?: $brandName) ?>
    </td>
  </tr>
  <tr>
    <td colspan="5" style="background-color:<?= $C0 ?>; height:1px; padding:0; border:0;"></td>
  </tr>
  <tr>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">ICE</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyIce ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">IF</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyIf ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">RC</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyRc ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">Patente</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyPatente ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">CNSS</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyCnss ?: '—') ?></div>
    </td>
  </tr>
  <tr>
    <td colspan="5" style="background-color:<?= $C0 ?>; height:1px; padding:0; border:0;"></td>
  </tr>
  <tr>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>;" colspan="2">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">Banque</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyBank ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>;" colspan="2">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">RIB</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyRib ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">Capital social</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($capitalDisplay ?: '—') ?></div>
    </td>
  </tr>
</table>
</htmlpagefooter>
<sethtmlpagefooter name="legal-footer" value="on" page="ALL" />

<?php else: ?>
<!-- ════════════════════════════════════════════
     FOOTER LÉGAL — affichage web + impression navigateur
     ════════════════════════════════════════════ -->
<table class="footer-fixed" style="margin-top:6mm; width:100%; border-collapse:collapse;">
  <tr>
    <td colspan="5" style="background-color:<?= $C1 ?>; color:#ffffff;
                            text-align:center; font-size:9.5px; font-weight:bold;
                            padding:2mm 6mm; border:0;">
      Merci de votre confiance &nbsp;—&nbsp; <?= invoiceEscape($companyName ?: $brandName) ?>
    </td>
  </tr>
  <tr>
    <td colspan="5" style="background-color:<?= $C0 ?>; height:1px; padding:0; border:0;"></td>
  </tr>
  <tr>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">ICE</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyIce ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">IF</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyIf ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">RC</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyRc ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">Patente</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyPatente ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; width:20%;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">CNSS</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyCnss ?: '—') ?></div>
    </td>
  </tr>
  <tr>
    <td colspan="5" style="background-color:<?= $C0 ?>; height:1px; padding:0; border:0;"></td>
  </tr>
  <tr>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>;" colspan="2">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">Banque</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyBank ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm; border-right:1px solid <?= $C0 ?>;" colspan="2">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">RIB</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($companyRib ?: '—') ?></div>
    </td>
    <td style="background-color:<?= $C1 ?>; padding:1.8mm 3mm;">
      <div style="font-size:7.5px; color:<?= $C9 ?>; text-transform:uppercase;">Capital social</div>
      <div style="font-size:8.5px; color:#ffffff; font-weight:bold;"><?= invoiceEscape($capitalDisplay ?: '—') ?></div>
    </td>
  </tr>
</table>
<?php endif; ?>
</body>
</html>
