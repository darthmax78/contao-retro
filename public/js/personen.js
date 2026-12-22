/*
 * darthmax78/contao-retro – Persönlichkeiten (retro_personen, rg-46)
 * Filtert das Kachelraster beim Tippen und beim Wechsel von Rolle oder Status.
 * Ohne Skript bleibt die Leiste verborgen (CSS: .rp-filter zeigt erst mit .is-bereit)
 * und alle Kacheln sind sichtbar. Mehrere Elemente auf einer Seite und mehrfaches
 * Einbinden des Skripts sind kein Problem.
 */
(function () {
  'use strict';

  function einrichten(block) {
    if (block.hasAttribute('data-rp-bereit')) {
      return;
    }
    block.setAttribute('data-rp-bereit', '');

    var leiste = block.querySelector('.rp-filter');
    var raster = block.querySelector('.rp-raster');

    if (!leiste || !raster) {
      return;
    }

    var kacheln = Array.prototype.slice.call(raster.querySelectorAll('.rp-kachel'));
    var suche = leiste.querySelector('.rp-suche');
    var rolle = leiste.querySelector('.rp-wahl-rolle');
    var status = leiste.querySelector('.rp-wahl-status');
    var zaehler = leiste.querySelector('.rp-zaehler');
    var leer = block.querySelector('.rp-leer');

    function filtern() {
      var text = suche ? suche.value.trim().toLowerCase() : '';
      var gewaehlteRolle = rolle ? rolle.value : '';
      var gewaehlterStatus = status ? status.value : '';
      var sichtbar = 0;

      kacheln.forEach(function (kachel) {
        var rollen = (kachel.getAttribute('data-rollen') || '').split(' ');
        var passt =
          (text === '' || (kachel.getAttribute('data-suche') || '').indexOf(text) !== -1) &&
          (gewaehlteRolle === '' || rollen.indexOf(gewaehlteRolle) !== -1) &&
          (gewaehlterStatus === '' || kachel.getAttribute('data-status') === gewaehlterStatus);

        kachel.hidden = !passt;

        if (passt) {
          sichtbar++;
        }
      });

      if (zaehler) {
        zaehler.textContent = sichtbar === kacheln.length
          ? kacheln.length + (kacheln.length === 1 ? ' Person' : ' Personen')
          : sichtbar + ' von ' + kacheln.length;
      }

      if (leer) {
        leer.hidden = sichtbar > 0;
      }
    }

    if (suche) {
      suche.addEventListener('input', filtern);
    }
    if (rolle) {
      rolle.addEventListener('change', filtern);
    }
    if (status) {
      status.addEventListener('change', filtern);
    }

    leiste.classList.add('is-bereit');
    filtern();
  }

  function start() {
    Array.prototype.forEach.call(document.querySelectorAll('.rp-block'), einrichten);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
