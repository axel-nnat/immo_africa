$ErrorActionPreference = 'Stop'

Set-Location (Split-Path -Parent $PSScriptRoot)
$out = Join-Path (Get-Location) 'inputs_8.txt'
$maxBytes = 300KB
$maxLinesPerFile = 300
$files = @(
    'app\Models\Listing.php',
    'app\Models\Booking.php',
    'app\Models\RentPayment.php',
    'app\Models\Lease.php',
    'app\Models\SavedSearch.php',
    'app\Enums\ListingStatus.php',
    'app\Enums\UsageClass.php',
    'app\Enums\PricePeriod.php',
    'app\Enums\ListingModerationDecision.php',
    'app\Services\Listings\ListingLocationFormatter.php',
    'app\Services\Listings\RiskScoreService.php',
    'app\Services\Listings\ListingModerationService.php',
    'app\Services\Listings\ModerationSlaService.php',
    'app\Services\Notifications\SmsSegmentCounter.php',
    'app\Services\Chat\FaqBotService.php',
    'app\Services\Chat\ConversationService.php',
    'app\Services\Search\ListingSearchService.php',
    'app\Http\Controllers\Api\V1\ListingController.php',
    'app\Http\Controllers\Api\V1\SearchController.php',
    'app\Http\Controllers\Api\V1\Admin\ListingModerationController.php',
    'app\Http\Resources\ListingResource.php',
    'app\Http\Resources\ListingSearchResource.php',
    'app\Http\Resources\ListingModerationResource.php',
    'app\Http\Resources\BookingResource.php',
    'app\Notifications\Channels\SmsChannel.php',
    'app\Notifications\Channels\PushChannel.php',
    'app\Notifications\Channels\WhatsAppChannel.php',
    'app\Notifications\Contracts\CriticalNotification.php',
    'app\Notifications\Contracts\SmsDuplicateExempt.php',
    'app\Notifications\NotificationChannelResolver.php',
    'app\Notifications\NotificationAuditRegistry.php',
    'app\Notifications\OtpCodeNotification.php',
    'app\Notifications\ListingModerationDecisionNotification.php',
    'app\Notifications\ModerationSlaAlertNotification.php',
    'app\Notifications\RentReminderNotification.php',
    'app\Notifications\LatePaymentAlertNotification.php',
    'app\Notifications\BookingReviewReminderNotification.php',
    'app\Notifications\HumanHandoffNeededNotification.php',
    'app\Notifications\NewMessageNotification.php',
    'app\Notifications\SavedSearchAlertNotification.php',
    'app\Console\Commands\AuditNotifications.php',
    'app\Console\Commands\WatchModerationSla.php',
    'config\moderation.php',
    'config\notifications.php',
    '.env.example',
    'routes\api.php',
    'routes\console.php',
    'database\factories\ListingFactory.php',
    'tests\Unit\Services\ListingLocationFormatterTest.php',
    'tests\Unit\Services\SmsSegmentCounterTest.php',
    'tests\Unit\Services\RiskScoreServiceTest.php',
    'tests\Unit\Services\FaqBotServiceTest.php',
    'tests\Feature\ListingLocationTest.php',
    'tests\Feature\Search\ListingSearchTest.php',
    'tests\Feature\Notifications\NotificationAuditTest.php',
    'tests\Feature\Notifications\OtpCodeNotificationTest.php',
    'tests\Feature\Notifications\HumanHandoffNotificationTest.php',
    'tests\Feature\Notifications\NewMessageNotificationTest.php',
    'tests\Feature\Admin\ListingModerationTest.php',
    'tests\Feature\Admin\ModerationSlaTest.php',
    '..\docs\api\etape8-moderation.md',
    '..\docs\api\etape8-notifications.md',
    '..\docs\decisions\0038-moderation-humaine-des-annonces.md',
    '..\docs\decisions\0039-sla-de-moderation.md',
    '..\docs\decisions\0040-localisation-et-audit-sms.md',
    '..\docs\decisions\0041-fiche-annonce-web.md',
    '..\docs\sessions\etape8\MANIFEST.md',
    '..\docs\sessions\etape8\CONCEPTION.md',
    '..\docs\web\fiche-annonce.md',
    '..\web\package.json',
    '..\web\src\app\annonce\[id]\page.tsx',
    '..\web\src\app\annonce\[id]\loading.tsx',
    '..\web\src\app\annonce\[id]\not-found.tsx',
    '..\web\src\components\listings\ListingDetailView.tsx',
    '..\web\src\components\listings\ListingDetailView.test.tsx',
    '..\web\src\components\search\ListingCard.tsx',
    '..\web\src\components\search\ListingCard.test.tsx',
    '..\web\src\lib\api\listings.ts',
    '..\web\src\lib\api\listings.test.ts',
    '..\web\src\lib\format.ts',
    '..\web\src\lib\format.test.ts',
    '..\web\src\app\annonce\[id]\page.test.tsx',
    '..\web\vitest.config.mts'
)

$content = [System.Text.StringBuilder]::new()
[void]$content.AppendLine("# Entrees Etape 8 - genere le $(Get-Date -Format 'yyyy-MM-dd HH:mm')")
[void]$content.AppendLine("Budget : 300 Ko ; lignes max par fichier : $maxLinesPerFile")
[void]$content.AppendLine('Collecteur en lecture seule ; aucun fichier .env n''est lu.')
$included = [System.Collections.Generic.List[string]]::new()
$missing = [System.Collections.Generic.List[string]]::new()
$omitted = [System.Collections.Generic.List[string]]::new()

foreach ($relativePath in $files) {
    $filePath = Join-Path (Get-Location) $relativePath
    if (-not (Test-Path -LiteralPath $filePath -PathType Leaf)) {
        $missing.Add($relativePath)
        continue
    }

    $text = ((Get-Content -LiteralPath $filePath -Encoding utf8 -TotalCount $maxLinesPerFile) -join "`n") -replace '(?m)[ \t]+$', ''
    $section = "`n===== $relativePath =====`n$text`n"
    $proposed = $content.ToString() + $section
    if ([System.Text.Encoding]::UTF8.GetByteCount($proposed) -gt $maxBytes) {
        $omitted.Add($relativePath)
        continue
    }

    [void]$content.Append($section)
    $included.Add($relativePath)
}

[void]$content.AppendLine("`nFichiers inclus : $($included.Count)")
if ($missing.Count -gt 0) {
    [void]$content.AppendLine("Fichiers absents : $($missing -join ', ')")
}
if ($omitted.Count -gt 0) {
    [void]$content.AppendLine("Fichiers exclus par le budget : $($omitted -join ', ')")
}
[System.IO.File]::WriteAllText($out, $content.ToString(), [System.Text.UTF8Encoding]::new($false))
Write-Host "Fichier genere : $out"
