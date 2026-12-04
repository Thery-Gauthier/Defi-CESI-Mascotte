<?php

declare(strict_types=1);

function url2(string $page): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (str_contains($script, '/pole2/') || str_contains($script, '/pole3/')) {
        return '/pole2/' . ltrim($page, '/');
    }

    return $page;
}

function url3(string $page): string
{
    return '/pole3/' . ltrim($page, '/');
}

function marqueRetour(): string
{
    return '<svg viewBox="0 0 46 46" aria-hidden="true"><path d="M27.57 12 17 22.57 27.57 33.14" fill="none" stroke="#fff" stroke-width="2.61" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

function flash_definir(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function flash_lire(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function page_debut(string $titre, string $banniere = '', bool $montrerTitre = true): void
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $onglet = 'plus';
    if (str_ends_with($script, '/cockpit.php') || $script === '/pole2/cockpit.php') {
        $onglet = 'accueil';
    } elseif (str_contains($script, 'carte.php')) {
        $onglet = 'carte';
    } elseif (str_contains($script, 'boussole.php')) {
        $onglet = 'boussole';
    } elseif (str_contains($script, 'alertes.php')) {
        $onglet = 'alertes';
    }
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">';
    echo '<meta name="theme-color" content="#0c1210">';
    echo '<meta name="apple-mobile-web-app-capable" content="yes">';
    echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">';
    echo '<meta name="mobile-web-app-capable" content="yes">';
    $classePage = '';
    if (str_contains($script, 'cockpit.php')) {
        $classePage = ' page-accueil';
    } elseif (str_contains($script, 'boussole.php')) {
        $classePage = ' page-cap';
    } elseif (str_contains($script, 'carte.php')) {
        $classePage = ' page-carte';
    }
    echo '<title>' . h($titre !== '' ? $titre : 'Explorateur') . '</title>';
    echo '<link rel="stylesheet" href="' . h(url2('style.css')) . '?v=' . filemtime(__DIR__ . '/style.css') . '"></head><body>';
    echo '<div class="telephone' . $classePage . '">';
    echo '<img class="fond-page" src="' . h(url2('images/fond.svg')) . '?v=' . filemtime(__DIR__ . '/images/fond.svg') . '" alt="">';
    echo '<main class="ecran" data-onglet="' . h($onglet) . '">';
    $avecTitre = $montrerTitre && $titre !== '';
    if ($avecTitre) {
        echo '<header class="haut">';
        echo '<a class="rond" href="' . h(url2('cockpit.php')) . '" aria-label="Retour">' . marqueRetour() . '</a>';
        echo '<h1>' . h($titre) . '</h1>';
        echo '</header>';
    }
    echo bandeauEtat();
    if ($banniere !== '') {
        echo '<p class="mention">' . h($banniere) . '</p>';
    }
    $flash = flash_lire();
    if ($flash !== null) {
        echo '<p class="' . ($flash['type'] === 'erreur' ? 'erreur' : 'okmsg') . '">' . h($flash['message']) . '</p>';
    }
    echo '<div class="corps">';
}

function page_fin(): void
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $onglet = 'plus';
    if (str_ends_with($script, 'cockpit.php')) {
        $onglet = 'accueil';
    } elseif (str_contains($script, 'carte.php')) {
        $onglet = 'carte';
    } elseif (str_contains($script, 'boussole.php')) {
        $onglet = 'boussole';
    } elseif (str_contains($script, 'alertes.php')) {
        $onglet = 'alertes';
    }
    $liens = [
        'accueil' => [url2('cockpit.php'), 'Accueil', 'maison'],
        'carte' => [url2('carte.php'), 'Carte', 'carte'],
        'alertes' => [url3('alertes.php'), 'Alertes', 'alerte'],
        'plus' => [url2('plus.php'), 'Plus', 'plus'],
    ];
    echo '</div></main><nav class="onglets" aria-label="Navigation principale"><p class="nav-marque">Expédition Namib</p>';
    foreach ($liens as $cle => [$href, $libelle, $icone]) {
        $classe = $cle === $onglet ? ' class="actif"' : '';
        echo '<a' . $classe . ' data-nav="' . h($cle) . '" href="' . h($href) . '">' . icone($icone) . '<span>' . h($libelle) . '</span></a>';
    }
    echo '</nav></div>';
    $historiqueOrion = $_SESSION['orion_historique'] ?? [];
    if (!is_array($historiqueOrion)) {
        $historiqueOrion = [];
    }
    echo '<div class="tirage-orion" id="tirage-orion" inert aria-hidden="true">';
    echo '<div class="tirage-plan">';
    echo '<button type="button" class="tirage-retour" aria-label="Fermer">' . marqueRetour() . '</button>';
    $departsOrion = [
        ['Bilan', 'Fais-moi un bilan de l\'expédition.'],
        ['Eau restante', 'Combien d\'eau me reste-t-il ?'],
        ['Risques', 'Quels sont les risques actuels ?'],
        ['Robots', 'Quel est l\'état des robots ?'],
        ['Avant de repartir', 'Que dois-je vérifier avant de repartir ?'],
        ['Alertes', 'Résume les dernières alertes.'],
    ];
    echo '<div class="tirage-fil" id="tirage-fil">';
    foreach ($historiqueOrion as $tour) {
        $role = (($tour['role'] ?? '') === 'orion') ? 'orion' : 'utilisateur';
        $texte = (string) ($tour['texte'] ?? '');
        $texte = preg_replace('/^Le modèle .+ est saturé pour le moment\. Réponse obtenue avec .+\.\s*/u', '', $texte) ?? $texte;
        $texte = preg_replace('/\*?\s*Rappel\s*:\s*Toutes les valeurs sont fictives et simulées\.[^*]*\*?/u', '', $texte) ?? $texte;
        $texte = preg_replace('/^#{1,3}\s+/m', '', $texte) ?? $texte;
        $texte = preg_replace('/^\*\s+/m', '• ', $texte) ?? $texte;
        $texte = preg_replace('/\*\*(.+?)\*\*/s', '%%G%%$1%%/G%%', $texte) ?? $texte;
        $texte = preg_replace('/\*([^*\n]+)\*/', '$1', $texte) ?? $texte;
        $html = str_replace(['%%G%%', '%%/G%%'], ['<strong>', '</strong>'], h($texte));
        echo '<p class="tirage-bulle ' . $role . '">' . nl2br($html) . '</p>';
    }
    if ($historiqueOrion === []) {
        echo '<div class="tirage-depart" id="tirage-depart">';
        echo '<p>Choisis une question, ou écris la tienne.</p>';
        foreach ($departsOrion as [$libelle, $question]) {
            echo '<button type="button" class="tirage-puce" data-texte="' . h($question) . '">' . h($libelle) . '</button>';
        }
        echo '</div>';
    }
    echo '</div>';
    echo '<p class="tirage-ligne un">Discute dès maintenant</p>';
    echo '<p class="tirage-ligne deux">avec ORION</p>';
    echo '<form class="tirage-saisie" id="tirage-form" data-api="' . h(url2('api_orion.php')) . '">';
    echo '<span class="tirage-photo" aria-hidden="true"><span class="tirage-photo-clip"><img src="' . h(url2('images/orion-bot.png')) . '" alt=""></span></span>';
    echo '<label class="tirage-legend" for="tirage-message">Message pour ORION</label>';
    echo '<input class="tirage-champ" id="tirage-message" name="message" type="text" enterkeyhint="send" autocomplete="off" placeholder="Écrire à ORION">';
    echo '</form></div></div>';
    echo <<<'JS'
<script>
(function () {
  var voile = document.getElementById("tirage-orion");
  var form = document.getElementById("tirage-form");
  var champ = document.getElementById("tirage-message");
  var fil = document.getElementById("tirage-fil");
  var fermer = voile.querySelector(".tirage-retour");
  var ouvert = false;
  var suivi = false;
  var ignore = false;
  var origineX = 0;
  var origineY = 0;
  var dernier = 0;

  function fixer(estOuvert) {
    ouvert = estOuvert;
    voile.classList.remove("suit");
    voile.classList.add("anime");
    voile.style.transform = "";
    voile.classList.toggle("ouvert", estOuvert);
    voile.toggleAttribute("inert", !estOuvert);
    voile.setAttribute("aria-hidden", estOuvert ? "false" : "true");
    document.body.classList.toggle("orion-ouvert", estOuvert);
    if (estOuvert) {
      fil.scrollTop = fil.scrollHeight;
    } else if (document.activeElement && voile.contains(document.activeElement)) {
      document.activeElement.blur();
    }
  }

  function peutOuvrir(cible, y) {
    var tiroir = document.getElementById("tiroir-cap");
    if (tiroir && tiroir.classList.contains("ouvert")) return false;
    if (y < 72) return true;
    var scrolle = document.scrollingElement;
    if (scrolle && scrolle.scrollTop > 0) return false;
    if (cible.closest(".cesium-viewer, .globe, canvas")) return false;
    return true;
  }

  function peutFermer(cible) {
    if (cible.closest("input, textarea")) return false;
    if (fil.contains(cible) && fil.scrollTop > 0) return false;
    return true;
  }

  function commencer(x, y, cible) {
    origineX = x;
    origineY = y;
    dernier = 0;
    suivi = false;
    if (ouvert && cible.closest(".tirage-fil")) {
      ignore = true;
      return;
    }
    if (cible.closest("input, textarea, select, .tirage-retour, .tirage-puce")) {
      ignore = true;
      return;
    }
    ignore = ouvert ? !peutFermer(cible) : !peutOuvrir(cible, y);
  }

  function bouger(x, y, bloquer) {
    if (ignore) return;
    var dx = x - origineX;
    var dy = y - origineY;
    if (!suivi) {
      if (Math.abs(dx) < 12 && Math.abs(dy) < 12) return;
      var vertical = Math.abs(dy) > Math.abs(dx) * 1.35;
      var ouvre = !ouvert && vertical && dy > 0;
      var ferme = ouvert && vertical && dy < 0;
      if (!ouvre && !ferme) {
        ignore = true;
        return;
      }
      suivi = true;
      voile.classList.add("suit");
      voile.classList.remove("anime");
    }
    dernier = dy;
    var px = ouvert ? Math.min(0, dy) : Math.min(0, dy - window.innerHeight);
    voile.style.transform = "translateY(" + px + "px)";
    if (bloquer) bloquer();
  }

  function bloquerClic() {
    function stop(ev) {
      ev.preventDefault();
      ev.stopPropagation();
      window.removeEventListener("click", stop, true);
    }
    window.addEventListener("click", stop, true);
    setTimeout(function () { window.removeEventListener("click", stop, true); }, 400);
  }

  function fin() {
    if (!suivi) {
      ignore = false;
      return;
    }
    var assez = ouvert ? -dernier > 80 : dernier > Math.max(80, window.innerHeight * 0.16);
    fixer(ouvert ? !assez : assez);
    suivi = false;
    ignore = false;
    bloquerClic();
  }

  window.addEventListener("touchstart", function (e) {
    if (e.touches.length !== 1) return;
    commencer(e.touches[0].clientX, e.touches[0].clientY, e.target);
  }, { passive: true });
  window.addEventListener("touchmove", function (e) {
    if (e.touches.length !== 1) return;
    bouger(e.touches[0].clientX, e.touches[0].clientY, function () { if (e.cancelable) e.preventDefault(); });
  }, { passive: false });
  window.addEventListener("touchend", fin);
  window.addEventListener("touchcancel", function () {
    if (suivi) fixer(ouvert);
    suivi = false;
    ignore = false;
  });
  window.addEventListener("pointerdown", function (e) {
    if (e.pointerType !== "mouse" || e.button !== 0) return;
    commencer(e.clientX, e.clientY, e.target);
  });
  window.addEventListener("pointermove", function (e) {
    if (e.pointerType !== "mouse" || e.buttons !== 1) return;
    bouger(e.clientX, e.clientY, function () { e.preventDefault(); });
  });
  window.addEventListener("pointerup", function (e) {
    if (e.pointerType !== "mouse") return;
    fin();
  });
  fermer.addEventListener("click", function () { fixer(false); });
  document.querySelectorAll("[data-ouvrir-orion]").forEach(function (lien) {
    lien.addEventListener("click", function (event) {
      event.preventDefault();
      fixer(true);
    });
  });

  function echapper(texte) {
    return texte.replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;" }[c];
    });
  }
  function ajouter(role, texte) {
    var depart = document.getElementById("tirage-depart");
    if (depart) depart.remove();
    var p = document.createElement("p");
    p.className = "tirage-bulle " + role;
    texte = texte.replace(/\*?\s*Rappel\s*:\s*Toutes les valeurs sont fictives et simulées\.[^*]*/g, "");
    p.innerHTML = echapper(texte).replace(/^#{1,3}\s+/gm, "").replace(/^\*\s+/gm, "• ").replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>").replace(/\*([^*\n<]+)\*/g, "$1").replace(/\n/g, "<br>");
    fil.appendChild(p);
    fil.scrollTop = fil.scrollHeight;
    return p;
  }
  document.querySelectorAll(".tirage-puce").forEach(function (bouton) {
    bouton.addEventListener("click", function () {
      champ.value = bouton.getAttribute("data-texte") || "";
      form.requestSubmit();
    });
  });
  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    var message = champ.value.trim();
    if (!message) return;
    ajouter("utilisateur", message);
    champ.value = "";
    champ.disabled = true;
    var attente = ajouter("orion", "Réfléchit…");
    try {
      var reponse = await fetch(form.getAttribute("data-api"), {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ message: message })
      });
      var donnees = await reponse.json();
      attente.remove();
      if (!donnees.ok) {
        ajouter("orion", donnees.erreur || "Erreur de connexion.");
        return;
      }
      var texte = String(donnees.texte || "").replace(/^Le modèle .+ est saturé pour le moment\. Réponse obtenue avec .+\.\s*/, "");
      ajouter("orion", texte);
    } catch (erreur) {
      attente.remove();
      ajouter("orion", "Pas de connexion vers le serveur.");
    } finally {
      champ.disabled = false;
      champ.focus();
    }
  });
})();
</script>
JS;
    $guidePages = h(json_encode([
        'accueil' => url2('cockpit.php'),
        'carte' => url2('carte.php'),
        'alertes' => url3('alertes.php'),
        'plus' => url2('plus.php'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    echo '<div id="parcours" class="parcours" hidden data-pages="' . $guidePages . '">';
    echo '<section class="parcours-intro" id="parcours-intro">';
    echo '<p class="parcours-kicker">Explorateur</p>';
    echo '<h2 id="parcours-intro-titre"></h2>';
    echo '<p id="parcours-intro-texte"></p>';
    echo '<div class="parcours-points" id="parcours-points"></div>';
    echo '<div class="parcours-actions">';
    echo '<button type="button" id="parcours-intro-prec">Précédent</button>';
    echo '<button type="button" id="parcours-intro-suiv">Suivant</button>';
    echo '</div></section>';
    echo '<div class="parcours-tuto" id="parcours-tuto" hidden>';
    echo '<div class="parcours-bloque"></div>';
    echo '<div class="parcours-anneau" id="parcours-anneau"></div>';
    echo '<div class="parcours-carte" id="parcours-carte">';
    echo '<p class="parcours-compteur" id="parcours-compteur"></p>';
    echo '<h2 id="parcours-tuto-titre"></h2>';
    echo '<p id="parcours-tuto-texte"></p>';
    echo '<div class="parcours-actions">';
    echo '<button type="button" id="parcours-tuto-prec">Précédent</button>';
    echo '<button type="button" id="parcours-tuto-suiv">Suivant</button>';
    echo '</div></div></div></div>';
    echo <<<'JS'
<script>
(function () {
  var racine = document.getElementById("parcours");
  if (!racine || !window.localStorage) return;
  var cle = "explorateur-guide";
  var etat = localStorage.getItem(cle);
  if (etat === "vu") return;
  var pages = JSON.parse(racine.dataset.pages);
  var slides = [
    ["Le raid, en un écran", "La carte, les alertes, les robots et ORION sont réunis ici. Ce guide les montre une fois."],
    ["Tout avance seul", "La météo, les capteurs et les robots évoluent sans action. Vous lancez les missions et les raids."],
    ["Ensuite, le détail", "Chaque bouton et chaque page sera désigné. Précédent et Suivant restent disponibles."]
  ];
  var etapes = [
    { page: "accueil", sel: ".accueil-bonjour", titre: "Accueil", texte: "Le raid en cours commence par ce titre." },
    { page: "accueil", sel: ".accueil-portrait", titre: "ORION", texte: "Cette photo ouvre le chat. Un glissement vers le bas l’ouvre aussi, depuis n’importe quelle page." },
    { page: "accueil", sel: ".accueil-cherche", titre: "Lieu", texte: "Le lieu du raid. Un appui ouvre la carte." },
    { page: "accueil", sel: ".accueil-puces", titre: "Vues", texte: "Mission, étapes, robots et météo. La pastille fait défiler la carte." },
    { page: "accueil", sel: "@carte", titre: "Cartes", texte: "Glissez sur le côté pour passer d’une information à l’autre." },
    { page: "accueil", sel: ".onglets a[data-nav='accueil']", titre: "Accueil", texte: "Ce bouton de la barre ramène toujours ici." },
    { page: "carte", sel: ".onglets a[data-nav='carte']", titre: "Carte", texte: "La carte occupe l’écran : position, tracé et robots." },
    { page: "carte", sel: "#ouvrir-cap", titre: "Cap", texte: "Ouvre la boussole par-dessus la carte." },
    { page: "carte", sel: "[data-zoom='moi']", titre: "Moi", texte: "Recentre la carte sur la position enregistrée." },
    { page: "carte", sel: "[data-zoom='tout']", titre: "Trajet", texte: "Cadre l’itinéraire entier." },
    { page: "carte", sel: ".carte-zoom", titre: "Zoom", texte: "Rapproche ou éloigne la vue." },
    { page: "alertes", sel: ".onglets a[data-nav='alertes']", titre: "Alertes", texte: "Les alertes en cours sont regroupées dans cet onglet." },
    { page: "alertes", sel: ".faits", titre: "Niveaux", texte: "Critiques, importantes et informatives, comptées ensemble." },
    { page: "alertes", sel: ".liste", titre: "Détail", texte: "Chaque ligne ouvre l’alerte." },
    { page: "plus", sel: ".onglets a[data-nav='plus']", titre: "Plus", texte: "Missions, sortie, santé et matériel sont derrière ce bouton." },
    { page: "plus", sel: ".liste", titre: "Modules", texte: "C’est ici que vous préparez et suivez un raid." }
  ];
  var intro = document.getElementById("parcours-intro");
  var tuto = document.getElementById("parcours-tuto");
  var anneau = document.getElementById("parcours-anneau");
  var carte = document.getElementById("parcours-carte");
  var slide = Number(sessionStorage.getItem("explorateur-slide") || "0");
  var index = Number(sessionStorage.getItem("explorateur-etape") || "0");

  function pageActuelle() {
    var chemin = location.pathname;
    if (chemin === "/" || chemin.endsWith("cockpit.php")) return "accueil";
    if (chemin.endsWith("carte.php")) return "carte";
    if (chemin.endsWith("alertes.php")) return "alertes";
    if (chemin.endsWith("plus.php")) return "plus";
    return "";
  }
  function element(etape) {
    if (etape.sel === "@carte") {
      var milieu = innerWidth / 2;
      return [...document.querySelectorAll(".accueil-fiche")].sort(function (a, b) {
        var da = Math.abs(a.getBoundingClientRect().left + a.getBoundingClientRect().width / 2 - milieu);
        var db = Math.abs(b.getBoundingClientRect().left + b.getBoundingClientRect().width / 2 - milieu);
        return da - db;
      })[0];
    }
    return document.querySelector(etape.sel);
  }
  function montrerIntro() {
    racine.hidden = false;
    intro.hidden = false;
    tuto.hidden = true;
    document.body.classList.add("parcours-ouvert");
    document.getElementById("parcours-intro-titre").textContent = slides[slide][0];
    document.getElementById("parcours-intro-texte").textContent = slides[slide][1];
    document.getElementById("parcours-intro-prec").disabled = slide === 0;
    document.getElementById("parcours-intro-suiv").textContent = slide === slides.length - 1 ? "Commencer" : "Suivant";
    var points = document.getElementById("parcours-points");
    points.innerHTML = "";
    slides.forEach(function (_, i) {
      var point = document.createElement("span");
      if (i === slide) point.className = "actif";
      points.appendChild(point);
    });
    sessionStorage.setItem("explorateur-slide", String(slide));
    localStorage.setItem(cle, "intro");
  }
  function placer() {
    var etape = etapes[index];
    var cible = element(etape);
    if (!cible) return false;
    var boite = cible.getBoundingClientRect();
    if (boite.top < 8 || boite.bottom > innerHeight - 8) {
      cible.scrollIntoView({ block: "center", inline: "nearest" });
      boite = cible.getBoundingClientRect();
    }
    var marge = 8;
    anneau.style.left = Math.max(4, boite.left - marge) + "px";
    anneau.style.top = Math.max(4, boite.top - marge) + "px";
    anneau.style.width = Math.min(innerWidth - 8, boite.width + marge * 2) + "px";
    anneau.style.height = boite.height + marge * 2 + "px";
    anneau.style.borderRadius = getComputedStyle(cible).borderRadius || "16px";
    document.getElementById("parcours-tuto-titre").textContent = etape.titre;
    document.getElementById("parcours-tuto-texte").textContent = etape.texte;
    document.getElementById("parcours-compteur").textContent = (index + 1) + " / " + etapes.length;
    document.getElementById("parcours-tuto-suiv").textContent = index === etapes.length - 1 ? "Terminer" : "Suivant";
    var dessus = boite.bottom + 150 > innerHeight;
    carte.classList.toggle("dessus", dessus);
    carte.classList.toggle("dessous", !dessus);
    var gauche = Math.max(12, Math.min(boite.left, innerWidth - carte.offsetWidth - 12));
    carte.style.left = gauche + "px";
    carte.style.top = dessus ? Math.max(12, boite.top - carte.offsetHeight - 16) + "px" : (boite.bottom + 16) + "px";
    var pointe = Math.max(18, Math.min(carte.offsetWidth - 18, boite.left + boite.width / 2 - gauche));
    carte.style.setProperty("--pointe", pointe + "px");
    return true;
  }
  function montrerTuto(essai) {
    var etape = etapes[index];
    if (pageActuelle() !== etape.page) {
      sessionStorage.setItem("explorateur-etape", String(index));
      localStorage.setItem(cle, "tuto");
      location.href = pages[etape.page];
      return;
    }
    racine.hidden = false;
    intro.hidden = true;
    tuto.hidden = false;
    document.body.classList.add("parcours-ouvert");
    if (!placer() && (essai || 0) < 12) {
      setTimeout(function () { montrerTuto((essai || 0) + 1); }, 250);
      return;
    }
    sessionStorage.setItem("explorateur-etape", String(index));
    localStorage.setItem(cle, "tuto");
  }
  function terminer() {
    localStorage.setItem(cle, "vu");
    sessionStorage.removeItem("explorateur-etape");
    sessionStorage.removeItem("explorateur-slide");
    racine.hidden = true;
    document.body.classList.remove("parcours-ouvert");
  }
  document.getElementById("parcours-intro-prec").addEventListener("click", function () {
    if (slide > 0) { slide -= 1; montrerIntro(); }
  });
  document.getElementById("parcours-intro-suiv").addEventListener("click", function () {
    if (slide < slides.length - 1) { slide += 1; montrerIntro(); return; }
    index = 0;
    montrerTuto(0);
  });
  document.getElementById("parcours-tuto-prec").addEventListener("click", function () {
    if (index === 0) { slide = slides.length - 1; montrerIntro(); return; }
    index -= 1;
    montrerTuto(0);
  });
  document.getElementById("parcours-tuto-suiv").addEventListener("click", function () {
    if (index === etapes.length - 1) { terminer(); return; }
    index += 1;
    montrerTuto(0);
  });
  window.addEventListener("resize", function () {
    if (!tuto.hidden) placer();
  });
  if (etat === "tuto") montrerTuto(0);
  else montrerIntro();
})();
</script>
JS;
    echo '</body></html>';
}

function icone(string $nom): string
{
    $trace = match ($nom) {
        'maison' => '<path d="M4 11.5 12 4l8 7.5"/><path d="M7 10.5V20h10v-9.5"/>',
        'horloge' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/>',
        'etoile' => '<path d="m12 3.5 2.1 4.4 4.8.7-3.5 3.4.8 4.8L12 14.8 7.8 16.8l.8-4.8L5.1 8.6l4.8-.7L12 3.5Z"/>',
        'trajet' => '<path d="M4 16c3-7 6-7 8-2s5 5 8-4"/>',
        'repere' => '<path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11Z"/><circle cx="12" cy="10" r="2.2"/>',
        'fleche' => '<path d="M7 17 17 7"/><path d="M9 7h8v8"/>',
        'carte' => '<path d="M8 5.5 3 7.5v11l5-2 6 2 5-2v-11l-5 2-6-2Z"/><path d="M8 5.5v11M14 7.5v11"/>',
        'boussole' => '<circle cx="12" cy="12" r="8"/><path d="m14.8 9.2-1.3 4.3-4.3 1.3 1.3-4.3 4.3-1.3Z"/>',
        'alerte' => '<path d="M12 4 3.5 19h17L12 4Z"/><path d="M12 10v4"/><path d="M12 16.5h.01"/>',
        'plus' => '<path d="M12 6v12M6 12h12"/>',
        'retour' => '<path d="M15 5 8 12l7 7"/>',
        'recherche' => '<circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/>',
        'eau' => '<path d="M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11Z"/>',
        'nourriture' => '<path d="M4 10h16v2a6 6 0 0 1-6 6h-4a6 6 0 0 1-6-6v-2Z"/><path d="M8 10V7M12 10V5M16 10V7"/>',
        'energie' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
        'coeur' => '<path d="M12 19s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9Z"/>',
        'thermo' => '<path d="M10 14.5V5a2 2 0 1 1 4 0v9.5a3.5 3.5 0 1 1-4 0Z"/><path d="M12 8v5"/>',
        'pas' => '<path d="M4 15h3l2-5 3 3 2-6 4 4"/><path d="M4 19h16"/>',
        'vent' => '<path d="M3 8h11a3 3 0 1 0-3-3"/><path d="M3 12h15a3 3 0 1 1-3 3"/><path d="M3 16h8"/>',
        'robot' => '<rect x="7" y="8" width="10" height="8" rx="2"/><path d="M9 16v2M15 16v2M12 8V5"/><path d="M9.5 12h.01M14.5 12h.01"/>',
        'sac' => '<path d="M8 8V7a4 4 0 0 1 8 0v1"/><path d="M6 8h12v11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V8Z"/>',
        'radio' => '<path d="M5 10h14v8H5z"/><path d="M12 10V6M8 6l4-3 4 3"/><path d="M9 14h.01M12 14h.01M15 14h.01"/>',
        default => '<circle cx="12" cy="12" r="3"/>',
    };

    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $trace . '</svg>';
}

function badge(string $texte, string $classe): string
{
    return '<span class="badge ' . h($classe) . '">' . h($texte) . '</span>';
}

function classeNiveau(string $niveau): string
{
    return match ($niveau) {
        'normal', 'operationnel', 'disponible', 'connectee', 'connecte', 'a_jour', 'recente', 'faible', 'resolue', 'cloturee' => 'ok',
        'bas', 'attention', 'moyenne', 'a_verifier', 'maintenance', 'ancienne', 'degrade', 'degradee', 'occupe', 'nouvelle', 'prise_en_compte' => 'attention',
        'critique', 'elevee', 'en_panne', 'indisponible', 'perdue', 'obsolete', 'hors_ligne', 'deconnecte' => 'critique',
        default => 'neutre',
    };
}

function jauge(float $valeur, float $max, string $niveau): string
{
    $pourcent = $max > 0 ? max(0, min(100, $valeur / $max * 100)) : 0;

    return '<span class="jauge" title="' . h(nombreFr($pourcent, 0)) . ' %"><span class="' . h(classeNiveau($niveau)) . '" style="width:' . h((string) round($pourcent, 1)) . '%"></span></span>';
}

function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function heureNamib(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Africa/Windhoek')))->format('d/m/Y H:i');
}

function libelleConnexion(string $etat): string
{
    return match ($etat) {
        'connecte', 'connectee' => 'En ligne',
        'deconnecte' => 'Hors ligne',
        default => $etat,
    };
}

function bandeauEtat(): string
{
    global $app;
    $liaison = 'Liaison inconnue';
    $actives = 0;
    if (isset($app) && $app instanceof Conteneur) {
        try {
            $liaison = libelleConnexion($app->connexion()->etat());
            $actives = (int) $app->alertes()->niveauGlobal()['actives'];
        } catch (Throwable) {
            $liaison = 'Liaison inconnue';
        }
    }

    return '<p class="barre-etat"><span>' . h($liaison) . ' · ' . h(heureNamib()) . '</span><a href="'
        . h(url3('alertes.php')) . '">' . $actives . ' alerte' . ($actives > 1 ? 's' : '') . '</a></p>';
}

function texteAutonome(string $texte): string
{
    $texte = preg_replace('/\s*\(simulation\)/iu', '', $texte) ?? $texte;
    $texte = preg_replace('/aucun secours réel n[\'’]est contacté\.?/iu', '', $texte) ?? $texte;
    $texte = preg_replace('/aucun robot réel[^.]*\./iu', '', $texte) ?? $texte;
    $texte = preg_replace('/aucune détection réelle\.?/iu', '', $texte) ?? $texte;
    $texte = preg_replace('/d[ée]monstration/iu', '', $texte) ?? $texte;
    $texte = preg_replace('/simul[eé]e?s?/iu', '', $texte) ?? $texte;
    $texte = preg_replace('/ficti(f|ve)s?/iu', '', $texte) ?? $texte;
    $texte = preg_replace('/\s{2,}/u', ' ', $texte) ?? $texte;
    $texte = preg_replace('/\s+([,.:;])/u', '$1', $texte) ?? $texte;
    $texte = trim($texte, " \t·—-");

    return $texte === '' ? '' : $texte;
}

function nomLieu(string $nom): string
{
    $nom = preg_replace('/\s*\([^)]*\)/u', '', $nom) ?? $nom;
    $nom = preg_replace('/\s+ficti(f|fs|ve|ves)/iu', '', $nom) ?? $nom;
    $nom = preg_replace('/\s+simul[eé]e?s?/iu', '', $nom) ?? $nom;

    return trim($nom);
}

function coordonneesLisibles(float $latitude, float $longitude): string
{
    $nord = $latitude >= 0 ? 'N' : 'S';
    $est = $longitude >= 0 ? 'E' : 'O';

    return nombreFr(abs($latitude), 5) . '° ' . $nord . ' · ' . nombreFr(abs($longitude), 5) . '° ' . $est;
}

function distanceLisible(float $metres): string
{
    if ($metres >= 1000) {
        return nombreFr($metres / 1000, $metres >= 10000 ? 0 : 1) . ' km';
    }

    return (string) (int) round($metres) . ' m';
}

function libelleStatutRobot(string $statut): string
{
    return match ($statut) {
        'en_deplacement' => 'en exploration',
        'en_retour_camp' => 'retour au camp',
        'au_camp' => 'au camp',
        'en_veille' => 'en veille',
        'en_panne' => 'en panne',
        'hors_ligne' => 'hors ligne',
        'actif' => 'en service',
        default => str_replace('_', ' ', $statut),
    };
}

/** @param array<string, mixed> $valeur */
function positionEnregistree(array $valeur): ?array
{
    if (isset($valeur['latitude'], $valeur['longitude']) && is_numeric($valeur['latitude']) && is_numeric($valeur['longitude'])) {
        $latitude = (float) $valeur['latitude'];
        $longitude = (float) $valeur['longitude'];
        if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
            return ['latitude' => $latitude, 'longitude' => $longitude];
        }
    }
    foreach ($valeur as $cle => $enfant) {
        if (!is_array($enfant) || in_array($cle, ['historique', 'notes'], true)) {
            continue;
        }
        $trouvee = positionEnregistree($enfant);
        if ($trouvee !== null) {
            return $trouvee;
        }
    }

    return null;
}

/** @return array<string, mixed> */
function donneesCarte(): array
{
    global $app;
    $mission = $app->expeditions()->getMissionEnCours();
    $sortie = $mission ? $app->sorties()->sortieEnCours($mission->id) : $app->sorties()->sortieEnCours();
    $explorateur = null;
    try {
        $vue = $app->teleassistance()->vue();
        if (isset($vue['position']['latitude'], $vue['position']['longitude'])) {
            $explorateur = [
                'latitude' => (float) $vue['position']['latitude'],
                'longitude' => (float) $vue['position']['longitude'],
                'horodatage' => (string) ($vue['position']['horodatage'] ?? ''),
                'etat' => (string) ($vue['position']['etat'] ?? ''),
            ];
        }
    } catch (Throwable) {
        $explorateur = null;
    }

    $points = [];
    $camp = null;
    if ($sortie !== null) {
        foreach (array_values($sortie->itineraire) as $index => $point) {
            if (!isset($point['latitude'], $point['longitude'])) {
                continue;
            }
            $points[] = [
                'id' => 'point-' . ($index + 1),
                'ordre' => (int) ($point['ordre'] ?? $index + 1),
                'nom' => (string) ($point['nom'] ?? 'Point'),
                'latitude' => (float) $point['latitude'],
                'longitude' => (float) $point['longitude'],
            ];
        }
        if (isset($sortie->pointCamp['latitude'], $sortie->pointCamp['longitude'])) {
            $camp = [
                'nom' => (string) ($sortie->pointCamp['nom'] ?? 'Camp'),
                'latitude' => (float) $sortie->pointCamp['latitude'],
                'longitude' => (float) $sortie->pointCamp['longitude'],
            ];
        }
    }

    $proche = null;
    $distanceProche = null;
    if ($explorateur !== null) {
        foreach ($points as $index => $point) {
            $distance = haversineMetres($explorateur['latitude'], $explorateur['longitude'], $point['latitude'], $point['longitude']);
            if ($distanceProche === null || $distance < $distanceProche) {
                $distanceProche = $distance;
                $proche = $index;
            }
        }
    }
    foreach ($points as $index => $point) {
        $nom = mb_strtolower($point['nom']);
        $role = str_contains($nom, 'camp') ? 'camp' : (str_contains($nom, 'balise') ? 'balise' : 'etape');
        if ($proche === null) {
            $moment = 'a_venir';
        } elseif ($index < $proche) {
            $moment = 'passee';
        } elseif ($index === $proche) {
            $moment = 'proche';
        } elseif ($index === $proche + 1) {
            $moment = 'prochaine';
        } else {
            $moment = 'a_venir';
        }
        $importance = 'normale';
        if ($moment === 'passee') {
            $importance = 'basse';
        }
        if ($role === 'balise' || $moment === 'prochaine') {
            $importance = 'haute';
        }
        $points[$index]['role'] = $role;
        $points[$index]['moment'] = $moment;
        $points[$index]['importance'] = $importance;
        $points[$index]['distance_m'] = $explorateur === null
            ? null
            : (int) round(haversineMetres($explorateur['latitude'], $explorateur['longitude'], $point['latitude'], $point['longitude']));
    }

    $robots = [];
    if ($sortie !== null) {
        foreach ($app->robots()->exporterListe($sortie->id)['robots'] as $robot) {
            $position = is_array($robot['position'] ?? null) ? $robot['position'] : null;
            if (!isset($position['latitude'], $position['longitude'])) {
                continue;
            }
            $statut = (string) $robot['statut'];
            $distanceCamp = $camp === null
                ? null
                : haversineMetres((float) $position['latitude'], (float) $position['longitude'], $camp['latitude'], $camp['longitude']);
            $dehors = !in_array($statut, ['au_camp', 'en_veille'], true);
            if ($statut === 'actif' && $distanceCamp !== null && $distanceCamp < 40) {
                $dehors = false;
            }
            if (in_array($statut, ['en_panne', 'hors_ligne'], true)) {
                $dehors = true;
            }
            $importance = match ($statut) {
                'en_panne', 'hors_ligne' => 'critique',
                'en_deplacement' => 'haute',
                default => 'normale',
            };
            $batterie = (string) ($robot['niveau_alerte_batterie'] ?? '');
            if ($dehors && in_array($batterie, ['bas', 'critique'], true) && $importance !== 'critique') {
                $importance = 'haute';
            }
            $robots[] = [
                'id' => (string) $robot['id'],
                'nom' => (string) $robot['nom'],
                'statut' => $statut,
                'libelle' => libelleStatutRobot($statut),
                'latitude' => (float) $position['latitude'],
                'longitude' => (float) $position['longitude'],
                'horodatage' => (string) ($position['horodatage'] ?? $robot['derniere_mise_a_jour'] ?? ''),
                'fiable' => (bool) ($position['fiable'] ?? true),
                'mention' => (string) ($position['mention'] ?? ''),
                'batterie' => $robot['niveau_batterie_pourcent'] ?? null,
                'alerte_batterie' => $batterie,
                'sur_le_terrain' => $dehors,
                'importance' => $importance,
            ];
        }
    }

    $balises = [];
    try {
        foreach ($app->alertes()->actives() as $alerte) {
            $gravite = (string) ($alerte['gravite'] ?? '');
            if (!in_array($gravite, ['critique', 'elevee', 'moyenne'], true)) {
                continue;
            }
            $lieu = positionEnregistree($alerte);
            if ($lieu === null) {
                continue;
            }
            $balises[] = [
                'id' => (string) ($alerte['id'] ?? 'alerte'),
                'nom' => (string) ($alerte['titre'] ?? 'Alerte'),
                'latitude' => $lieu['latitude'],
                'longitude' => $lieu['longitude'],
                'importance' => $gravite === 'critique' ? 'critique' : ($gravite === 'elevee' ? 'haute' : 'normale'),
                'gravite' => $gravite,
            ];
        }
    } catch (Throwable) {
        $balises = [];
    }

    $prochaine = null;
    foreach ($points as $point) {
        if ($point['moment'] === 'prochaine') {
            $prochaine = $point;
            break;
        }
    }

    return [
        'simulation' => true,
        'explorateur' => $explorateur,
        'camp' => $camp,
        'points' => $points,
        'robots' => $robots,
        'balises' => $balises,
        'prochaine' => $prochaine,
    ];
}

function dateLisible(?string $iso): string
{
    if ($iso === null || $iso === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($iso))->format('d/m/Y H:i');
    } catch (Throwable) {
        return $iso;
    }
}

/** @param array<string, mixed> $ligne */
function phraseJournal(array $ligne): string
{
    $type = (string) ($ligne['type'] ?? '');
    $detail = is_array($ligne['detail'] ?? null) ? $ligne['detail'] : [];
    $description = trim((string) ($detail['description'] ?? ''));

    if ($type === 'checklist_modifiee') {
        $nom = trim((string) ($detail['element'] ?? 'Contrôle'));

        return $nom . ((($detail['nouvel_etat'] ?? '') === 'verifie') ? ' vérifié' : ' à revérifier');
    }
    if ($type === 'creation') {
        return 'Sortie créée';
    }
    if ($type === 'demarrage') {
        return !empty($detail['depart_force']) ? 'Départ forcé' : 'Sortie démarrée';
    }
    if ($type === 'etape_changee') {
        $etat = str_replace('_', ' ', (string) ($detail['etat'] ?? ''));

        return $etat !== '' ? 'Étape : ' . $etat : 'Étape mise à jour';
    }
    if ($type === 'fin') {
        return 'Sortie terminée';
    }
    if ($type === 'interruption') {
        $motif = trim((string) ($detail['motif'] ?? ''));

        return $motif !== '' ? 'Sortie interrompue · ' . $motif : 'Sortie interrompue';
    }
    if ($type === 'controle_obligatoire_manquant') {
        return 'Départ refusé : contrôle obligatoire manquant';
    }
    if ($type === 'robot_statut') {
        $robot = trim((string) ($detail['robot_id'] ?? 'Robot'));
        $nouveau = str_replace('_', ' ', (string) ($detail['nouveau'] ?? ''));

        return trim($robot . ($nouveau !== '' ? ' · ' . $nouveau : ''));
    }
    if ($type === 'echec_actualisation') {
        return 'Météo non actualisée';
    }
    if (preg_match('/:\s*([a-z_]+)\s*=\s*(-?[0-9]+(?:[.,][0-9]+)?)\s*\(([^)]+)\)/iu', $description, $mesure) === 1) {
        $noms = [
            'humidite_pourcent' => 'Humidité',
            'temperature_c' => 'Température',
            'vent_kmh' => 'Vent',
        ];
        $unites = [
            'humidite_pourcent' => ' %',
            'temperature_c' => ' °C',
            'vent_kmh' => ' km/h',
        ];
        $etats = [
            'attention' => 'à surveiller',
            'critique' => 'critique',
            'normal' => 'retour à la normale',
        ];
        $cle = $mesure[1];
        $nom = $noms[$cle] ?? ucfirst(str_replace('_', ' ', $cle));
        $etat = $etats[mb_strtolower($mesure[3])] ?? $mesure[3];

        return $nom . ' · ' . $etat . ' · ' . str_replace('.', ',', $mesure[2]) . ($unites[$cle] ?? '');
    }
    if (str_starts_with($type, 'equipement_')) {
        if ($description !== '' && !str_contains(mb_strtolower($description), 'simul')) {
            $note = in_array($description, ['reparé', 'repare', 'répare'], true) ? 'réparé' : $description;

            return 'Équipement ' . $note;
        }

        return 'Équipement · ' . str_replace('_', ' ', substr($type, 11));
    }
    if ($description !== '' && !str_contains(mb_strtolower($description), 'simul')) {
        return $description;
    }

    return ucfirst(str_replace('_', ' ', $type));
}

function dureeLisible(float $heures): string
{
    if ($heures >= 24) {
        $jours = $heures / 24;
        if (abs($jours - round($jours)) < 0.05) {
            $entier = (int) round($jours);

            return $entier . ' jour' . ($entier > 1 ? 's' : '');
        }

        return nombreFr($jours, 1) . ' j';
    }
    $total = (int) round($heures * 60);
    $h = intdiv($total, 60);
    $m = $total % 60;

    return $h . 'h ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'min';
}

function capDegres(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $phi1 = deg2rad($lat1);
    $phi2 = deg2rad($lat2);
    $delta = deg2rad($lon2 - $lon1);
    $y = sin($delta) * cos($phi2);
    $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($delta);
    $cap = rad2deg(atan2($y, $x));

    return fmod($cap + 360, 360);
}

/** @param list<array<string, mixed>> $points */
function distanceItineraireMetres(array $points): float
{
    $total = 0.0;
    for ($i = 1, $n = count($points); $i < $n; $i++) {
        $total += haversineMetres(
            (float) $points[$i - 1]['latitude'],
            (float) $points[$i - 1]['longitude'],
            (float) $points[$i]['latitude'],
            (float) $points[$i]['longitude']
        );
    }

    return $total;
}
