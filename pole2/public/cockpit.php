<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$mission = $app->expeditions()->getMissionEnCours();
$sortie = $mission ? $app->sorties()->sortieEnCours($mission->id) : null;
$meteo = $app->environnement()->synthese();
$niveau = $app->alertes()->niveauGlobal();
$connexion = $app->connexion()->etat();
$vueSuivi = $app->teleassistance()->vue();
$position = $vueSuivi['position'] ?? null;
$lieu = trim((string) preg_replace('/\s*\([^)]*\)/', '', $mission?->destination ?? 'Zone non renseignée'));
$lienSortie = $sortie
    ? url2('sortie.php?id=' . urlencode($sortie->id))
    : ($mission ? url2('mission.php?id=' . urlencode($mission->id)) : url2('index.php'));

$check = null;
$ressources = null;
$equipements = null;
$robots = ['robots' => []];
$journal = [];
if ($sortie) {
    try {
        $check = $app->checklist()->exporter($sortie->id);
    } catch (Throwable) {
        $check = null;
    }
    $ressources = $app->ressources()->exporterSortie($sortie->id);
    $equipements = $app->equipements()->exporterListe($sortie->id);
    $robots = $app->robots()->exporterListe($sortie->id);
    $journal = array_slice($app->journal()->pourSortie($sortie->id), 0, 3);
}

$parNom = static function (?array $lot, string $mot): ?array {
    if ($lot === null) {
        return null;
    }
    foreach ($lot['ressources'] as $ressource) {
        if (str_contains(mb_strtolower((string) $ressource['nom']), $mot)) {
            return $ressource;
        }
    }

    return null;
};
$eau = $parNom($ressources, 'eau');
$nourriture = $parNom($ressources, 'ration');
$energie = $parNom($ressources, 'nergie');
$resumeEq = $equipements['resume'] ?? null;
$cartesSante = $app->physiologie()->cartes();
$prochaine = null;
$restantes = 0;
if ($sortie) {
    foreach ($sortie->etapes as $etape) {
        $etat = (string) ($etape['etat'] ?? '');
        if ($etat !== 'terminee' && $etat !== 'ignoree') {
            $restantes++;
            $prochaine ??= (string) ($etape['titre'] ?? '');
        }
    }
}
$ecoule = 'Pas encore démarrée';
if ($sortie?->dateDebutReelle) {
    $secondes = max(0, time() - (new DateTimeImmutable($sortie->dateDebutReelle))->getTimestamp());
    $ecoule = dureeLisible($secondes / 3600);
}
$parcourue = null;
$restante = null;
if ($sortie && is_array($position) && isset($position['latitude'], $sortie->itineraire[0]['latitude'], $sortie->pointCamp['latitude'])) {
    $parcourue = haversineMetres((float) $sortie->itineraire[0]['latitude'], (float) $sortie->itineraire[0]['longitude'], (float) $position['latitude'], (float) $position['longitude']);
    $restante = haversineMetres((float) $position['latitude'], (float) $position['longitude'], (float) $sortie->pointCamp['latitude'], (float) $sortie->pointCamp['longitude']);
}
$suggestion = 'Résume-moi la situation de l\'expédition.';
if ($eau && in_array($eau['niveau_alerte'], ['bas', 'critique'], true)) {
    $suggestion = 'Combien d\'eau me reste-t-il ?';
} elseif (($niveau['code'] ?? '') === 'critique') {
    $suggestion = 'Quels sont les risques actuellement ?';
}

$dureePrevue = '—';
if ($sortie) {
    $heuresPrevues = (float) $sortie->dureeEstimeeHeures;
    $dureePrevue = abs($heuresPrevues - round($heuresPrevues)) < 0.02
        ? (int) round($heuresPrevues) . ' h'
        : dureeLisible($heuresPrevues);
}
$distanceTotale = $sortie ? distanceItineraireMetres(array_values($sortie->itineraire)) : null;
$statutMission = $mission ? $mission->statut->libelle() : '—';
$distanceVers = static function (?array $point) use ($position): ?float {
    if ($point === null || !is_array($position) || !isset($position['latitude'], $position['longitude'], $point['latitude'], $point['longitude'])) {
        return null;
    }

    return haversineMetres((float) $position['latitude'], (float) $position['longitude'], (float) $point['latitude'], (float) $point['longitude']);
};
$pointProchain = null;
if ($sortie) {
    foreach (array_values($sortie->itineraire) as $point) {
        if ($prochaine !== null && nomLieu((string) ($point['nom'] ?? '')) === nomLieu($prochaine)) {
            $pointProchain = $point;
            break;
        }
    }
    $pointProchain ??= $sortie->itineraire[1] ?? null;
}
$visuelLieu = static function (string $nom): array {
    $texte = mb_strtolower(nomLieu($nom));
    if (str_contains($texte, 'roche') || str_contains($texte, 'crête') || str_contains($texte, 'crete')) {
        return [url2('images/photo-roche.jpg'), 'Rochers de l\'Erongo, Namibie, Lidine Mia'];
    }
    if (str_contains($texte, 'balise')) {
        return [url2('images/photo-roche.jpg'), 'Rochers de l\'Erongo, Namibie, Lidine Mia'];
    }
    if (str_contains($texte, 'camp')) {
        return [url2('images/namib-fond-hd.jpg'), 'Sossusvlei, désert du Namib, Diego Delso'];
    }

    return [url2('images/namib-carte.jpg'), 'Dune 45, Sossusvlei, désert du Namib, Giles Laurent'];
};
$cartesAccueil = [];
if ($sortie && isset($sortie->itineraire[0])) {
    $depart = $sortie->itineraire[0];
    [$photoDepart, $altDepart] = $visuelLieu((string) ($depart['nom'] ?? 'Camp'));
    $cartesAccueil[] = [
        'id' => 'etapes',
        'titre' => nomLieu((string) ($depart['nom'] ?? 'Départ')),
        'sous' => 'Départ de l\'itinéraire',
        'href' => $lienSortie,
        'photo' => $photoDepart,
        'alt' => $altDepart,
        'duree' => $dureePrevue,
        'distance' => ($distanceVers($depart) === null ? '—' : distanceLisible((float) $distanceVers($depart))),
        'niveau' => 'Départ',
        'libelle_niveau' => 'Point',
    ];
}
$indexMission = count($cartesAccueil);
$cartesAccueil[] = [
    'id' => 'mission',
    'titre' => texteAutonome($mission?->nomMission ?? 'Aucune mission en cours'),
    'sous' => texteAutonome($sortie?->objectif ?? ($mission?->destination ?? 'Préparez une sortie')),
    'href' => $lienSortie,
    'photo' => url2('images/namib-carte.jpg'),
    'alt' => 'Dune 45, Sossusvlei, désert du Namib, Giles Laurent',
    'duree' => $dureePrevue,
    'distance' => $distanceTotale === null ? '—' : distanceLisible($distanceTotale),
    'niveau' => $statutMission,
    'libelle_niveau' => 'Statut',
];
if (is_array($pointProchain)) {
    [$photoEtape, $altEtape] = $visuelLieu((string) ($pointProchain['nom'] ?? 'Étape'));
    $cartesAccueil[] = [
        'id' => 'etapes',
        'titre' => nomLieu((string) ($pointProchain['nom'] ?? 'Étape')),
        'sous' => 'Prochaine étape',
        'href' => $lienSortie,
        'photo' => $photoEtape,
        'alt' => $altEtape,
        'duree' => $ecoule,
        'libelle_duree' => 'Écoulé',
        'distance' => $distanceVers($pointProchain) === null ? '—' : distanceLisible((float) $distanceVers($pointProchain)),
        'niveau' => $restantes . ' étape' . ($restantes > 1 ? 's' : ''),
        'libelle_niveau' => 'Reste',
    ];
}
$lienRobots = $sortie ? url2('robots.php?sortie_id=' . urlencode($sortie->id)) : url2('plus.php');
$nomRobot = $robots['robots'][0]['nom'] ?? 'Robots';
$batterieRobot = $robots['robots'][0]['niveau_batterie_pourcent'] ?? null;
$cartesAccueil[] = [
    'id' => 'robots',
    'titre' => (string) $nomRobot,
    'sous' => count($robots['robots']) . ' robot' . (count($robots['robots']) > 1 ? 's' : '') . ' rattaché' . (count($robots['robots']) > 1 ? 's' : ''),
    'href' => $lienRobots,
    'photo' => url2('images/photo-robot.jpg'),
    'alt' => 'Rover Hyperion 2, Michał Buczyński',
    'duree' => $batterieRobot === null ? '—' : nombreFr((float) $batterieRobot, 0) . ' %',
    'libelle_duree' => 'Batterie',
    'distance' => isset($robots['robots'][1]['niveau_batterie_pourcent']) ? nombreFr((float) $robots['robots'][1]['niveau_batterie_pourcent'], 0) . ' %' : '—',
    'libelle_distance' => 'Batterie',
    'niveau' => isset($robots['robots'][0]['statut']) ? libelleStatutRobot((string) $robots['robots'][0]['statut']) : '—',
    'libelle_niveau' => 'État',
];
$lienMeteo = url2('environnement.php');
if (!($meteo['disponible'] ?? false)) {
    $cartesAccueil[] = [
        'id' => 'meteo',
        'titre' => 'Météo',
        'sous' => 'Aucun relevé',
        'href' => $lienMeteo,
        'photo' => url2('images/photo-meteo.jpg'),
        'alt' => 'Désert du Thar sous les nuages, JogiAsad',
        'duree' => '—',
        'libelle_duree' => 'Humidité',
        'distance' => '—',
        'libelle_distance' => 'Vent',
        'niveau' => 'Capteur',
        'libelle_niveau' => 'Source',
    ];
} else {
    $releveMeteo = $meteo['releve'];
    $cartesAccueil[] = [
        'id' => 'meteo',
        'titre' => nombreFr((float) $releveMeteo['temperature_c'], 1) . '°',
        'sous' => 'Capteurs en direct',
        'href' => $lienMeteo,
        'photo' => url2('images/photo-meteo.jpg'),
        'alt' => 'Désert du Thar sous les nuages, JogiAsad',
        'duree' => nombreFr((float) $releveMeteo['humidite_pourcent'], 0) . ' %',
        'libelle_duree' => 'Humidité',
        'distance' => nombreFr((float) $releveMeteo['vent_kmh'], 0) . ' km/h',
        'libelle_distance' => 'Vent',
        'niveau' => 'Capteur',
        'libelle_niveau' => 'Source',
    ];
}
$indexEtapes = 0;
$indexRobots = $indexMission;
$indexMeteo = count($cartesAccueil) - 1;
foreach ($cartesAccueil as $indexCarte => $carteAccueil) {
    if ($carteAccueil['id'] === 'etapes' && $indexCarte !== 0) {
        $indexEtapes = $indexCarte;
    }
    if ($carteAccueil['id'] === 'robots') {
        $indexRobots = $indexCarte;
    }
}
$pucesAccueil = [
    ['Mission', $indexMission],
    ['Étapes', $indexEtapes],
    ['Robots', $indexRobots],
    ['Météo', $indexMeteo],
];

page_debut('', '');
echo '<div class="accueil-plan">';
echo '<h1 class="accueil-bonjour">Bonjour</h1>';
echo '<p class="accueil-question">Explorateur · ' . h($lieu) . '</p>';
echo '<a class="accueil-portrait" href="#" data-ouvrir-orion aria-label="ORION"><span class="accueil-portrait-cadre"><img src="' . h(url2('images/orion-bot.png')) . '" alt=""></span><span class="accueil-portrait-antenne" aria-hidden="true"><img src="' . h(url2('images/orion-bot.png')) . '" alt=""></span></a>';
echo '<a class="accueil-cherche" href="' . h(url2('carte.php')) . '">' . icone('repere') . '<span>' . h($lieu) . '</span></a>';
echo '<a class="accueil-cherche-btn" href="' . h(url2('carte.php')) . '" aria-label="Ouvrir la carte">' . icone('recherche') . '</a>';
echo '<div class="accueil-puces" role="group" aria-label="Vues">';
foreach ($pucesAccueil as [$libellePuce, $indexPuce]) {
    $presse = $indexPuce === $indexMission ? 'true' : 'false';
    echo '<button type="button" data-carte="' . (int) $indexPuce . '" aria-pressed="' . $presse . '">' . h($libellePuce) . '</button>';
}
echo '</div>';
echo '<p class="accueil-credit">Photos : Dune 45, Giles Laurent · Sossusvlei, Diego Delso · Erongo, Lidine Mia · Désert du Thar, JogiAsad · Rover Hyperion 2, Michał Buczyński · CC BY / CC BY-SA.</p>';
echo '<div class="accueil-rail" id="accueil-rail">';
foreach ($cartesAccueil as $carteAccueil) {
    echo '<a class="accueil-fiche" href="' . h($carteAccueil['href']) . '">';
    echo '<img src="' . h($carteAccueil['photo']) . '" alt="' . h($carteAccueil['alt']) . '">';
    echo '<span class="voile"></span>';
    echo '<span class="accueil-fiche-haut"><span><b>' . h($carteAccueil['titre']) . '</b><small>' . h($carteAccueil['sous']) . '</small></span>' . icone('fleche') . '</span>';
    echo '<span class="accueil-stat a">' . icone('horloge') . '<span><b>' . h($carteAccueil['duree']) . '</b><small>' . h($carteAccueil['libelle_duree'] ?? 'Durée') . '</small></span></span>';
    echo '<span class="accueil-stat b">' . icone('trajet') . '<span><b>' . h($carteAccueil['distance']) . '</b><small>' . h($carteAccueil['libelle_distance'] ?? 'Distance') . '</small></span></span>';
    echo '<span class="accueil-stat c">' . icone('etoile') . '<span><b>' . h($carteAccueil['niveau']) . '</b><small>' . h($carteAccueil['libelle_niveau'] ?? 'Niveau') . '</small></span></span>';
    echo '</a>';
}
echo '</div></div>';
echo '<script>(function () { var rail = document.getElementById("accueil-rail"); if (!rail || !rail.children.length) { return; } var puces = document.querySelectorAll(".accueil-puces [data-carte]"); var courant = ' . (int) $indexMission . '; function aller(index, fluide) { var carte = rail.children[index]; if (!carte) { return; } courant = index; rail.scrollTo({ left: carte.offsetLeft - rail.children[0].offsetLeft, behavior: fluide ? "smooth" : "auto" }); puces.forEach(function (puce) { puce.setAttribute("aria-pressed", puce.getAttribute("data-carte") === String(index) ? "true" : "false"); }); } puces.forEach(function (puce) { puce.addEventListener("click", function () { aller(Number(puce.getAttribute("data-carte")), true); }); }); aller(courant, false); window.addEventListener("resize", function () { aller(courant, false); }); })();</script>';
page_fin();
