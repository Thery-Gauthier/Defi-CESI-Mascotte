<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';
require_once __DIR__ . '/boussole.php';

$donnees = donneesCarte();
$explorateur = $donnees['explorateur'];
$points = $donnees['points'];
$robots = $donnees['robots'];
$prochaine = $donnees['prochaine'];
$dehors = array_values(array_filter($robots, static fn (array $robot): bool => (bool) $robot['sur_le_terrain']));
$mission = $app->expeditions()->getMissionEnCours();
$sortie = $mission ? $app->sorties()->sortieEnCours($mission->id) : $app->sorties()->sortieEnCours();

page_debut('Carte', '', false);

$json = json_encode($donnees, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$baseCesium = 'https://cdn.jsdelivr.net/npm/cesium@1.145.0/Build/Cesium/';

$suite = 'Itinéraire du Namib';
if ($prochaine !== null) {
    $suite = 'Vers ' . nomLieu((string) $prochaine['nom']);
    if ($prochaine['distance_m'] !== null) {
        $suite .= ' · ' . distanceLisible((float) $prochaine['distance_m']);
    }
} elseif ($points !== []) {
    $suite = 'Dernier point de l\'itinéraire';
}
$lignesCoord = ['Position indisponible'];
if (is_array($explorateur)) {
    $latitude = (float) $explorateur['latitude'];
    $longitude = (float) $explorateur['longitude'];
    $lignesCoord = [
        nombreFr(abs($latitude), 5) . '° ' . ($latitude >= 0 ? 'N' : 'S'),
        nombreFr(abs($longitude), 5) . '° ' . ($longitude >= 0 ? 'E' : 'O'),
    ];
}

echo '<div class="carte-scene">';
echo '<div id="globe" class="globe" data-maj="' . h(url2('carte_donnees.php')) . '"></div>';
echo '<div class="carte-couches" role="group" aria-label="Calques">';
echo '<button type="button" data-couche="trace" aria-pressed="true">Tracé</button>';
echo '<button type="button" data-couche="noms" aria-pressed="true">Noms</button>';
echo '<button type="button" data-couche="robots" aria-pressed="true">Robots</button>';
echo '</div>';
echo '<div class="carte-zoom" role="group" aria-label="Zoom">';
echo '<button type="button" data-zoom="plus" aria-label="Zoomer">+</button>';
echo '<button type="button" data-zoom="moins" aria-label="Dézoomer">−</button>';
echo '</div>';
echo '<div class="carte-dock">';
echo '<div class="carte-fiche" id="carte-position">';
echo '<strong id="carte-coord">';
foreach ($lignesCoord as $ligne) {
    echo '<em>' . h($ligne) . '</em>';
}
echo '</strong>';
echo '<span id="carte-suite">' . h($suite) . '</span>';
echo '</div>';
echo '<div class="carte-actions">';
echo '<button type="button" class="carte-action" id="ouvrir-cap" aria-expanded="false" aria-label="Cap"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="m14.8 9.2-1.3 4.3-4.3 1.3 1.3-4.3 4.3-1.3Z"/></svg><span>Cap</span></button>';
echo '<button type="button" class="carte-action" data-zoom="moi" aria-label="Moi"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2.5v3.5M12 18v3.5M2.5 12h3.5M18 12h3.5"/></svg><span>Moi</span></button>';
echo '<button type="button" class="carte-action" data-zoom="tout" aria-label="Itinéraire"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 16c3-7 6-7 8-2s5 5 8-4"/></svg><span>Trajet</span></button>';
echo '</div></div>';
echo '</div>';

echo '<div class="voile-cap" id="voile-cap" hidden></div>';
echo '<section class="tiroir-cap" id="tiroir-cap" aria-hidden="true">';
echo htmlPanneauCap();
echo '<p class="rubrique">Lieux</p><div class="liste" id="lieux-carte">';
if (is_array($explorateur)) {
    echo '<button type="button" class="ligne" data-lat="' . h((string) $explorateur['latitude']) . '" data-lon="' . h((string) $explorateur['longitude']) . '" data-haut="380">';
    echo '<span class="ico">' . icone('boussole') . '</span><span class="lieu-nom"><b>Explorateur</b><small>position enregistrée</small></span><span>voir</span></button>';
}
foreach ($dehors as $robot) {
    $detail = $robot['libelle'];
    if ($robot['batterie'] !== null) {
        $detail .= ' · ' . nombreFr((float) $robot['batterie'], 0) . ' %';
    }
    $classeIco = $robot['importance'] === 'critique' ? ' critique' : '';
    echo '<button type="button" class="ligne" data-lat="' . h((string) $robot['latitude']) . '" data-lon="' . h((string) $robot['longitude']) . '" data-haut="700">';
    echo '<span class="ico' . $classeIco . '">' . icone('robot') . '</span><span class="lieu-nom"><b>' . h((string) $robot['nom']) . '</b><small>' . h($detail) . '</small></span><span>voir</span></button>';
}
foreach ($points as $point) {
    $detail = match ($point['moment']) {
        'prochaine' => 'prochaine étape',
        'passee' => 'déjà passé',
        'proche' => 'le plus près',
        default => 'à venir',
    };
    $iconeLieu = 'carte';
    if ($point['role'] === 'camp') {
        $detail = 'camp · ' . $detail;
        $iconeLieu = 'maison';
    } elseif ($point['role'] === 'balise') {
        $detail = 'balise · ' . $detail;
        $iconeLieu = 'alerte';
    }
    $distance = $point['distance_m'] === null ? 'voir' : distanceLisible((float) $point['distance_m']);
    echo '<button type="button" class="ligne" data-lat="' . h((string) $point['latitude']) . '" data-lon="' . h((string) $point['longitude']) . '" data-haut="900">';
    echo '<span class="ico">' . icone($iconeLieu) . '</span><span class="lieu-nom"><b>' . h(nomLieu((string) $point['nom'])) . '</b><small>' . h($detail) . '</small></span><span>' . h($distance) . '</span></button>';
}
foreach ($donnees['balises'] as $balise) {
    echo '<button type="button" class="ligne" data-lat="' . h((string) $balise['latitude']) . '" data-lon="' . h((string) $balise['longitude']) . '" data-haut="700">';
    echo '<span class="ico critique">' . icone('alerte') . '</span><span class="lieu-nom"><b>' . h((string) $balise['nom']) . '</b><small>alerte sur la carte</small></span><span>voir</span></button>';
}
if ($explorateur === null && $points === [] && $dehors === []) {
    echo '<p class="fiche">Aucune position enregistrée.</p>';
}
if ($sortie !== null) {
    echo '<a class="ligne" href="' . h(url2('sortie.php?id=' . urlencode($sortie->id))) . '"><span class="ico">' . icone('sac') . '</span><span class="lieu-nom"><b>Sortie</b><small>' . h($sortie->objectif) . '</small></span><span>ouvrir</span></a>';
}
echo '</div></section>';

echo '<script>
(function () {
  var tiroir = document.getElementById("tiroir-cap");
  var voile = document.getElementById("voile-cap");
  var bouton = document.getElementById("ouvrir-cap");
  var lienCarte = document.querySelector(".onglets a[href$=\\"carte.php\\"]");
  var lienCap = document.querySelector(".onglets a[href*=\\"#cap\\"]");
  function ouvrir(oui) {
    tiroir.classList.toggle("ouvert", oui);
    tiroir.setAttribute("aria-hidden", oui ? "false" : "true");
    voile.hidden = !oui;
    if (bouton) bouton.setAttribute("aria-expanded", oui ? "true" : "false");
    if (lienCarte && lienCap) {
      lienCarte.classList.toggle("actif", !oui);
      lienCap.classList.toggle("actif", oui);
    }
    if (oui && location.hash !== "#cap") history.replaceState(null, "", "#cap");
    if (!oui && location.hash === "#cap") history.replaceState(null, "", location.pathname);
  }
  if (bouton) bouton.addEventListener("click", function () { ouvrir(!tiroir.classList.contains("ouvert")); });
  voile.addEventListener("click", function () { ouvrir(false); });
  var poignee = tiroir.querySelector(".releve-poignee");
  if (poignee) poignee.addEventListener("click", function () { ouvrir(false); });
  window.addEventListener("hashchange", function () { ouvrir(location.hash === "#cap"); });
  var liste = document.getElementById("lieux-carte");
  if (liste) liste.addEventListener("click", function (evenement) {
    if (evenement.target.closest("[data-lat]")) ouvrir(false);
  });
  if (location.hash === "#cap") ouvrir(true);
})();
</script>';
echo '<script type="application/json" id="itineraire-carte">' . $json . '</script>';
echo '<script>window.CESIUM_BASE_URL = ' . json_encode($baseCesium, JSON_THROW_ON_ERROR) . ';</script>';
echo '<link rel="stylesheet" href="' . h($baseCesium . 'Widgets/widgets.css') . '">';
echo '<script src="' . h($baseCesium . 'Cesium.js') . '"></script>';
echo '<script src="' . h(url2('carte-cesium.js')) . '?v=' . filemtime(__DIR__ . '/carte-cesium.js') . '"></script>';
page_fin();
