# Rapport de direction design — ImmoAfrica

**Date : 14 octobre 2026**  
**Objet :** définir une direction visuelle épurée, professionnelle et cohérente pour le Web, la PWA et l'application mobile.

## 1. Synthèse

ImmoAfrica a déjà les éléments d'une identité visuelle exploitable : fond ivoire, vert profond, bleu indigo, accent ocre, cartes claires, typographies Fraunces / Inter / IBM Plex Mono, distinction entre logement, activité professionnelle et événementiel. Les fiches d'annonce mettent aussi en avant le prix, la localisation indicative et l'inspection sans inventer de garanties.

Le principal problème n'est donc pas l'absence d'une palette, mais son application incomplète et l'inégalité de maturité des écrans :

- l'accueil Web se limite actuellement au nom, à une phrase et à un bouton de recherche ;
- la recherche et la fiche annonce ont déjà une base de composants et de styles ;
- la modération possède les fonctions et états essentiels, mais utilise une présentation très dense ;
- l'application mobile est encore un écran de démonstration Expo, sans parcours produit.

**Recommandation :** consolider l'identité déjà amorcée plutôt que repartir de zéro. Concevoir d'abord le parcours mobile de recherche et de consultation d'une annonce, puis décliner une interface Web cohérente et un espace d'administration distinct.

## 2. Produit et utilisateurs à servir

La plateforme accompagne au moins quatre besoins :

1. **Chercher un logement** et comprendre rapidement le coût réel, le quartier et les conditions.
2. **Trouver un local professionnel** ou un espace événementiel avec des filtres et libellés adaptés.
3. **Évaluer la confiance** : distinguer les faits vérifiés, les informations déclarées et les éléments encore indisponibles.
4. **Publier ou modérer une annonce** avec des étapes claires et des retours compréhensibles.

Le design doit rester utilisable sur écran étroit, avec une connexion lente ou interrompue, et par des personnes peu familières avec les outils numériques. Il doit afficher les montants en FCFA et privilégier des libellés simples en français, sans masquer les frais ni présenter une inspection comme une garantie juridique.

## 3. Direction visuelle proposée

### Positionnement

**« La recherche immobilière claire, locale et digne de confiance. »**

L'interface doit évoquer la fiabilité et l'accueil, sans imiter un portail immobilier générique ni surcharger les pages de badges, d'ombres ou de couleurs décoratives.

### Principes

- **Clarté avant décoration :** un titre principal, une action prioritaire et une hiérarchie de lecture stable par écran.
- **Confiance factuelle :** chaque badge doit correspondre à une donnée réelle de l'API ; séparer « inspecté », « déclaré » et « non disponible ».
- **Priorité au contenu :** photos, prix, quartier, repère descriptif, type et conditions visibles avant les détails secondaires.
- **Sobriété :** fonds chauds neutres, surfaces blanches, traits fins et une seule couleur d'action principale.
- **Conception mobile d'abord :** commandes atteignables au pouce, formulaires courts, filtres repliables, chargement progressif.
- **Résilience :** états hors ligne, chargement, résultat vide, erreur et reprise doivent être dessinés au même niveau que l'état normal.

### Palette à consolider

Les couleurs ci-dessous prolongent les variables déjà présentes dans `web/src/app/globals.css`. Elles doivent être vérifiées avec un contrôle de contraste avant adoption finale.

| Rôle | Couleur existante | Usage conseillé |
|---|---|---|
| Fond principal | Ivoire `#FBF9F6` | Fond général, éviter les grandes surfaces gris froid |
| Surface | Blanc `#FFFFFF` | Cartes, panneaux et formulaires |
| Action / confiance | Vert forêt `#145C46` | CTA principal, lien actif, focus, état positif |
| Classe professionnelle | Indigo `#2B3A67` | Repères de catégorie « Business », informations secondaires |
| Événementiel / accent | Ocre `#C98A2B` | Accent ponctuel, jamais comme couleur de texte faible contraste |
| Alerte / refus | Terre cuite `#B5502E` | Erreur, risque ou action destructive avec texte explicite |
| Texte principal | `#1C1B19` | Titres et contenu principal |
| Texte secondaire | `#5B6169` | Métadonnées et explications |
| Bordure discrète | `#ECE7DF` | Séparateurs et contours de cartes |

Règle d'usage : le vert reste la couleur primaire de marque et d'action. L'indigo et l'ocre signalent des catégories, pas des actions concurrentes. Les états ne doivent jamais être indiqués par la couleur seule.

### Typographie

- **Inter** pour l'interface, les formulaires, les paragraphes et la navigation.
- **Fraunces** avec parcimonie pour les titres éditoriaux et les titres importants d'annonce.
- **IBM Plex Mono** uniquement pour les prix, scores et données chiffrées lorsque l'alignement facilite la comparaison.
- Éviter les textes d'interface en capitales, les paragraphes trop petits et les longues lignes.
- Uniformiser l'intégration : les polices sont chargées dans le layout, mais les règles globales et la configuration Tailwind utilisent encore des familles de repli différentes. Le résultat visuel doit employer effectivement les polices annoncées.

## 4. Architecture recommandée des écrans

### A. Accueil Web

Transformer l'écran actuel en point d'entrée utile, sans en faire une page marketing longue :

1. **En-tête compact :** logo/nom, Recherche, Publier une annonce, connexion ou compte.
2. **Zone de recherche principale :** « Que recherchez-vous ? », catégories Logement / Professionnel / Événementiel, lieu, budget facultatif et bouton « Rechercher ».
3. **Accès rapides par ville :** Douala, Yaoundé, Kribi, uniquement si ces destinations sont réellement prises en charge par les données.
4. **Bloc confiance court :** expliquer l'inspection, le repère descriptif et les informations de prix, sans promesse absolue.
5. **Annonces récentes ou sélectionnées :** cartes cohérentes avec les résultats de recherche, seulement si l'API fournit des données.
6. **Pied de page :** aide, règles de publication, confidentialité et contact.

Ne pas ajouter de statistiques, témoignages, logos partenaires ou compteurs fictifs pour « remplir » la page.

### B. Recherche et résultats

- Garder le choix de catégorie, mais rendre les libellés constants partout (par exemple « Logement », « Professionnel », « Événementiel » plutôt que mélanger « Ménage », « Business » et « Évènement »).
- Afficher la recherche texte et le lieu avant les filtres secondaires.
- Montrer les filtres actifs sous forme de puces supprimables avec une action « Effacer les filtres ».
- Afficher le nombre de résultats quand il est fourni par l'API, puis les résultats dans une grille/listing lisible.
- En mobile, placer la carte derrière un bouton ou un onglet « Carte / Liste », plutôt que réduire la liste à une demi-largeur.
- Conserver la carte comme amélioration, jamais comme unique moyen d'identifier le quartier : certaines annonces reposent sur un repère textuel.
- Prévoir explicitement : chargement avec squelettes, aucun résultat avec invitation à élargir les critères, erreur avec réessai, et mode hors ligne avec date de dernière mise à jour.

### C. Carte de résultat

Ordre recommandé :

1. photo avec ratio constant et placeholder neutre ;
2. catégorie et éventuel état d'inspection factuel ;
3. titre sur au plus deux lignes ;
4. repère ou quartier + ville ;
5. prix et période, avec FCFA visibles ;
6. surface ou attributs utiles réellement disponibles.

Réserver « En avant » aux annonces dont le boost est fourni par l'API. Ne pas faire du score d'inspection un badge de certification ; fournir son contexte et sa date sur la fiche.

### D. Fiche annonce

- Galerie photo propre, avec nombre d'images et navigation accessible ; ne pas laisser une image vide dominer quand aucune photo n'est disponible.
- En-tête avec titre, catégorie, localisation et prix clairement hiérarchisés.
- Distinguer loyer/prix, charges, dépôt et périodicité. Ne pas fusionner ou masquer ces montants.
- Présenter le repère descriptif en premier lorsque disponible, puis quartier et ville.
- Ajouter une section confiance/inspection qui expose le score, sa date et ses limites, ou un état « inspection non disponible ».
- Rendre la description et les équipements faciles à parcourir avec sous-titres.
- Prévoir une action de contact uniquement si le parcours API est disponible ; ne pas afficher un bouton non fonctionnel.
- Sur mobile, garder l'action principale accessible sans cacher le prix ni recouvrir le contenu.

### E. Publication et modération

- Expliquer le parcours de publication avec étapes nommées, progression, sauvegarde brouillon et erreurs près du champ concerné.
- Pour l'administration, séparer visuellement la file, le détail et les actions. Afficher le SLA comme donnée lisible et priorisée, avec état textuel, temps écoulé et restant.
- Grouper les motifs de risque sans stigmatiser le propriétaire ; présenter les preuves et les actions de décision séparément.
- Avant rejet ou demande de correction, demander une confirmation et un motif/message clair.
- Afficher les états vides, échec de chargement, accès refusé et décision enregistrée.
- Conserver cette interface sobre et fonctionnelle, mais distincte de l'expérience destinée aux chercheurs.

### F. Application mobile

Le dépôt contient actuellement l'écran de démarrage Expo par défaut. Avant de concevoir les détails, définir les parcours prioritaires :

1. accueil/recherche ;
2. résultats et filtres ;
3. fiche et contact ;
4. connexion/inscription ;
5. publication, si le périmètre mobile le confirme.

Créer d'abord un prototype basse fidélité des trois premiers parcours. Réutiliser les mêmes libellés, catégories, prix, règles de confiance et états hors ligne que le Web ; ne pas tenter de recopier les composants Web pixel par pixel.

## 5. Système de composants et règles d'interface

Construire une petite bibliothèque, pas un framework interne :

- `Button` : primaire, secondaire, lien et destructif ; états focus, attente et désactivé.
- `TextField` / `Select` : label persistant, aide, erreur et valeurs accessibles.
- `ListingCard` : variantes liste, grille et compact partageant les mêmes données et hiérarchie.
- `Badge` : catégories et états avec libellé textuel.
- `Price` : FCFA, charges, dépôt et période rendus uniformément.
- `InspectionSummary` : score, date, catégories et état indisponible.
- `EmptyState`, `ErrorState`, `LoadingSkeleton` et `OfflineNotice`.
- `AdminSlaBadge` : état textuel cohérent avec les règles SLA.

Échelle initiale à tester en maquette :

- conteneur de lecture : 64–72 rem ;
- grille Web : 12 colonnes, gouttière régulière ; une colonne sur mobile ;
- espace : base de 4 px, valeurs privilégiées de 8, 12, 16, 24, 32 et 48 px ;
- rayons : 8–12 px pour contrôles, 12–16 px pour cartes ; réserver les formes très arrondies aux puces et boutons ;
- cibles tactiles : viser au moins 44 × 44 px ;
- largeur de texte : environ 65–75 caractères par ligne.

## 6. Accessibilité, performance et contexte d'usage

- Contraste vérifié selon WCAG 2.2 AA pour le texte et les contrôles.
- Navigation complète au clavier, focus visible, ordre de tabulation logique et labels accessibles.
- Utiliser les titres dans l'ordre, les vrais boutons/liens et des messages d'erreur annoncés aux lecteurs d'écran.
- Ne pas transmettre une information uniquement par couleur, carte ou icône.
- Respecter `prefers-reduced-motion`; animations rares et courtes.
- Images dimensionnées et optimisées ; chargement différé des photos secondaires ; placeholders sobres.
- Limiter les animations, scripts tiers et médias automatiques ; ne jamais lancer de vidéo automatiquement.
- Évaluer les écrans sur mobile étroit et réseau lent ; tester au minimum une connexion simulée 3G et les états hors ligne existants.
- Fournir un retour explicite après chaque action (recherche, filtre, enregistrement, décision admin).

## 7. Irritants observés dans l'implémentation actuelle

1. **Accueil trop vide :** la page d'entrée ne permet pas encore de démarrer une recherche directement.
2. **Identité typographique incohérente :** Fraunces, Inter et IBM Plex Mono sont chargées, mais les règles globales déclarent aussi Arial/Helvetica et Geist. Il faut choisir une seule source de vérité.
3. **Vocabulaire de catégorie dispersé :** les libellés visibles diffèrent entre composants ; créer un dictionnaire unique validé avec le métier.
4. **Composants/formulaires denses :** les filtres sont concentrés dans une longue ligne JSX et les contrôles gagneraient en espacement, structure et labels explicites.
5. **Carte omniprésente en grand écran :** la recherche peut mieux hiérarchiser la liste ; en mobile, le basculement liste/carte est préférable.
6. **Responsive mobile à confirmer visuellement :** cartes, filtres étendus, galerie et panneau admin doivent être testés sur de vraies tailles d'écran.
7. **Mobile non conçu :** l'application est encore un scaffold, ce qui représente un chantier produit distinct, pas simplement une adaptation de couleurs.
8. **Thème sombre à clarifier :** ne pas garder un bloc `prefers-color-scheme` partiel si l'interface ne prend pas en charge le thème sombre complet ; vérifier que les variables de fond, de texte et de typographie sont définies et effectivement utilisées.

Ces constats concernent la conception et la cohérence visuelle. Ils ne signifient pas que les parcours métier ou les endpoints correspondants sont tous finalisés.

## 8. Plan de conception et livraison

### Phase 1 — Décisions et inventaire

- Valider les noms métier des catégories et les faits qui peuvent être présentés comme vérifiés.
- Lister les champs réellement disponibles sur résultats et fiche ; bannir les contenus fictifs.
- Choisir la cible principale de lancement (mobile Web, Web desktop, ou les deux) et les breakpoints.
- Décider explicitement si le thème sombre est hors périmètre initial.

### Phase 2 — Maquettes basse fidélité

Maquetter les parcours : accueil → recherche → résultats → fiche → contact ; puis publication et modération. Inclure états normal, vide, erreur, chargement et hors ligne.

### Phase 3 — Kit visuel

Créer les tokens couleurs/typographie/espacement, puis les composants principaux. Contrôler contraste et rendu sur les appareils cibles avant d'appliquer le kit à toutes les pages.

### Phase 4 — Implémentation priorisée

1. corriger les incohérences de tokens et typographie ;
2. concevoir l'en-tête, le pied de page et l'accueil ;
3. améliorer résultats, filtres et carte mobile ;
4. finir la fiche annonce et ses états ;
5. rendre le panneau admin plus lisible ;
6. réaliser l'expérience mobile après validation du périmètre.

### Phase 5 — Recette design

- revue à 360, 390, 768, 1024 et 1440 px ;
- parcours clavier et lecteur d'écran sur les écrans prioritaires ;
- vérification contraste, tailles tactiles et zoom ;
- tests de chargement lent, erreur API, résultats vides et consultation hors ligne ;
- revue avec quelques utilisateurs cibles du Cameroun, en demandant d'accomplir des tâches et non seulement de donner une opinion esthétique.

## 9. Critères de réussite

Le design peut être considéré prêt pour une première livraison lorsque :

- un nouvel utilisateur comprend en quelques secondes où chercher et comment choisir le type de bien ;
- prix, périodicité, charges, dépôt et localisation sont repérables sans interprétation ;
- la liste et la fiche gardent une hiérarchie claire sur mobile ;
- les informations de confiance sont exactes, datées si nécessaire et sans promesse non prouvée ;
- les écrans chargement, vide, erreur et hors ligne sont conçus et testés ;
- les mêmes couleurs, typographies, espacements, catégories et libellés sont réutilisés sur Web et mobile ;
- les contrôles d'accessibilité et de performance sont documentés, pas seulement jugés à l'œil.

## 10. Conclusion

La meilleure voie vers un ImmoAfrica épuré et professionnel est une **refonte progressive et systématique**, pas un changement décoratif massif. Conserver l'ivoire et le vert forêt comme base, uniformiser réellement les polices et les libellés, donner à l'accueil une fonction de recherche immédiate, puis concevoir mobile d'abord les résultats et la fiche. La confiance doit rester la signature du produit : visible, compréhensible et strictement limitée aux faits réellement vérifiés.
