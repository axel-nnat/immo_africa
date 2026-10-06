<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Quittance de loyer — ImmoAfrica</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #1C1B19; }
        h1 { font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td { padding: 4px 0; }
        .label { color: #5B6169; width: 200px; }
        .fcfa { font-weight: bold; }
    </style>
</head>
<body>
    <h1>Quittance de loyer — ImmoAfrica</h1>
    <table>
        <tr><td class="label">Bailleur</td><td>{{ $landlord_name }}</td></tr>
        <tr><td class="label">Locataire</td><td>{{ $tenant_name }}</td></tr>
        <tr><td class="label">Bien</td><td>{{ $listing_title ?? 'Non renseigné' }}{{ $listing_quartier ? ', '.$listing_quartier : '' }}{{ $listing_ville ? ', '.$listing_ville : '' }}</td></tr>
        <tr><td class="label">Mois</td><td>Mois {{ $payment->month_number }} du bail</td></tr>
        <tr><td class="label">Échéance</td><td>{{ $payment->due_date->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="label">Loyer</td><td class="fcfa">{{ number_format($payment->rent_amount, 0, ',', ' ') }} FCFA</td></tr>
        @if($payment->charges_amount)
        <tr><td class="label">Charges</td><td class="fcfa">{{ number_format($payment->charges_amount, 0, ',', ' ') }} FCFA</td></tr>
        @endif
        <tr><td class="label">Payé le</td><td>{{ optional($payment->paid_at)->translatedFormat('d F Y à H:i') }}</td></tr>
    </table>
    <p style="margin-top:20px;font-size:10px;color:#A9A39A;">
        Document généré automatiquement par ImmoAfrica, intermédiaire de confiance — pas partie au bail.
    </p>
</body>
</html>
