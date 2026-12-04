(function () {
  var source = document.getElementById("itineraire-carte");
  var conteneur = document.getElementById("globe");
  if (!source || !conteneur || !window.Cesium) {
    if (conteneur) {
      conteneur.textContent = "Le globe Cesium n'a pas pu être chargé.";
    }
    return;
  }

  var Cesium = window.Cesium;
  var donnees = JSON.parse(source.textContent || "{}");
  var couches = { trace: true, noms: true, robots: true };

  var viewer = new Cesium.Viewer(conteneur, {
    animation: false,
    timeline: false,
    baseLayerPicker: false,
    geocoder: false,
    navigationHelpButton: false,
    fullscreenButton: false,
    infoBox: false,
    selectionIndicator: false,
    sceneModePicker: false,
    homeButton: false,
    baseLayer: new Cesium.ImageryLayer(
      new Cesium.UrlTemplateImageryProvider({
        url: "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}",
        credit: "Imagerie Esri, Maxar, Earthstar Geographics",
        maximumLevel: 16,
      })
    ),
    terrainProvider: new Cesium.EllipsoidTerrainProvider(),
  });

  viewer.scene.globe.baseColor = Cesium.Color.fromCssColorString("#163024");
  viewer.cesiumWidget.creditContainer.style.fontSize = "10px";
  var controle = viewer.scene.screenSpaceCameraController;
  controle.minimumZoomDistance = 30;
  controle.maximumZoomDistance = 400000;
  controle.zoomFactor = 3;
  controle.inertiaZoom = 0.82;
  controle.enableCollisionDetection = false;

  function image(svg) {
    return "data:image/svg+xml;charset=UTF-8," + encodeURIComponent(svg);
  }

  var marcheur =
    '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="64" viewBox="0 0 48 64">' +
    '<circle cx="24" cy="12" r="9" fill="#d6ef55" stroke="#16200d" stroke-width="3"/>' +
    '<path d="M10 30c0-6 6-9 14-9s14 3 14 9v6H32l1 22h-7l-2-16-2 16h-7l1-22H10v-6z" fill="#d6ef55" stroke="#16200d" stroke-width="3" stroke-linejoin="round"/>' +
    "</svg>";
  var dessinRobot =
    '<svg xmlns="http://www.w3.org/2000/svg" width="52" height="40" viewBox="0 0 52 40">' +
    '<rect x="8" y="12" width="36" height="16" rx="4" fill="#d6ef55" stroke="#16200d" stroke-width="2.4"/>' +
    '<circle cx="16" cy="30" r="4" fill="#16200d"/><circle cx="36" cy="30" r="4" fill="#16200d"/>' +
    '<rect x="18" y="5" width="16" height="8" rx="2" fill="#f4f7f2" stroke="#16200d" stroke-width="2"/>' +
    "</svg>";
  var dessinRobotAlerte =
    '<svg xmlns="http://www.w3.org/2000/svg" width="52" height="40" viewBox="0 0 52 40">' +
    '<rect x="8" y="12" width="36" height="16" rx="4" fill="#ffb4b4" stroke="#3d1515" stroke-width="2.4"/>' +
    '<circle cx="16" cy="30" r="4" fill="#3d1515"/><circle cx="36" cy="30" r="4" fill="#3d1515"/>' +
    '<rect x="18" y="5" width="16" height="8" rx="2" fill="#fff4f4" stroke="#3d1515" stroke-width="2"/>' +
    "</svg>";
  var tente =
    '<svg xmlns="http://www.w3.org/2000/svg" width="56" height="48" viewBox="0 0 56 48">' +
    '<path d="M4 44 L28 6 L52 44 Z" fill="#f4f7f2"/>' +
    '<path d="M28 6 L28 44 M18 44 L28 22 L38 44" fill="none" stroke="#16200d" stroke-width="2.4" stroke-linejoin="round"/>' +
    "</svg>";
  function drapeau(couleur) {
    return (
      '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="56" viewBox="0 0 48 56">' +
      '<path d="M12 4 v48" stroke="#f4f7f2" stroke-width="3" stroke-linecap="round"/>' +
      '<path d="M14 8 h26 l-8 9 8 9 H14 Z" fill="' + couleur + '"/>' +
      "</svg>"
    );
  }
  var etape =
    '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28">' +
    '<path d="M14 2 L26 14 L14 26 L2 14 Z" fill="#f4f7f2" stroke="#16200d" stroke-width="2"/>' +
    "</svg>";

  function libelle(nom) {
    return String(nom || "")
      .replace(/\s*\([^)]*\)/g, "")
      .replace(/\s+ficti(f|fs|ve|ves)/gi, "")
      .replace(/\s+simul[eé]e?s?/gi, "")
      .trim();
  }

  function nombre(valeur) {
    return Number(valeur).toFixed(5).replace(".", ",");
  }

  function puce(lot) {
    var explorateur = lot.explorateur;
    var coord = document.getElementById("carte-coord");
    var suite = document.getElementById("carte-suite");
    if (!coord || !suite) {
      return;
    }
    coord.replaceChildren();
    if (!explorateur) {
      var vide = document.createElement("em");
      vide.textContent = "Position indisponible";
      coord.appendChild(vide);
    } else {
      var lat = document.createElement("em");
      var lon = document.createElement("em");
      lat.textContent = nombre(Math.abs(explorateur.latitude)) + "° " + (explorateur.latitude >= 0 ? "N" : "S");
      lon.textContent = nombre(Math.abs(explorateur.longitude)) + "° " + (explorateur.longitude >= 0 ? "E" : "O");
      coord.append(lat, lon);
    }
    if (lot.prochaine && lot.prochaine.nom) {
      var ligne = "Vers " + libelle(lot.prochaine.nom);
      if (lot.prochaine.distance_m != null) {
        var metres = Number(lot.prochaine.distance_m);
        ligne += " · " + (metres >= 1000 ? (metres / 1000).toFixed(1).replace(".", ",") + " km" : Math.round(metres) + " m");
      }
      suite.textContent = ligne;
    }
  }

  function tracer(positions, largeur, matiere) {
    if (!couches.trace || positions.length < 2) {
      return;
    }
    viewer.entities.add({
      polyline: {
        positions: positions,
        width: largeur,
        material: matiere,
        clampToGround: true,
      },
    });
  }

  function voler(longitude, latitude, hauteur) {
    var cible = Cesium.Cartesian3.fromDegrees(longitude, latitude);
    viewer.camera.flyToBoundingSphere(new Cesium.BoundingSphere(cible, 8), {
      duration: 0.85,
      offset: new Cesium.HeadingPitchRange(0, Cesium.Math.toRadians(-48), hauteur),
    });
  }

  function etiquette(texte, couleur, decalageY, options) {
    options = options || {};
    var label = {
      text: texte,
      font: "600 12px Segoe UI, sans-serif",
      show: couches.noms,
      fillColor: Cesium.Color.fromCssColorString(couleur || "#ffffff"),
      showBackground: true,
      backgroundColor: Cesium.Color.fromCssColorString("#101614").withAlpha(0.86),
      pixelOffset: new Cesium.Cartesian2(options.x || 0, decalageY),
      horizontalOrigin: options.origine === "gauche" ? Cesium.HorizontalOrigin.RIGHT : options.origine === "droite" ? Cesium.HorizontalOrigin.LEFT : Cesium.HorizontalOrigin.CENTER,
      verticalOrigin: Cesium.VerticalOrigin.BOTTOM,
      disableDepthTestDistance: Number.POSITIVE_INFINITY,
    };
    if (options.pres) {
      label.distanceDisplayCondition = new Cesium.DistanceDisplayCondition(0, options.pres);
    }
    return label;
  }

  function pointExact(couleur, taille) {
    return {
      pixelSize: taille,
      color: Cesium.Color.fromCssColorString(couleur),
      outlineColor: Cesium.Color.fromCssColorString("#101614"),
      outlineWidth: 2,
      disableDepthTestDistance: Number.POSITIVE_INFINITY,
    };
  }

  function dessiner(lot) {
    viewer.entities.removeAll();
    var trace = [];
    (lot.points || []).forEach(function (point) {
      var latitude = Number(point.latitude);
      var longitude = Number(point.longitude);
      if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
        return;
      }
      var cartesien = Cesium.Cartesian3.fromDegrees(longitude, latitude);
      trace.push(cartesien);
      var importance = point.importance || "normale";
      var role = point.role || "etape";
      var visuel = { image: image(etape), largeur: 18, hauteur: 18 };
      var couleurPoint = "#f4f7f2";
      if (role === "camp") {
        visuel = { image: image(tente), largeur: 34, hauteur: 30 };
      } else if (importance === "critique") {
        visuel = { image: image(drapeau("#ff8d8d")), largeur: 40, hauteur: 46 };
        couleurPoint = "#ff8d8d";
      } else if (importance === "haute" || role === "balise") {
        visuel = { image: image(drapeau("#d6ef55")), largeur: 34, hauteur: 40 };
        couleurPoint = "#d6ef55";
      } else if (importance === "basse") {
        visuel = { image: image(etape), largeur: 14, hauteur: 14 };
      }
      var nom = libelle(point.nom);
      var pres = importance === "haute" || role === "camp" ? 0 : 2200;
      var cote = {};
      if (role === "camp") {
        pres = 1600;
      }
      if (point.moment === "prochaine" || role === "balise") {
        cote = { x: 18, origine: "droite" };
      }
      cote.pres = pres;
      var marque = etiquette(nom, importance === "critique" ? "#ffb4b4" : "#ffffff", -visuel.hauteur - 4, cote);
      viewer.entities.add({
        id: point.id,
        position: cartesien,
        point: pointExact(couleurPoint, importance === "haute" ? 9 : 6),
        billboard: {
          image: visuel.image,
          width: visuel.largeur,
          height: visuel.hauteur,
          verticalOrigin: Cesium.VerticalOrigin.BOTTOM,
          disableDepthTestDistance: Number.POSITIVE_INFINITY,
        },
        label: marque,
      });
    });

    if (trace.length > 1 && couches.trace) {
      var coupe = 0;
      (lot.points || []).forEach(function (point, index) {
        if (point.moment === "passee" || point.moment === "proche") {
          coupe = index;
        }
      });
      var deja = trace.slice(0, coupe + 1);
      var suiteTrace = trace.slice(coupe);
      viewer.entities.add({
        corridor: {
          positions: trace,
          width: 70,
          material: Cesium.Color.fromCssColorString("#d6ef55").withAlpha(0.28),
          cornerType: Cesium.CornerType.ROUNDED,
        },
      });
      tracer(trace, 8, Cesium.Color.fromCssColorString("#101614").withAlpha(0.72));
      tracer(deja, 4, Cesium.Color.fromCssColorString("#efe6d4").withAlpha(0.9));
      tracer(suiteTrace, 4.5, Cesium.Color.fromCssColorString("#d6ef55"));
    }

    var explorateur = lot.explorateur;
    if (explorateur && Number.isFinite(Number(explorateur.latitude)) && Number.isFinite(Number(explorateur.longitude))) {
      var la = Number(explorateur.latitude);
      var lo = Number(explorateur.longitude);
      viewer.entities.add({
        id: "explorateur",
        name: "Explorateur",
        position: Cesium.Cartesian3.fromDegrees(lo, la),
        point: pointExact("#d6ef55", 11),
        billboard: {
          image: image(marcheur),
          width: 38,
          height: 50,
          verticalOrigin: Cesium.VerticalOrigin.BOTTOM,
          disableDepthTestDistance: Number.POSITIVE_INFINITY,
        },
        label: etiquette("Explorateur", "#d6ef55", -72),
      });
      if (couches.trace && lot.prochaine && Number.isFinite(Number(lot.prochaine.latitude))) {
        tracer(
          [
            Cesium.Cartesian3.fromDegrees(lo, la),
            Cesium.Cartesian3.fromDegrees(Number(lot.prochaine.longitude), Number(lot.prochaine.latitude)),
          ],
          3,
          new Cesium.PolylineDashMaterialProperty({
            color: Cesium.Color.WHITE,
            dashLength: 16,
          })
        );
      }
    }

    (lot.robots || []).forEach(function (robot, index) {
      if (!couches.robots || !robot.sur_le_terrain) {
        return;
      }
      var latitude = Number(robot.latitude);
      var longitude = Number(robot.longitude);
      if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
        return;
      }
      var critique = robot.importance === "critique";
      var taille = critique ? 46 : robot.importance === "haute" ? 40 : 34;
      var texte = robot.nom + " · " + (robot.libelle || "");
      if (!robot.fiable) {
        texte += " · dernière position";
      }
      viewer.entities.add({
        id: "robot-" + robot.id,
        position: Cesium.Cartesian3.fromDegrees(longitude, latitude),
        point: pointExact(critique ? "#ff8d8d" : "#d6ef55", critique ? 12 : 8),
        billboard: {
          image: image(critique ? dessinRobotAlerte : dessinRobot),
          width: taille,
          height: Math.round(taille * 0.76),
          verticalOrigin: Cesium.VerticalOrigin.BOTTOM,
          disableDepthTestDistance: Number.POSITIVE_INFINITY,
        },
        label: etiquette(texte, critique ? "#ffb4b4" : "#d6ef55", -18 - index * 18, {
          x: index % 2 === 0 ? 16 : -16,
          origine: index % 2 === 0 ? "droite" : "gauche",
          pres: critique ? 1800 : 1400,
        }),
      });
    });

    (lot.balises || []).forEach(function (balise) {
      var latitude = Number(balise.latitude);
      var longitude = Number(balise.longitude);
      if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
        return;
      }
      var critique = balise.importance === "critique";
      viewer.entities.add({
        id: "balise-" + balise.id,
        position: Cesium.Cartesian3.fromDegrees(longitude, latitude),
        point: pointExact(critique ? "#ff8d8d" : "#ffd27a", critique ? 12 : 9),
        billboard: {
          image: image(drapeau(critique ? "#ff8d8d" : "#ffd27a")),
          width: critique ? 40 : 32,
          height: critique ? 46 : 38,
          verticalOrigin: Cesium.VerticalOrigin.BOTTOM,
          disableDepthTestDistance: Number.POSITIVE_INFINITY,
        },
        label: etiquette(critique ? "Alerte" : "Signal", critique ? "#ffb4b4" : "#ffe3b0", critique ? -52 : -44, { pres: 1800 }),
      });
    });
    puce(lot);
  }

  function cadrer() {
    if (viewer.entities.values.length === 0) {
      voler(15.3, -24.75, 180000);
      return;
    }
    viewer.flyTo(viewer.entities, {
      duration: 0.9,
      offset: new Cesium.HeadingPitchRange(0, Cesium.Math.toRadians(-50), 6500),
    });
  }

  function centrerExplorateur() {
    var explorateur = donnees.explorateur;
    if (!explorateur) {
      cadrer();
      return;
    }
    voler(Number(explorateur.longitude), Number(explorateur.latitude), 380);
  }

  dessiner(donnees);
  cadrer();

  document.querySelectorAll("[data-couche]").forEach(function (bouton) {
    bouton.addEventListener("click", function () {
      var cle = bouton.getAttribute("data-couche");
      couches[cle] = !couches[cle];
      bouton.setAttribute("aria-pressed", couches[cle] ? "true" : "false");
      dessiner(donnees);
    });
  });

  document.querySelectorAll("[data-zoom]").forEach(function (bouton) {
    bouton.addEventListener("click", function () {
      var action = bouton.getAttribute("data-zoom");
      var hauteur = viewer.camera.positionCartographic.height;
      var pas = Math.max(35, Math.min(hauteur * 0.55, 90000));
      if (action === "plus") {
        viewer.camera.zoomIn(pas);
      } else if (action === "moins") {
        viewer.camera.zoomOut(pas);
      } else if (action === "moi") {
        centrerExplorateur();
      } else {
        cadrer();
      }
    });
  });

  var liste = document.getElementById("lieux-carte");
  if (liste) {
    liste.addEventListener("click", function (evenement) {
      var bouton = evenement.target.closest("[data-lat]");
      if (!bouton) {
        return;
      }
      voler(Number(bouton.getAttribute("data-lon")), Number(bouton.getAttribute("data-lat")), Number(bouton.getAttribute("data-haut")) || 800);
    });
  }

  var adresse = conteneur.getAttribute("data-maj");
  if (adresse) {
    window.setInterval(function () {
      fetch(adresse, { cache: "no-store" })
        .then(function (reponse) {
          return reponse.ok ? reponse.json() : null;
        })
        .then(function (lot) {
          if (!lot || !lot.simulation) {
            return;
          }
          donnees = lot;
          dessiner(lot);
        })
        .catch(function () {});
    }, 12000);
  }
})();
