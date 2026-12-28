<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Contrat de bail — ImmoAfrica</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #1C1B19; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 14px; margin-top: 18px; border-bottom: 1px solid #ECE7DF; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        td { padding: 3px 0; vertical-align: top; }
        .label { color: #5B6169; width: 220px; }
        .fcfa { font-weight: bold; }
        .footer { margin-top: 24px; font-size: 10px; color: #A9A39A; }
    </style>
</head>
<body>
    <h1>Contrat de bail — ImmoAfrica</h1>
    <p>Conforme à la loi n°77/016 régissant les rapports entre bailleurs et locataires au Cameroun.</p>

    <h2>1. Identité des parties</h2>
    <table>
        <tr><td class="label">Bailleur (propriétaire)</td><td>{{ $landlord_name }} — {{ $landlord_phone }}</td></tr>
        <tr><td class="label">Locataire</td><td>{{ $tenant_name }} — {{ $tenant_phone }}</td></tr>
    </table>
    <p style="font-size:10px;color:#5B6169;">{{ $identities_verified
        ? 'L’identité et le téléphone des deux parties ont été vérifiés par ImmoAfrica avant la signature.'
        : 'Le téléphone des deux parties a été vérifié par ImmoAfrica. L’identité d’au moins une partie n’est pas encore vérifiée.' }}</p>

    <h2>2. Description du bien</h2>
    <table>
        <tr><td class="label">Bien</td><td>{{ $listing_title ?? 'Non renseigné' }}</td></tr>
        <tr><td class="label">Type</td><td>{{ $listing_property_type ?? 'Non renseigné' }}</td></tr>
        <tr><td class="label">Localisation</td><td>{{ $listing_city ?? '' }}{{ $listing_neighborhood ? ', '.$listing_neighborhood : '' }}</td></tr>
        @if($listing_landmark)
        <tr><td class="label">Repère</td><td>{{ $listing_landmark }}</td></tr>
        @endif
    </table>

    <h2>3. Loyer et charges</h2>
    <table>
        <tr><td class="label">Loyer mensuel</td><td class="fcfa">{{ number_format($monthly_rent, 0, ',', ' ') }} FCFA / mois</td></tr>
        <tr><td class="label">Charges locatives</td><td class="fcfa">{{ $monthly_charges !== null ? number_format($monthly_charges, 0, ',', ' ').' FCFA / mois' : 'Aucune charge séparée' }}</td></tr>
        <tr><td class="label">Dépôt de garantie (caution)</td><td class="fcfa">{{ number_format($deposit_amount, 0, ',', ' ') }} FCFA — conservé sous séquestre pendant toute la durée du bail</td></tr>
    </table>

    <h2>4. Durée et renouvellement</h2>
    <table>
        <tr><td class="label">Date d'entrée</td><td>{{ \Illuminate\Support\Carbon::parse($starts_at)->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="label">Durée</td><td>{{ $duration_months }} mois, renouvelable</td></tr>
        <tr><td class="label">Fin de la période en cours</td><td>{{ \Illuminate\Support\Carbon::parse($ends_at)->translatedFormat('d F Y') }}</td></tr>
    </table>

    <h2>5. Préavis de résiliation</h2>
    <table>
        <tr><td class="label">Préavis locataire</td><td>{{ $tenant_notice_days }} jours</td></tr>
        <tr><td class="label">Préavis propriétaire</td><td>{{ $landlord_notice_days }} jours</td></tr>
    </table>

    <h2>6. Conditions de restitution de la caution</h2>
    <p>Un état des lieux de sortie, documenté par photos horodatées, précède la restitution intégrale
    de la caution sous 7 jours maximum, sauf déduction justifiée par des dommages constatés et
    photographiés. En cas de désaccord, la médiation ImmoAfrica intervient avant tout recours au
    Tribunal de Première Instance du lieu du bien.</p>

    <h2>7. Séquestre</h2>
    <p>Le premier loyer et la caution transitent par un compte séquestre, jamais par un
    compte ImmoAfrica ou personnel. La caution reste bloquée pendant toute la durée du bail. Le
    loyer n'est débloqué au bailleur qu'après confirmation de la remise des clés sur la plateforme.</p>

    <p style="margin-top:24px;">Signé électroniquement sur la plateforme ImmoAfrica le
    {{ \Illuminate\Support\Carbon::parse($signed_at)->translatedFormat('d F Y à H:i') }}.</p>

    <div class="footer">
        ImmoAfrica agit comme intermédiaire de confiance, non comme partie au présent contrat de bail.
        Document généré automatiquement — Lease #{{ $lease->id }}.
    </div>
</body>
</html>
