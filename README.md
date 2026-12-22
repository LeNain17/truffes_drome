# Truffes du Paradis — site autonome

Site statique (HTML/CSS/JS) + un petit script PHP pour le formulaire. Aucune dépendance, aucun framework, aucune ressource externe.

## Arborescence

```
index.html              page principale (textes à modifier ici)
mentions-legales.html   modèle à compléter
confidentialite.html    modèle à compléter
contact.php             traitement sécurisé du formulaire (PHP 8.1+)
.htaccess               HTTPS, en-têtes de sécurité, protection des fichiers (Apache)
robots.txt, sitemap.xml
css/style.css           couleurs et polices : variables en haut du fichier
js/main.js              menu, animations, envoi du formulaire
images/                 vos photos (voir images/LISEZ-MOI.txt)
fonts/                  polices auto-hébergées + licences
```

## Identité visuelle

| Couleur | Variable | Usage |
|---|---|---|
| `#F5F2EA` Ivoire | `--ivoire` | fonds clairs, titres sur fond sombre, champs du formulaire |
| `#292C23` Brun truffe | `--brun` | en-tête, section terroir, pied de page, textes |
| `#62694D` Olive | `--olive` | horaires du programme, boutons |
| `#E7E3D8` Pierre | `--pierre` | fonds en alternance, emplacements photo |
| `#FFFCF5` Clair | `--clair` | champ actif du formulaire, pages légales |

Typographies : **Cormorant Garamond** (titres) et **Outfit** (texte), polices libres (licence OFL) hébergées dans `fonts/` : aucun appel à Google Fonts. Les licences sont incluses.

Tout se règle en haut de `css/style.css`.

## Mise en ligne (checklist)

1. Remplacez **VOTRE-DOMAINE.fr** dans : `index.html`, `contact.php`, `robots.txt`, `sitemap.xml`.
2. Dans `contact.php`, renseignez `DESTINATAIRE`, `EXPEDITEUR` (adresse de votre domaine) et `DOMAINE`.
3. Remplacez le numéro `00 00 00 00 00` / `+33000000000` dans `index.html`.
4. Ajoutez vos photos dans `images/` (noms dans `images/LISEZ-MOI.txt`).
5. Complétez `mentions-legales.html` et `confidentialite.html` (zones surlignées).
6. Hébergement : PHP 8.1+ et Apache (OVH, o2switch, IONOS, Hostinger… conviennent). Activez le certificat HTTPS (Let's Encrypt, gratuit) avant d'envoyer les fichiers.
7. Envoyez tout le contenu du dossier à la racine du site (FTP/SFTP).
8. Testez : formulaire (vous devez recevoir le mail), puis https://securityheaders.com et https://observatory.mozilla.org.

## Test en local

```
php -S localhost:8000
```
puis http://localhost:8000 (le formulaire ne pourra pas envoyer de mail en local ; la validation, elle, fonctionne).

## Sécurité : ce qui est en place

- HTTPS forcé + HSTS.
- Content-Security-Policy stricte : aucun script/style inline, rien de tiers. Si vous ajoutez Google Maps, YouTube, des statistiques ou une police externe, il faudra autoriser explicitement le domaine concerné dans `.htaccess`.
- Anti-clickjacking, anti-sniffing MIME, Referrer-Policy, Permissions-Policy, COOP/CORP.
- Pas de listing de dossiers ; fichiers sensibles et autres scripts PHP inaccessibles.
- Formulaire : POST uniquement, contrôle de l'origine, champ piège anti-robots, limite de 5 demandes/heure/IP (IP hachée), validation stricte côté serveur (e-mail, téléphone, samedi à venir, 1 à 20 personnes), neutralisation de l'injection d'en-têtes e-mail, corps du mail en texte brut, aucune donnée stockée.
- Pas de cookie, pas de traceur, polices système : pas de bandeau cookies nécessaire tant que vous n'ajoutez pas d'outil de mesure.

## Ce que ça ne remplace pas

- Mots de passe forts et 2FA sur l'hébergeur et la boîte mail ; mises à jour de PHP côté hébergeur.
- Si vous recevez du spam malgré le champ piège : ajoutez un captcha respectueux de la vie privée (Cloudflare Turnstile, hCaptcha) et autorisez son domaine dans la CSP.
- La validation juridique des mentions légales / politique de confidentialité.
- Une sauvegarde régulière des fichiers.
