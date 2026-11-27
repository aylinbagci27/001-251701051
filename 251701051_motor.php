<?php
// Öğrenci No: 251701051 (Oyun No: 701051)
declare(strict_types=1);

function adim(array $s, string $a): array {
    if ($s['bitti']) {
        return $s;
    }

    // Müşteri gelişi ('M')
    if ($a === 'M') {
        if ($s['gunluk_musteri'] >= 5) {
            return $s;
        }

        $s['musteri_sira']++;
        $s['gunluk_musteri']++;

        $musteriBilgi = musteri((int)$s['no'], (int)$s['musteri_sira']);
        $urunKodu = $musteriBilgi['urun'];
        $urunAdi = $s['urunler'][$urunKodu]['ad'];
        $musteriEtiket = "👤 {$musteriBilgi['ad']} ({$musteriBilgi['tip']}, bütçe {$musteriBilgi['butce']} TL) {$urunAdi} istiyor";

        $istenenAdet = $s['yogunluk'] ? 2 : 1;
        $s['yogunluk'] = false;

        if ($s['elektrik'] > 0) {
            $s['elektrik']--;
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 8);
            $s['seri'] = 0;
            $s['gunluk_ret']++;
            $s['log'][] = "{$musteriEtiket} → Satış yok";
        } elseif ($s['urunler'][$urunKodu]['stok'] < $istenenAdet) {
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 6);
            $s['seri'] = 0;
            $s['gunluk_ret']++;
            $s['log'][] = "{$musteriEtiket} → Satış yok";
        } else {
            $verilenAdet = $istenenAdet;
            $toplamFiyat = $s['urunler'][$urunKodu]['fiyat'] * $verilenAdet;

            if ($musteriBilgi['tip'] === 'Öğrenci' || $musteriBilgi['tip'] === 'Burslu Öğrenci') {
                $toplamFiyat = intdiv($toplamFiyat * 85, 100);
            }

            if ($musteriBilgi['butce'] < $toplamFiyat) {
                $s['memnuniyet'] = max(0, $s['memnuniyet'] - 3);
                $s['seri'] = 0;
                $s['gunluk_ret']++;
                $s['ret_sayac'][$urunKodu]++;

                if ($s['ret_sayac'][$urunKodu] >= 2) {
                    $indirimMiktari = intdiv($s['urunler'][$urunKodu]['fiyat'], 10);
                    $s['urunler'][$urunKodu]['fiyat'] -= $indirimMiktari;
                    $s['ret_sayac'][$urunKodu] = 0;
                }

                $s['log'][] = "{$musteriEtiket} → Satış yok";
            } else {
                $s['urunler'][$urunKodu]['stok'] -= $verilenAdet;
                $s['kasa'] += $toplamFiyat;
                $s['memnuniyet'] = min(100, $s['memnuniyet'] + 2);
                $s['ret_sayac'][$urunKodu] = 0;
                $s['seri']++;

                if ($s['seri'] >= 3) {
                    $s['kasa'] += 10;
                    $s['seri'] = 0;
                }

                if ($s['urunler'][$urunKodu]['stok'] <= 3 && !$s['zam'][$urunKodu]) {
                    $s['urunler'][$urunKodu]['fiyat'] += 5;
                    $s['zam'][$urunKodu] = true;
                }

                $s['log'][] = "{$musteriEtiket} → Satış: {$verilenAdet} adet";
            }
        }

        // Müşteri sonrası rastgele olay kontrolü
        $gelenOlay = olay((int)$s['no'], (int)$s['musteri_sira']);
        if ($gelenOlay === 'elektrik') {
            $s['elektrik'] = 2;
            $s['log'][] = '⚡ Elektrik kesintisi';
        } elseif ($gelenOlay === 'yogunluk') {
            $s['yogunluk'] = true;
            $s['log'][] = '👥 Öğle yoğunluğu';
        } elseif ($gelenOlay === 'tedarik') {
            $hedefUrun = null;
            $enYuksekStok = -1;
            foreach ($s['urunler'] as $anahtar => $deger) {
                if ($deger['stok'] > $enYuksekStok) {
                    $enYuksekStok = $deger['stok'];
                    $hedefUrun = $anahtar;
                }
            }
            if ($hedefUrun !== null) {
                $s['urunler'][$hedefUrun]['stok'] = max(0, $s['urunler'][$hedefUrun]['stok'] - 2);
            }
            $s['log'][] = '📦 Tedarik sorunu';
        } elseif ($gelenOlay === 'bahsis') {
            $bahsisTutari = ($s['memnuniyet'] >= 80) ? 20 : 5;
            $s['kasa'] += $bahsisTutari;
            $s['log'][] = '😊 Memnun müşteri';
        }

        if ($s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        }

        return $s;
    }

    // Günü kapatma ('G')
    if ($a === 'G') {
        if ($s['gunluk_musteri'] < 5) {
            return $s;
        }

        $bitenGun = $s['gun'];
        $gunlukGider = 50 + ($bitenGun * 10);
        $s['kasa'] -= $gunlukGider;

        if ($s['gunluk_ret'] === 0) {
            $s['memnuniyet'] = min(100, $s['memnuniyet'] + 3);
        } elseif ($s['gunluk_ret'] >= 2) {
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 5);
        }

        foreach (['tost', 'hamburger'] as $bozulan) {
            $s['urunler'][$bozulan]['stok'] -= intdiv($s['urunler'][$bozulan]['stok'], 2);
        }

        $s['gunluk_musteri'] = 0;
        $s['gunluk_ret'] = 0;
        $s['seri'] = 0;
        $s['elektrik'] = 0;
        $s['yogunluk'] = false;
        $s['log'][] = "🌙 Gün {$bitenGun} kapandı";

        if ($s['kasa'] < 0 || $s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        } elseif ($s['gun'] >= 5) {
            $s['bitti'] = true;
            $s['kazandi'] = ($s['kasa'] >= 1000 && $s['memnuniyet'] >= 60);
        } else {
            $s['gun']++;
        }

        return $s;
    }

    // Tedarik işlemi ('T-urun-adet')
    if (str_starts_with($a, 'T-')) {
        $bolumler = explode('-', $a);
        if (count($bolumler) === 3) {
            $urunKodu = $bolumler[1];
            $istenenMiktar = ctype_digit($bolumler[2]) ? (int)$bolumler[2] : 0;

            if (!isset($s['urunler'][$urunKodu]) || $istenenMiktar <= 0) {
                return $s;
            }

            $birimFiyat = $s['urunler'][$urunKodu]['fiyat'] * 2;
            if ($istenenMiktar >= 5) {
                $birimFiyat = intdiv($birimFiyat * 80, 100);
            }

            $maksAlinabilir = $birimFiyat > 0 ? max(0, intdiv($s['kasa'], $birimFiyat)) : 0;
            $gercekAlinan = min($istenenMiktar, $maksAlinabilir);

            $s['urunler'][$urunKodu]['stok'] += $gercekAlinan;
            $s['kasa'] -= $gercekAlinan * $birimFiyat;
            $s['log'][] = "🚚 {$s['urunler'][$urunKodu]['ad']} tedarik: {$gercekAlinan} adet";
        }

        return $s;
    }

    return $s;
}
