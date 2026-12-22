/* TRUFFES DU PARADIS — scripts
   Aucune dépendance, aucun script inline (compatible avec une CSP stricte). */
(function () {
  'use strict';

  document.documentElement.classList.add('js');

  var header = document.querySelector('.site-header');
  var toggle = document.querySelector('.nav-toggle');
  var menu = document.getElementById('menu');

  /* ---------- En-tête : fond plein après le hero ---------- */
  function onScroll() {
    if (!header) return;
    header.classList.toggle('is-solid', window.scrollY > 40);
  }
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Menu mobile ---------- */
  function setMenu(open) {
    if (!toggle || !menu) return;
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    menu.classList.toggle('is-open', open);
  }
  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });
    menu.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') setMenu(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setMenu(false);
    });
  }

  /* ---------- Photos manquantes : repli « Photographie à venir » ---------- */
  function markMissing(img) {
    var fig = img.closest('.media');
    if (fig) fig.classList.add('is-missing');
  }
  document.querySelectorAll('img').forEach(function (img) {
    if (img.complete && img.naturalWidth === 0) markMissing(img);
    img.addEventListener('error', function () { markMissing(img); });
  });

  /* ---------- Apparition au scroll ---------- */
  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------- Année du pied de page ---------- */
  var year = document.getElementById('annee');
  if (year) year.textContent = String(new Date().getFullYear());

  /* ---------- Formulaire de réservation ---------- */
  var form = document.getElementById('reservation-form');
  if (!form) return;

  var status = document.getElementById('form-status');
  var dateInput = document.getElementById('date');
  var submitBtn = form.querySelector('button[type="submit"]');

  // Date minimale = demain
  if (dateInput) {
    var t = new Date();
    t.setDate(t.getDate() + 1);
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    dateInput.min = t.getFullYear() + '-' + pad(t.getMonth() + 1) + '-' + pad(t.getDate());
  }

  function setStatus(msg, kind) {
    status.textContent = msg;
    status.className = 'form-status' + (kind ? ' is-' + kind : '');
  }

  function isSaturday(value) {
    var p = value.split('-');
    if (p.length !== 3) return false;
    var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    return d.getDay() === 6;
  }

  function validate() {
    var errors = [];
    Array.prototype.forEach.call(form.elements, function (el) {
      if (el.name) el.removeAttribute('aria-invalid');
    });
    function bad(id, msg) {
      var el = document.getElementById(id);
      el.setAttribute('aria-invalid', 'true');
      errors.push(msg);
    }
    var nom = form.nom.value.trim();
    var email = form.email.value.trim();
    var tel = form.telephone.value.trim();
    var date = form.date.value;
    var nb = parseInt(form.participants.value, 10);

    if (nom.length < 2) bad('nom', 'Indiquez votre nom et prénom.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) bad('email', 'Adresse e-mail invalide.');
    if (!/^[0-9+().\s-]{6,25}$/.test(tel)) bad('telephone', 'Numéro de téléphone invalide.');
    if (!date || !isSaturday(date)) bad('date', 'Choisissez un samedi.');
    if (!(nb >= 1 && nb <= 20)) bad('participants', 'Entre 1 et 20 participants.');
    return errors;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var errors = validate();
    if (errors.length) {
      setStatus(errors[0], 'error');
      var first = form.querySelector('[aria-invalid="true"]');
      if (first) first.focus();
      return;
    }

    submitBtn.disabled = true;
    setStatus('Envoi en cours…', '');

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (res) {
        return res.json().then(function (data) { return { ok: res.ok, data: data }; });
      })
      .then(function (r) {
        if (r.ok && r.data && r.data.ok) {
          form.reset();
          setStatus('Merci ! Votre demande a bien été envoyée. Yann vous recontactera pour la confirmer.', 'ok');
        } else {
          setStatus((r.data && r.data.error) || 'Une erreur est survenue. Réessayez ou appelez Yann.', 'error');
        }
      })
      .catch(function () {
        setStatus('Impossible d’envoyer la demande. Vérifiez votre connexion ou appelez Yann.', 'error');
      })
      .then(function () { submitBtn.disabled = false; });
  });
})();
