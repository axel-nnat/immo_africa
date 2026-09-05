<?php

namespace Database\Seeders;

use App\Models\InspectionCriterion;
use Illuminate\Database\Seeder;

/**
 * Les 47 critères d'inspection (Tome II 2.2), sourcés et justifiés dans
 * etape2-lot2c-47-criteres-normes-universalite.md (docs/decisions/0011).
 * 21/47 s'appuient sur une norme réellement internationale (ISO/IEC/ONU/
 * OMS), 20/47 sur une pratique documentée mais non normée, 8 sur une
 * norme européenne dont le principe est jugé transposable, 2 sur le RICS
 * Red Book (utilisé hors Europe), 1 (n°7) signalé honnêtement comme
 * contextuel plutôt qu'universel strict.
 *
 * Idempotent : upsert par `number`, relançable sans dupliquer.
 */
class InspectionCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->criteria() as $index => $criterion) {
            InspectionCriterion::updateOrCreate(
                ['number' => $criterion['number']],
                [...$criterion, 'display_order' => $index + 1],
            );
        }
    }

    /**
     * @return list<array{number:int,category:string,label:string,normative_basis:?string,universality_rationale:string}>
     */
    private function criteria(): array
    {
        return [
            // ---- 1. Emplacement et quartier — 20 % (9 critères) ----
            ['number' => 1, 'category' => 'emplacement_quartier', 'label' => 'Proximité des commerces de première nécessité',
                'normative_basis' => 'Indicateur ISO 37120 (villes et communautés durables — accès aux services de proximité)',
                'universality_rationale' => 'ISO 37120 est un standard international, pas européen, conçu pour comparer des villes sur tous les continents.'],
            ['number' => 2, 'category' => 'emplacement_quartier', 'label' => 'Proximité des établissements scolaires',
                'normative_basis' => 'ISO 37120, indicateur « éducation »',
                'universality_rationale' => "Même norme, même portée mondiale. L'accès à l'école est un facteur de valorisation documenté partout, pas une spécificité occidentale."],
            ['number' => 3, 'category' => 'emplacement_quartier', 'label' => 'Proximité des centres de santé',
                'normative_basis' => 'Lignes directrices OMS sur le logement et la santé (2018)',
                'universality_rationale' => "L'OMS formule ces recommandations pour tous ses États membres — la référence la plus universellement applicable sur ce sujet précis."],
            ['number' => 4, 'category' => 'emplacement_quartier', 'label' => 'Réputation et niveau de sécurité perçu du quartier',
                'normative_basis' => "Pas de norme codifiée unique — pratique d'expertise immobilière courante (RICS Red Book)",
                'universality_rationale' => 'La perception du risque influence le prix sur tous les marchés immobiliers connus, même sans instrument de mesure unique.'],
            ['number' => 5, 'category' => 'emplacement_quartier', 'label' => "Exposition au risque d'inondation",
                'normative_basis' => 'Directive européenne 2007/60/CE comme référence codifiée ; principes repris par le Cadre de Sendai (ONU, 2015)',
                'universality_rationale' => 'Le Cadre de Sendai est signé par la quasi-totalité des pays du monde — rien de spécifiquement européen ici.'],
            ['number' => 6, 'category' => 'emplacement_quartier', 'label' => 'Niveau de calme / densité du secteur',
                'normative_basis' => 'Lien indirect avec EN ISO 1996 (bruit environnemental, norme conjointe ISO/CEN)',
                'universality_rationale' => 'La gêne sonore comme facteur de dévalorisation est documentée sur tous les marchés immobiliers étudiés.'],
            ['number' => 7, 'category' => 'emplacement_quartier', 'label' => 'Proximité des lieux de culte',
                'normative_basis' => 'Pas de norme — critère culturel et social',
                'universality_rationale' => "Pertinence réelle mais contextuelle plutôt qu'universelle stricte : très présent au Cameroun et en Afrique de l'Ouest, moins systématique ailleurs. Signalé honnêtement comme la ligne la moins universelle du référentiel."],
            ['number' => 8, 'category' => 'emplacement_quartier', 'label' => "Proximité des bassins d'emploi",
                'normative_basis' => 'ISO 37120, indicateur « emploi »',
                'universality_rationale' => 'Même norme internationale que les critères 1 et 2.'],
            ['number' => 9, 'category' => 'emplacement_quartier', 'label' => 'Dynamisme du marché local (évolution des prix, taux de vacance)',
                'normative_basis' => "RICS Red Book (référentiel d'évaluation utilisé dans plus de 100 pays)",
                'universality_rationale' => 'Le RICS est explicitement conçu comme transposable hors du Royaume-Uni, y compris en Afrique subsaharienne.'],

            // ---- 2. Sécurité et surveillance — 18 % (8 critères) ----
            ['number' => 10, 'category' => 'securite_surveillance', 'label' => 'Présence de gardiennage',
                'normative_basis' => 'Pas de norme — pratique universelle',
                'universality_rationale' => "Existe comme facteur de sécurité perçue sur tous les marchés résidentiels, du Cameroun à l'Amérique latine en passant par l'Asie du Sud-Est."],
            ['number' => 11, 'category' => 'securite_surveillance', 'label' => "Clôture / mur d'enceinte en bon état",
                'normative_basis' => 'Pas de norme unique — pratique de construction courante',
                'universality_rationale' => 'Universel comme dispositif physique de sécurité, indépendamment du climat ou du continent.'],
            ['number' => 12, 'category' => 'securite_surveillance', 'label' => 'Éclairage extérieur nocturne',
                'normative_basis' => 'EN 13201 (éclairage public, norme européenne)',
                'universality_rationale' => "La norme est européenne, mais le principe (l'éclairage réduit le sentiment d'insécurité) est documenté dans des études urbaines sur tous les continents."],
            ['number' => 13, 'category' => 'securite_surveillance', 'label' => "Proximité d'un poste de police / commissariat",
                'normative_basis' => "Pas de norme — pratique universelle d'évaluation sécuritaire",
                'universality_rationale' => "Critère utilisé dans toutes les grilles d'évaluation immobilière connues, quel que soit le pays."],
            ['number' => 14, 'category' => 'securite_surveillance', 'label' => 'Vidéosurveillance des parties communes',
                'normative_basis' => 'Encadrement légal européen (RGPD) pour le traitement des données, mais pratique elle-même mondiale',
                'universality_rationale' => "La technologie et son usage en immobilier se retrouvent partout — seul l'encadrement juridique varie selon les pays."],
            ['number' => 15, 'category' => 'securite_surveillance', 'label' => "Contrôle d'accès (portail sécurisé, digicode)",
                'normative_basis' => 'Pas de norme unique',
                'universality_rationale' => "Pratique universelle de sécurisation d'un bien, indépendante du contexte réglementaire local."],
            ['number' => 16, 'category' => 'securite_surveillance', 'label' => "Historique d'incidents signalés sur le bien ou le quartier",
                'normative_basis' => "Pas de norme — pratique d'expertise (due diligence immobilière)",
                'universality_rationale' => "Toute transaction immobilière sérieuse, sur tout continent, intègre un minimum de vérification de l'historique du bien."],
            ['number' => 17, 'category' => 'securite_surveillance', 'label' => 'Qualité des dispositifs anti-intrusion (serrures, grilles)',
                'normative_basis' => "EN 1627 (résistance à l'effraction, norme européenne)",
                'universality_rationale' => "La norme est européenne, mais mesurer objectivement la résistance physique à l'effraction est transposable à n'importe quel contexte."],

            // ---- 3. État du bâtiment — 20 % (10 critères) ----
            ['number' => 18, 'category' => 'etat_batiment', 'label' => 'Année de construction',
                'normative_basis' => 'Pas de norme — donnée factuelle',
                'universality_rationale' => 'Universel par nature, aucune dépendance géographique.'],
            ['number' => 19, 'category' => 'etat_batiment', 'label' => 'État et étanchéité de la toiture',
                'normative_basis' => 'DTU 40 (France) pour la méthode de contrôle',
                'universality_rationale' => "L'étanchéité d'une toiture est une exigence physique universelle — chaque pays a son équivalent du DTU, même sans norme unifiée mondiale."],
            ['number' => 20, 'category' => 'etat_batiment', 'label' => "Conformité de l'installation électrique",
                'normative_basis' => 'IEC 60364',
                'universality_rationale' => "La norme la plus solide de toute la liste sur le plan de l'universalité : la CEI est une organisation véritablement mondiale, 60364 est reprise ou adaptée dans la majorité des pays, y compris au Cameroun via des normes dérivées."],
            ['number' => 21, 'category' => 'etat_batiment', 'label' => 'État du réseau de plomberie',
                'normative_basis' => 'EN 806 (Europe) / ISO 21003',
                'universality_rationale' => 'La version ISO existe précisément parce que le sujet dépasse le cadre européen.'],
            ['number' => 22, 'category' => 'etat_batiment', 'label' => 'Fissures structurelles / état des murs et fondations',
                'normative_basis' => "Eurocodes (EN 1990-1999) pour la méthode d'évaluation structurelle",
                'universality_rationale' => "Les Eurocodes sont européens dans leur nom, mais les principes de génie civil qu'ils codifient sont enseignés et appliqués dans les écoles d'ingénieurs du monde entier."],
            ['number' => 23, 'category' => 'etat_batiment', 'label' => 'Qualité des peintures et finitions intérieures',
                'normative_basis' => "Pas de norme — critère d'entretien visuel",
                'universality_rationale' => "Universel comme indicateur d'entretien général du bien, sans dépendance normative."],
            ['number' => 24, 'category' => 'etat_batiment', 'label' => "Risque d'humidité ascensionnelle et de moisissures",
                'normative_basis' => 'Lignes directrices OMS sur le logement et la santé (2018)',
                'universality_rationale' => "Même source que le critère 3 — l'OMS traite explicitement l'humidité comme facteur de risque sanitaire du logement pour tous ses pays membres."],
            ['number' => 25, 'category' => 'etat_batiment', 'label' => 'État des portes et fenêtres (isolation, sécurité)',
                'normative_basis' => 'EN 14351 (Europe)',
                'universality_rationale' => "Norme européenne, mais le principe d'évaluation (étanchéité, résistance) est transposable sans dépendre de cette norme précise."],
            ['number' => 26, 'category' => 'etat_batiment', 'label' => 'Présence de risques structurels visibles (affaissement, fissures profondes)',
                'normative_basis' => 'Pas de norme unique — pratique de diagnostic bâtiment',
                'universality_rationale' => 'Universel comme point de contrôle visuel dans tout diagnostic immobilier sérieux.'],
            ['number' => 27, 'category' => 'etat_batiment', 'label' => 'Conformité aux règles de construction locales / permis de construire',
                'normative_basis' => 'Règlement européen sur les produits de construction (305/2011) comme référence-cadre',
                'universality_rationale' => 'Chaque pays a son équivalent réglementaire — le principe (respecter les règles locales de construction) est universel, même si le texte cité est européen.'],

            // ---- 4. Équipements et services — 22 % (10 critères) ----
            ['number' => 28, 'category' => 'equipements_services', 'label' => "Accès à l'eau courante en continu",
                'normative_basis' => "Objectif de développement durable n°6 (ONU) — accès à l'eau potable",
                'universality_rationale' => 'Un des ODD les plus universellement reconnus, avec des indicateurs suivis sur tous les continents.'],
            ['number' => 29, 'category' => 'equipements_services', 'label' => "Présence d'une solution de secours électrique (groupe électrogène, onduleur)",
                'normative_basis' => 'Pas de norme — pratique adaptée aux réseaux instables',
                'universality_rationale' => "Particulièrement pertinent en Afrique subsaharienne, mais la redondance énergétique est un critère de qualité reconnu partout où le réseau électrique n'est pas garanti 24h/24."],
            ['number' => 30, 'category' => 'equipements_services', 'label' => 'Connectivité internet (fibre, 4G/5G)',
                'normative_basis' => "Indicateurs de l'Union internationale des télécommunications (UIT, agence de l'ONU) sur l'accès numérique",
                'universality_rationale' => "L'UIT couvre 193 États membres — la connectivité comme critère de valorisation immobilière est désormais documentée sur tous les continents."],
            ['number' => 31, 'category' => 'equipements_services', 'label' => 'Climatisation ou ventilation adaptée au climat local',
                'normative_basis' => 'Pas de norme unique — critère de confort adapté au contexte',
                'universality_rationale' => "Le principe (adapter le bien au climat local) est universel, même si la solution technique varie totalement d'un continent à l'autre."],
            ['number' => 32, 'category' => 'equipements_services', 'label' => "Présence d'une piscine ou d'un espace de loisirs",
                'normative_basis' => 'Pas de norme — critère de confort, non essentiel',
                'universality_rationale' => 'Critère de confort réel dans les inventaires immobiliers haut de gamme sur tous les continents, sans caractère indispensable.'],
            ['number' => 33, 'category' => 'equipements_services', 'label' => 'Parking ou espace de stationnement sécurisé',
                'normative_basis' => 'Pas de norme unique',
                'universality_rationale' => 'Universel comme critère de commodité, indépendant du contexte géographique.'],
            ['number' => 34, 'category' => 'equipements_services', 'label' => 'Fonctionnalité de la cuisine équipée',
                'normative_basis' => "Pas de norme — critère d'usage",
                'universality_rationale' => "Universel comme point de contrôle d'un logement habitable."],
            ['number' => 35, 'category' => 'equipements_services', 'label' => "Nombre et état des salles de bain / accès à l'assainissement",
                'normative_basis' => 'ODD 6 (ONU) — assainissement',
                'universality_rationale' => "Même source onusienne que le critère 28 — l'assainissement de base est un indicateur suivi mondialement."],
            ['number' => 36, 'category' => 'equipements_services', 'label' => 'Espace extérieur privatif (balcon, cour, jardin)',
                'normative_basis' => 'Pas de norme — critère de qualité de vie',
                'universality_rationale' => 'Universel comme facteur de valorisation, documenté dans les études immobilières sur tous les continents.'],
            ['number' => 37, 'category' => 'equipements_services', 'label' => "Accès à l'eau chaude",
                'normative_basis' => 'Pas de norme unique — critère de confort adapté au climat',
                'universality_rationale' => "Moins critique en climat tropical qu'en climat tempéré, mais reste un point de contrôle standard dans toute grille d'inspection, quel que soit le pays."],

            // ---- 5. Environnement et cadre de vie — 10 % (5 critères) ----
            ['number' => 38, 'category' => 'environnement_cadre_vie', 'label' => 'Niveau sonore ambiant',
                'normative_basis' => 'EN ISO 1996 (norme conjointe ISO/CEN, donc internationale, pas seulement européenne)',
                'universality_rationale' => "Le « ISO » dans le nom de la norme n'est pas cosmétique : norme co-développée pour une application mondiale."],
            ['number' => 39, 'category' => 'environnement_cadre_vie', 'label' => "Présence d'espaces verts à proximité",
                'normative_basis' => 'Ligne directrice OMS 2016 sur les espaces verts urbains',
                'universality_rationale' => "L'OMS recommande un accès minimal aux espaces verts pour tous ses pays membres — le lien logement/santé mentale est étudié sur tous les continents."],
            ['number' => 40, 'category' => 'environnement_cadre_vie', 'label' => "Qualité de l'air perçue ou mesurée",
                'normative_basis' => "Directive européenne 2008/50/CE (qualité de l'air ambiant) et lignes directrices mondiales de l'OMS sur la qualité de l'air (2021)",
                'universality_rationale' => "Double ancrage volontaire : la directive européenne est un exemple de mise en œuvre réglementaire, mais les lignes directrices OMS 2021 sont explicitement conçues pour s'appliquer partout dans le monde."],
            ['number' => 41, 'category' => 'environnement_cadre_vie', 'label' => 'Propreté générale des abords',
                'normative_basis' => "Pas de norme — critère d'observation directe",
                'universality_rationale' => 'Universel comme point de contrôle visuel, sans dépendance normative.'],
            ['number' => 42, 'category' => 'environnement_cadre_vie', 'label' => 'Régularité de la collecte des déchets',
                'normative_basis' => 'ODD 11.6 (ONU) — gestion des déchets urbains',
                'universality_rationale' => "Encore un indicateur ODD suivi par les Nations Unies sur l'ensemble des pays membres."],

            // ---- 6. Accessibilité et transport — 10 % (5 critères) ----
            ['number' => 43, 'category' => 'accessibilite_transport', 'label' => "État de la voirie d'accès au bien",
                'normative_basis' => "Pas de norme unique — critère d'observation",
                'universality_rationale' => 'Universel comme point de contrôle physique, indépendant du réseau routier local.'],
            ['number' => 44, 'category' => 'accessibilite_transport', 'label' => 'Disponibilité de moyens de transport (moto-taxi, taxi, bus)',
                'normative_basis' => 'Pas de norme — adapté au contexte local de mobilité',
                'universality_rationale' => "Le principe (la mobilité disponible influence la valeur d'un bien) est universel, même si le moyen de transport concret varie totalement d'un pays à l'autre."],
            ['number' => 45, 'category' => 'accessibilite_transport', 'label' => "Distance au centre-ville ou au pôle d'activité principal",
                'normative_basis' => 'ISO 37120, indicateur « transport »',
                'universality_rationale' => 'Même norme internationale que les critères 1, 2 et 8.'],
            ['number' => 46, 'category' => 'accessibilite_transport', 'label' => 'Accès à des transports en commun structurés',
                'normative_basis' => 'ISO 37120, indicateur « mobilité urbaine »',
                'universality_rationale' => 'Idem — même norme internationale.'],
            ['number' => 47, 'category' => 'accessibilite_transport', 'label' => 'Praticabilité de l\'accès en saison des pluies (drainage de la voirie)',
                'normative_basis' => 'Cadre de Sendai (ONU) pour la résilience climatique',
                'universality_rationale' => 'Critère particulièrement critique en zone tropicale, mais le principe de résilience aux aléas climatiques est reconnu par la quasi-totalité des pays signataires du Cadre de Sendai — pas une spécificité camerounaise isolée.'],
        ];
    }
}
