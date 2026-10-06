# Collecte, en UN seul fichier, tout ce dont j''ai besoin pour le Lot 6B-2.
# A lancer depuis le dossier du projet Laravel (celui qui contient artisan) :
#   powershell -ExecutionPolicy Bypass -File tools\collect-6B2-inputs.ps1
# Le fichier produit (inputs_6B2.txt) ne contient QUE du code et des noms de colonnes - pas de .env.
# Relis-le rapidement avant de me le transmettre.

$out = Join-Path (Get-Location) 'inputs_6B2.txt'
Set-Content -Path $out -Encoding utf8 -Value "# Entrees Lot 6B-2 - genere le $(Get-Date -Format 'yyyy-MM-dd HH:mm')"

$names = 'EscrowService.php','LeaseController.php','RentPaymentController.php','Lease.php','RentPayment.php','PaymentPolicy.php','Payment.php'
Get-ChildItem -Path app -Recurse -File | Where-Object { $names -contains $_.Name } | ForEach-Object {
    Add-Content -Path $out -Encoding utf8 -Value "`n===== $($_.FullName) ====="
    Add-Content -Path $out -Encoding utf8 -Value (Get-Content $_.FullName -Raw)
}

Add-Content -Path $out -Encoding utf8 -Value "`n===== routes : lignes utiles ====="
Select-String -Path routes\*.php -Pattern 'lease|rent|payment|escrow|agent' | ForEach-Object {
    Add-Content -Path $out -Encoding utf8 -Value $_.ToString()
}

Add-Content -Path $out -Encoding utf8 -Value "`n===== php artisan schedule:list ====="
php artisan schedule:list 2>&1 | Add-Content -Path $out -Encoding utf8

Add-Content -Path $out -Encoding utf8 -Value "`n===== colonnes des tables ====="
php artisan db:dump-columns payments leases rent_payments applications listings agent_listings agent_mandates 2>&1 | Add-Content -Path $out -Encoding utf8

Write-Host "Fichier genere : $out"
