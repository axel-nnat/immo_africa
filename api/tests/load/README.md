# Tests de charge backend

Ces scripts restent optionnels et ne contactent aucun fournisseur externe.

```powershell
cd C:\wamp64\www\immoafricatest\immoafrica\api
php artisan migrate:fresh --seed
.\tests\load\smoke-endpoints.ps1 -BaseUrl http://127.0.0.1:8000
```

Le script mesure un échantillon séquentiel des endpoints `search`, `listings/{id}` et
`bookings`. Il produit les p50/p95 et échoue si le p95 dépasse 1 000 ms. Les résultats
dépendent de la machine WAMP et ne constituent pas une SLO de production.
