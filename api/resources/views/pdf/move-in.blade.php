<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>État des lieux d’entrée — ImmoAfrica</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #1C1B19; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 14px; margin-top: 18px; }
        td { padding: 3px 0; vertical-align: top; }
        .label { color: #5B6169; width: 200px; }
        .photo { width: 46%; margin: 0 2% 12px 0; display: inline-block; }
        .footer { margin-top: 24px; font-size: 10px; color: #5B6169; }
    </style>
</head>
<body>
    <h1>État des lieux d’entrée</h1>
    <table>
        <tr><td class="label">Bien</td><td>{{ $lease->listing->title }}, {{ $lease->listing->neighborhood }}, {{ $lease->listing->city }}</td></tr>
        <tr><td class="label">Bailleur</td><td>{{ $lease->landlord->name }}</td></tr>
        <tr><td class="label">Locataire</td><td>{{ $lease->tenant->name }}</td></tr>
        <tr><td class="label">Clés remises le</td><td>{{ $lease->keys_handed_over_at->translatedFormat('d F Y à H:i') }}</td></tr>
    </table>
    <h2>Observations</h2>
    <p>{!! nl2br(e($lease->move_in_notes ?: 'Aucune observation.')) !!}</p>
    <h2>Photos</h2>
    @forelse ($photos as $photo)
        <img class="photo" src="{{ $photo }}" alt="">
    @empty
        <p>Aucune photo.</p>
    @endforelse
    @if ($missing_photos > 0)
        <p>{{ $missing_photos }} photo(s) ne sont plus disponibles.</p>
    @endif
    <p class="footer">Document saisi par le bailleur à la remise des clés. ImmoAfrica n’est pas partie au bail.</p>
</body>
</html>
