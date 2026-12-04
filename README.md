# Nuit de l'info 2026

Team ClaudeAvecUneMoustache

Ecole du Numérique by FGES

---
Robin Ludovic

Bakusa liliane 

BOGNINOU Bertrand 

FALL Modou 

---

# Liens

- Projet hébergé à cette adresse : https://nuitinfo26.ludovicrobin-dev.fr/
- Dépôt GIT : https://github.com/LudovicRobin10/nuit_info_2026.git


---

# Sujet principal

Sujet 2026 : le musée des réussites de l'humanité

## Défis

- CGI : https://www.nuitdelinfo.com/defis/01a231bc-3fea-7c6d-a36e-69908c2c7d69
  - Intégrez à votre projet de la Nuit de l'Info une fonctionnalité originale inspirée de l'univers du casino. Roulette, jetons, cartes, jackpot, bluff, probabilités... À vous de détourner ces mécaniques pour enrichir l'expérience de vos utilisateurs.
- BGH : https://www.nuitdelinfo.com/defis/01a22d88-5efb-7525-a26f-c1dae37cd544
  - toutes les infos doivent être vérifiables
- Decathlon  : https://www.nuitdelinfo.com/defis/01a1d3ab-7a58-7620-8e3b-b460b643ae18
  - Description Produit Caméléon (Smart description) 
- Cyberg
- Capgemini

---

# Présentation du projet

Le projet est un musée interactif des réussites de l'humanité, qui met en valeur des inventions et des avancées scientifiques, médicales et technologiques de 2006 à 2046. Les contenus sont organisés par catégories et prennent la forme de fiches documentées, avec leurs sources, leur année,  et leur statut de vérification.

## Cartes à collectionner et jetons

Chaque réussite est représentée par une carte. Les visiteurs peuvent consulter les fiches et, après connexion, acheter les cartes avec leurs jetons pour les ajouter à leur collection personnelle. Les achats sont enregistrés avec leur prix et leur date. Le solde est conservé dans le portefeuille du compte connecté ou, pour un visiteur anonyme, dans sa session. Des récompenses de jeu peuvent également faire gagner des jetons.

## Galerie 3D et casse-briques

- **Galerie 3D** : un parcours immersif dans les salles du musée, organisé par catégorie. Les œuvres affichées sont générées à partir des cartes et de leurs images ; le manifeste est construit côté serveur à partir des données du musée.
- **Casse-briques** : chaque salle correspond à une catégorie. En cassant les briques, le joueur révèle une carte et peut gagner des jetons en terminant une salle ou en découvrant une brique d'or.

## Structure du dépôt

L'application Symfony se trouve dans `sf/`.


## Préparer l'application

Depuis le dossier `sf/`, installez les dépendances, configurez `DATABASE_URL` dans `.env.local`, puis appliquez les migrations :

```bash
composer install
php bin/console doctrine:migrations:migrate
```

Pour charger les données du musée :

```bash
php bin/console doctrine:fixtures:load
```

Cette commande purge les données existantes par défaut. Pour ajouter les fixtures sans purger la base, utilisez `php bin/console doctrine:fixtures:load --append`.
