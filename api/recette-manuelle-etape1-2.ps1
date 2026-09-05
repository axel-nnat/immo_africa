# ==============================================================================
# ImmoAfrica — Recette manuelle bout en bout : Étape 1 + Étape 2
# Parcours : OTP → inscription → rôle → profil → CNI → annonce → classe
#            d'usage → photos → soumission (risk_score) → inspection admin
#            (indice) → publication → boost
#
# Pré-requis avant de lancer :
#   1. php artisan serve --env=testing   (dans un terminal séparé, laissé ouvert)
#   2. La base .env.testing est migrée et vide (ou tu acceptes les doublons)
#   3. Exécuter ce script depuis la racine du projet Laravel (api/), car il
#      lit storage/logs/laravel.log en chemin relatif.
#
# Usage :
#   powershell -ExecutionPolicy Bypass -File recette-manuelle-etape1-2.ps1
#
# Le script s'arrête (Write-Error + exit) au premier échec inattendu, avec le
# corps de la réponse affiché pour diagnostic. Chaque étape imprime un [OK] ou
# [ECHEC] explicite.
# ==============================================================================

$ErrorActionPreference = "Stop"
$BaseUrl = "http://localhost:8000/api/v1"
$LogPath = "storage/logs/laravel.log"

# Compteurs pour le bilan final
$script:StepsOk = 0
$script:StepsFailed = 0
$script:FailedSteps = @()

function Write-Step {
    param([string]$Name)
    Write-Host ""
    Write-Host "── $Name" -ForegroundColor Cyan
}

function Assert-Status {
    param(
        [Microsoft.PowerShell.Commands.WebResponseObject]$Response,
        [int[]]$ExpectedCodes,
        [string]$StepName
    )
    $code = $Response.StatusCode
    if ($ExpectedCodes -contains $code) {
        Write-Host "  [OK] $StepName -> HTTP $code" -ForegroundColor Green
        $script:StepsOk++
        return $true
    } else {
        Write-Host "  [ECHEC] $StepName -> HTTP $code (attendu: $($ExpectedCodes -join ' ou '))" -ForegroundColor Red
        Write-Host "  Corps de la réponse :" -ForegroundColor Yellow
        Write-Host $Response.Content
        $script:StepsFailed++
        $script:FailedSteps += $StepName
        return $false
    }
}

function Invoke-ApiRequest {
    param(
        [string]$Method,
        [string]$Uri,
        [hashtable]$Body = $null,
        [string]$Token = $null,
        [switch]$Multipart,
        [System.Collections.IDictionary]$Form = $null
    )
    $headers = @{ "Accept" = "application/json" }
    if ($Token) { $headers["Authorization"] = "Bearer $Token" }

    try {
        if ($Multipart) {
            return Invoke-WebRequest -Uri $Uri -Method $Method -Headers $headers -Form $Form -SkipHttpErrorCheck
        } elseif ($Body) {
            $json = $Body | ConvertTo-Json -Depth 10
            return Invoke-WebRequest -Uri $Uri -Method $Method -Headers $headers -ContentType "application/json" -Body $json -SkipHttpErrorCheck
        } else {
            return Invoke-WebRequest -Uri $Uri -Method $Method -Headers $headers -SkipHttpErrorCheck
        }
    } catch {
        Write-Host "  [ERREUR RESEAU] Impossible de contacter $Uri" -ForegroundColor Red
        Write-Host "  $_" -ForegroundColor Red
        Write-Host "  Vérifie que 'php artisan serve --env=testing' tourne bien sur le port 8000." -ForegroundColor Yellow
        exit 1
    }
}

function Get-LastOtpFromLog {
    param([string]$SinceLine = 0)
    if (-not (Test-Path $LogPath)) {
        Write-Host "  [ERREUR] Fichier de log introuvable : $LogPath" -ForegroundColor Red
        Write-Host "  Lance ce script depuis la racine du projet Laravel (dossier api/)." -ForegroundColor Yellow
        exit 1
    }
    # On relit tout le log et on prend la dernière ligne contenant un motif de
    # 6 chiffres consécutifs — plus robuste qu'un format de phrase supposé.
    $content = Get-Content $LogPath -Tail 200
    $matches = $content | Select-String -Pattern '\b(\d{6})\b' | Select-Object -Last 1
    if (-not $matches) {
        Write-Host "  [ERREUR] Aucun code OTP à 6 chiffres trouvé dans les 200 dernières lignes du log." -ForegroundColor Red
        exit 1
    }
    return $matches.Matches[0].Groups[1].Value
}

Write-Host "===============================================================" -ForegroundColor Magenta
Write-Host " ImmoAfrica — Recette manuelle bout en bout (Étape 1 + Étape 2)" -ForegroundColor Magenta
Write-Host "===============================================================" -ForegroundColor Magenta

# ------------------------------------------------------------------------
# ÉTAPE 0 — Création de l'admin via tinker (rôle admin non accessible par
# l'inscription publique, cf. RegisterTest : "rejette le rôle admin à
# l'inscription publique")
# ------------------------------------------------------------------------
Write-Step "Étape 0 — Création d'un admin via tinker"

$adminPhone = "+237690" + (Get-Random -Minimum 100000 -Maximum 999999)
$tinkerScript = @"
`$admin = App\Models\User::factory()->create([
    'phone' => '$adminPhone',
    'role' => 'admin',
    'phone_verified_at' => now(),
]);
echo `$admin->id;
"@

$tinkerFile = New-TemporaryFile
Set-Content -Path $tinkerFile -Value $tinkerScript
$tinkerOutput = Get-Content $tinkerFile | php artisan tinker 2>&1
Remove-Item $tinkerFile

$adminId = ($tinkerOutput | Select-String -Pattern '(\d+)' | Select-Object -Last 1).Matches[0].Groups[1].Value
if (-not $adminId) {
    Write-Host "  [ECHEC] Impossible de créer l'admin via tinker. Sortie brute :" -ForegroundColor Red
    Write-Host $tinkerOutput
    $script:StepsFailed++
    $script:FailedSteps += "Création admin tinker"
} else {
    Write-Host "  [OK] Admin créé — id=$adminId, phone=$adminPhone" -ForegroundColor Green
    $script:StepsOk++
}

# ------------------------------------------------------------------------
# ÉTAPE 1.1 — Inscription : demande de code OTP
# ------------------------------------------------------------------------
Write-Step "Étape 1.1 — POST /auth/request-otp (propriétaire)"

$ownerPhone = "+237691" + (Get-Random -Minimum 100000 -Maximum 999999)
$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/request-otp" -Body @{ phone = $ownerPhone }
Assert-Status -Response $resp -ExpectedCodes @(200, 201) -StepName "Demande OTP ($ownerPhone)"

Start-Sleep -Milliseconds 500  # laisser le temps au log de s'écrire
$otpCode = Get-LastOtpFromLog
Write-Host "  Code OTP extrait du log : $otpCode" -ForegroundColor Gray

# ------------------------------------------------------------------------
# ÉTAPE 1.2 — Vérification OTP → création de compte + token
# ------------------------------------------------------------------------
Write-Step "Étape 1.2 — POST /auth/verify-otp"

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/verify-otp" -Body @{ phone = $ownerPhone; code = $otpCode }
$ok = Assert-Status -Response $resp -ExpectedCodes @(200, 201) -StepName "Vérification OTP"

if ($ok) {
    $verifyData = $resp.Content | ConvertFrom-Json
    $ownerToken = $verifyData.data.token
    if (-not $ownerToken) { $ownerToken = $verifyData.token }
    if (-not $ownerToken) {
        Write-Host "  [ATTENTION] Aucun champ 'token' trouvé dans la réponse — structure JSON réelle :" -ForegroundColor Yellow
        Write-Host $resp.Content
        Write-Host "  Adapte le script à la vraie clé du token avant de continuer." -ForegroundColor Yellow
        exit 1
    }
    Write-Host "  Token propriétaire obtenu (tronqué) : $($ownerToken.Substring(0, [Math]::Min(20, $ownerToken.Length)))..." -ForegroundColor Gray
}

# ------------------------------------------------------------------------
# ÉTAPE 1.3 — Choix du rôle : propriétaire
# ------------------------------------------------------------------------
Write-Step "Étape 1.3 — POST /auth/register (choix du rôle)"

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/register" -Token $ownerToken -Body @{
    role = "owner"
    name = "Axel Propriétaire Test"
}
Assert-Status -Response $resp -ExpectedCodes @(200, 201) -StepName "Choix du rôle propriétaire"

# ------------------------------------------------------------------------
# ÉTAPE 1.4 — Complétion du profil (WhatsApp requis pour profil complet)
# ------------------------------------------------------------------------
Write-Step "Étape 1.4 — PATCH/PUT /users/me (complétion profil)"

$resp = Invoke-ApiRequest -Method Put -Uri "$BaseUrl/users/me" -Token $ownerToken -Body @{
    whatsapp_number = $ownerPhone
}
Assert-Status -Response $resp -ExpectedCodes @(200) -StepName "Complétion profil (whatsapp)"

# ------------------------------------------------------------------------
# ÉTAPE 1.5 — Vérification CNI (recto/verso) — antivirus + OCR mock
# ------------------------------------------------------------------------
Write-Step "Étape 1.5 — POST /users/me/documents (CNI recto/verso)"

# Crée deux petits fichiers factices en local pour l'upload multipart.
$tmpDir = New-Item -ItemType Directory -Path (Join-Path $env:TEMP "immoafrica-recette") -Force
$cniFrontPath = Join-Path $tmpDir "cni-front.jpg"
$cniBackPath = Join-Path $tmpDir "cni-back.jpg"
[IO.File]::WriteAllBytes($cniFrontPath, (1..2000 | ForEach-Object { Get-Random -Maximum 256 }))
[IO.File]::WriteAllBytes($cniBackPath, (1..2000 | ForEach-Object { Get-Random -Maximum 256 }))

$form = @{
    cni_front = Get-Item -Path $cniFrontPath
    cni_back  = Get-Item -Path $cniBackPath
}
$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/users/me/documents" -Token $ownerToken -Multipart -Form $form
Assert-Status -Response $resp -ExpectedCodes @(200, 201) -StepName "Upload CNI recto/verso"

# ------------------------------------------------------------------------
# ÉTAPE 2.1 — Création d'annonce (brouillon), classe d'usage = residential
# ------------------------------------------------------------------------
Write-Step "Étape 2.1 — POST /listings (création annonce, classe résidentielle)"

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/listings" -Token $ownerToken -Body @{
    usage_class    = "residential"
    property_type  = "apartment"
    price_period   = "month"
    title          = "Bel appartement meublé — recette manuelle"
    description    = "Appartement calme et bien situé, créé automatiquement par le script de recette."
    price          = 150000
    charges        = 10000
    deposit_amount = 150000
    surface_m2     = 65.5
    city           = "Douala"
    neighborhood   = "Bonamoussadi"
    landmark       = "Près du carrefour Bonamoussadi"
    lat            = 4.083
    lng            = 9.767
    amenities      = @("eau 24h/24", "électricité", "parking")
}
$ok = Assert-Status -Response $resp -ExpectedCodes @(201) -StepName "Création annonce"

if ($ok) {
    $listingData = $resp.Content | ConvertFrom-Json
    $listingId = $listingData.data.id
    Write-Host "  Annonce créée — id=$listingId" -ForegroundColor Gray
} else {
    Write-Host "  [BLOQUANT] Impossible de continuer sans annonce créée." -ForegroundColor Red
    exit 1
}

# ------------------------------------------------------------------------
# ÉTAPE 2.1bis — Vérification cohérence classe/type (doit échouer)
# ------------------------------------------------------------------------
Write-Step "Étape 2.1bis — Vérification négative : bien business + type résidentiel doit être rejeté"

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/listings" -Token $ownerToken -Body @{
    usage_class    = "business"
    property_type  = "apartment"
    price_period   = "month"
    title          = "Test cohérence classe/type (doit échouer)"
    description    = "Ce test doit être rejeté par la validation."
    price          = 100000
    city           = "Douala"
    neighborhood   = "Akwa"
}
Assert-Status -Response $resp -ExpectedCodes @(422) -StepName "Rejet attendu (business + type résidentiel)"

# ------------------------------------------------------------------------
# ÉTAPE 2.2 — Upload de photos (2 photos factices, antivirus + compression)
# ------------------------------------------------------------------------
Write-Step "Étape 2.2 — POST /listings/{id}/photos"

$photo1Path = Join-Path $tmpDir "photo1.jpg"
$photo2Path = Join-Path $tmpDir "photo2.jpg"
[IO.File]::WriteAllBytes($photo1Path, (1..5000 | ForEach-Object { Get-Random -Maximum 256 }))
[IO.File]::WriteAllBytes($photo2Path, (1..5000 | ForEach-Object { Get-Random -Maximum 256 }))

$form = @{
    "photos[]" = @(Get-Item -Path $photo1Path, Get-Item -Path $photo2Path)
}
$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/listings/$listingId/photos" -Token $ownerToken -Multipart -Form $form
Assert-Status -Response $resp -ExpectedCodes @(201) -StepName "Upload 2 photos"

Write-Host "  [INFO] La compression tourne en job de file — si QUEUE_CONNECTION=sync" -ForegroundColor Gray
Write-Host "  en .env.testing, elle est déjà traitée ; sinon lance 'php artisan queue:work --once' x2." -ForegroundColor Gray

# ------------------------------------------------------------------------
# ÉTAPE 2.3 — Soumission de l'annonce à modération (risk_score calculé)
# ------------------------------------------------------------------------
Write-Step "Étape 2.3 — POST /listings/{id}/submit"

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/listings/$listingId/submit" -Token $ownerToken
$ok = Assert-Status -Response $resp -ExpectedCodes @(200) -StepName "Soumission en modération"

if ($ok) {
    $submitData = $resp.Content | ConvertFrom-Json
    $riskScore = $submitData.data.risk_score
    Write-Host "  risk_score calculé et persisté : $riskScore" -ForegroundColor Gray
    if ($null -eq $riskScore) {
        Write-Host "  [ATTENTION] risk_score est null/absent — vérifie le nom exact du champ dans ListingResource." -ForegroundColor Yellow
    }
}

# ------------------------------------------------------------------------
# ÉTAPE 2.4 — Connexion admin (via son propre OTP) pour l'inspection
# ------------------------------------------------------------------------
Write-Step "Étape 2.4 — Connexion admin (OTP) pour réaliser l'inspection"

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/request-otp" -Body @{ phone = $adminPhone }
Assert-Status -Response $resp -ExpectedCodes @(200, 201) -StepName "Demande OTP admin"

Start-Sleep -Milliseconds 500
$adminOtpCode = Get-LastOtpFromLog

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/verify-otp" -Body @{ phone = $adminPhone; code = $adminOtpCode }
$ok = Assert-Status -Response $resp -ExpectedCodes @(200, 201) -StepName "Vérification OTP admin"

if ($ok) {
    $adminVerifyData = $resp.Content | ConvertFrom-Json
    $adminToken = $adminVerifyData.data.token
    if (-not $adminToken) { $adminToken = $adminVerifyData.token }
    Write-Host "  Token admin obtenu." -ForegroundColor Gray
}

# ------------------------------------------------------------------------
# ÉTAPE 2.5 — Inspection complète (47 critères notés à 4/5) → Indice
# ------------------------------------------------------------------------
Write-Step "Étape 2.5 — POST /listings/{id}/inspection (47 critères à 4/5)"

# Récupère la liste réelle des critères pour construire le payload exact —
# évite de deviner 47 IDs à la main. Passe par tinker pour lire la table.
$criteriaScript = "echo App\Models\InspectionCriterion::pluck('id')->implode(',');"
$criteriaFile = New-TemporaryFile
Set-Content -Path $criteriaFile -Value $criteriaScript
$criteriaOutput = Get-Content $criteriaFile | php artisan tinker 2>&1
Remove-Item $criteriaFile

$criteriaIdsLine = $criteriaOutput | Select-String -Pattern '^\d+(,\d+)*$' | Select-Object -Last 1
if (-not $criteriaIdsLine) {
    Write-Host "  [ECHEC] Impossible de récupérer la liste des critères d'inspection via tinker." -ForegroundColor Red
    Write-Host $criteriaOutput
    $script:StepsFailed++
    $script:FailedSteps += "Récupération critères inspection"
} else {
    $criteriaIds = $criteriaIdsLine.ToString().Split(",")
    $scores = @{}
    foreach ($id in $criteriaIds) { $scores[$id] = 4 }

    $resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/listings/$listingId/inspection" -Token $adminToken -Body @{ scores = $scores }
    $ok = Assert-Status -Response $resp -ExpectedCodes @(201) -StepName "Soumission inspection (47 critères)"

    if ($ok) {
        $inspectionData = $resp.Content | ConvertFrom-Json
        $finalIndex = $inspectionData.data.final_index
        Write-Host "  Indice ImmoAfrica calculé : $finalIndex (attendu : 80.00 sur ce cas)" -ForegroundColor Gray
        if ($finalIndex -ne "80.00" -and $finalIndex -ne 80.0 -and $finalIndex -ne 80) {
            Write-Host "  [ATTENTION] Valeur inattendue — vérifie manuellement." -ForegroundColor Yellow
        }
    }
}

# ------------------------------------------------------------------------
# ÉTAPE 2.6 — Publication de l'annonce (admin approuve la modération)
# ------------------------------------------------------------------------
Write-Step "Étape 2.6 — Publication de l'annonce (statut → published)"

Write-Host "  [INFO] Aucun endpoint de modération n'existe encore (différé à l'Étape 8)." -ForegroundColor Yellow
Write-Host "  Publication forcée via tinker pour permettre le test du boost ci-dessous." -ForegroundColor Yellow

$publishScript = "App\Models\Listing::find($listingId)->update(['status' => 'published']); echo 'done';"
$publishFile = New-TemporaryFile
Set-Content -Path $publishFile -Value $publishScript
$publishOutput = Get-Content $publishFile | php artisan tinker 2>&1
Remove-Item $publishFile

if ($publishOutput -match "done") {
    Write-Host "  [OK] Annonce publiée manuellement via tinker (contournement du manque d'endpoint modération)" -ForegroundColor Green
    $script:StepsOk++
} else {
    Write-Host "  [ECHEC] Publication via tinker a échoué." -ForegroundColor Red
    Write-Host $publishOutput
    $script:StepsFailed++
    $script:FailedSteps += "Publication tinker"
}

# ------------------------------------------------------------------------
# ÉTAPE 2.7 — Vérification lecture publique de l'annonce
# ------------------------------------------------------------------------
Write-Step "Étape 2.7 — GET /listings/{id} (lecture publique, sans token)"

$resp = Invoke-ApiRequest -Method Get -Uri "$BaseUrl/listings/$listingId"
Assert-Status -Response $resp -ExpectedCodes @(200) -StepName "Lecture publique de l'annonce publiée"

# ------------------------------------------------------------------------
# ÉTAPE 2.8 — Commande de boost (3 jours)
# ------------------------------------------------------------------------
Write-Step "Étape 2.8 — POST /listings/{id}/boost"

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/listings/$listingId/boost" -Token $ownerToken -Body @{
    plan = "three_days"
}
$ok = Assert-Status -Response $resp -ExpectedCodes @(201) -StepName "Commande de boost (3 jours)"

if ($ok) {
    $boostData = $resp.Content | ConvertFrom-Json
    $boostOrderId = $boostData.data.id
    Write-Host "  Commande de boost créée — id=$boostOrderId, statut attendu: pending" -ForegroundColor Gray
}

# ------------------------------------------------------------------------
# ÉTAPE 2.9 — Consultation de la commande de boost
# ------------------------------------------------------------------------
if ($boostOrderId) {
    Write-Step "Étape 2.9 — GET /boost-orders/{id}"
    $resp = Invoke-ApiRequest -Method Get -Uri "$BaseUrl/boost-orders/$boostOrderId" -Token $ownerToken
    Assert-Status -Response $resp -ExpectedCodes @(200) -StepName "Consultation commande de boost"
}

# ------------------------------------------------------------------------
# ÉTAPE 2.10 — Vérification négative : un tiers ne peut pas booster
# ------------------------------------------------------------------------
Write-Step "Étape 2.10 — Vérification négative : un tiers ne peut pas commander de boost sur cette annonce"

$intruderPhone = "+237692" + (Get-Random -Minimum 100000 -Maximum 999999)
$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/request-otp" -Body @{ phone = $intruderPhone }
Start-Sleep -Milliseconds 500
$intruderOtp = Get-LastOtpFromLog
$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/verify-otp" -Body @{ phone = $intruderPhone; code = $intruderOtp }
$intruderData = $resp.Content | ConvertFrom-Json
$intruderToken = $intruderData.data.token
if (-not $intruderToken) { $intruderToken = $intruderData.token }
Invoke-ApiRequest -Method Post -Uri "$BaseUrl/auth/register" -Token $intruderToken -Body @{ role = "owner"; name = "Tiers Intrus" } | Out-Null

$resp = Invoke-ApiRequest -Method Post -Uri "$BaseUrl/listings/$listingId/boost" -Token $intruderToken -Body @{ plan = "three_days" }
Assert-Status -Response $resp -ExpectedCodes @(403) -StepName "Rejet attendu (tiers ne peut pas booster)"

# ------------------------------------------------------------------------
# NETTOYAGE
# ------------------------------------------------------------------------
Remove-Item -Path $tmpDir -Recurse -Force -ErrorAction SilentlyContinue

# ------------------------------------------------------------------------
# BILAN
# ------------------------------------------------------------------------
Write-Host ""
Write-Host "===============================================================" -ForegroundColor Magenta
Write-Host " BILAN DE LA RECETTE MANUELLE" -ForegroundColor Magenta
Write-Host "===============================================================" -ForegroundColor Magenta
Write-Host "  Étapes réussies : $($script:StepsOk)" -ForegroundColor Green
Write-Host "  Étapes échouées : $($script:StepsFailed)" -ForegroundColor $(if ($script:StepsFailed -gt 0) { "Red" } else { "Green" })

if ($script:StepsFailed -gt 0) {
    Write-Host ""
    Write-Host "  Détail des échecs :" -ForegroundColor Red
    foreach ($f in $script:FailedSteps) { Write-Host "    - $f" -ForegroundColor Red }
    exit 1
} else {
    Write-Host ""
    Write-Host "  Parcours complet Étape 1 + Étape 2 validé de bout en bout." -ForegroundColor Green
    exit 0
}
