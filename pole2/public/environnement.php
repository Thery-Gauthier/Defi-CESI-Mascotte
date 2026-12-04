<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = champPost('action');
        if ($action === 'actualiser') {
            $resultat = $app->environnement()->actualiser();
            flash_definir($resultat['message'], $resultat['ok'] ? 'ok' : 'erreur');
        } elseif ($action === 'reseau') {
            $app->environnement()->simulerReseauIndisponible(champPost('actif') === '1');
            flash_definir('Mode réseau de démonstration mis à jour.');
        } elseif ($action === 'episode') {
            $resultat = $app->environnement()->simulerEpisode(champPost('episode'));
            flash_definir($resultat['message']);
        } elseif ($action === 'manuel') {
            $app->environnement()->enregistrerManuellement(
                flottantPostOptionnel('temperature'),
                flottantPostOptionnel('humidite'),
                flottantPostOptionnel('vent'),
                champPost('note')
            );
            flash_definir('Relevé manuel enregistré.');
        }
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('environnement.php'));
}
$synthese = $app->environnement()->synthese();
page_debut('Météo', 'Capteurs en service. Les relevés se mettent à jour seuls.');
if (!$synthese['reseau_disponible']) {
    echo '<p class="erreur">Réseau indisponible : dernière valeur connue conservée.</p>';
}
if (!$synthese['disponible']) {
    echo '<p>Aucun relevé. Aucune valeur n\'est inventée.</p>';
} else {
    $releve = $synthese['releve'];
    if ($synthese['fraicheur'] !== 'a_jour') {
        echo '<p class="erreur">Dernière valeur connue du ' . h((string) $releve['horodatage']) . ' : données non actualisées.</p>';
    }
    echo '<a class="meteo-bande" href="' . h(url2('environnement_historique.php')) . '">';
    echo '<img src="' . h(url2('images/namib-fond-hd.jpg')) . '" alt="">';
    echo '<span class="voile"></span><span class="meteo-texte">';
    echo '<b>' . h($releve['temperature_c'] === null ? '—' : nombreFr((float) $releve['temperature_c'], 1) . '°') . '</b>';
    echo '<span>Humidité ' . h($releve['humidite_pourcent'] === null ? '—' : nombreFr((float) $releve['humidite_pourcent'], 0) . ' %') . ' · Vent ' . h($releve['vent_kmh'] === null ? '—' : nombreFr((float) $releve['vent_kmh'], 0) . ' km/h') . '</span>';
    echo '<small>' . h(dateLisible((string) $releve['horodatage'])) . ' · capteur</small>';
    echo '</span></a>';
    echo '<div class="mesures">';
    foreach (['temperature_c' => ['Température', 'thermo', ' °C'], 'humidite_pourcent' => ['Humidité', 'eau', ' %'], 'vent_kmh' => ['Vent', 'vent', ' km/h']] as $cle => [$libelle, $icone, $unite]) {
        $valeur = $releve[$cle];
        $niveau = (string) $synthese['niveaux'][$cle];
        echo '<div class="mesure"><span class="ico ' . h(classeNiveau($niveau)) . '">' . icone($icone) . '</span>';
        echo '<b>' . h($valeur === null ? '—' : nombreFr((float) $valeur, $cle === 'humidite_pourcent' || $cle === 'vent_kmh' ? 0 : 1)) . '</b>';
        echo '<span>' . h($libelle) . '</span><small>' . h(trim($unite) . ' · ' . $niveau) . '</small></div>';
    }
    echo '</div>';
}
echo '<p><a href="' . h(url2('environnement_historique.php')) . '">Historique</a> · <a href="' . h(url2('seuils_environnement.php')) . '">Seuils</a></p>';
page_fin();
