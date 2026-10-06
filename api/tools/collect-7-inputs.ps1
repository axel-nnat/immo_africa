$ErrorActionPreference = 'Stop'

Set-Location (Split-Path -Parent $PSScriptRoot)
$out = Join-Path (Get-Location) 'inputs_7.txt'

Set-Content -Path $out -Encoding utf8 -Value "# Entrees Etape 7 - genere le $(Get-Date -Format 'yyyy-MM-dd HH:mm')"

$files = @(
    'app\Models\Booking.php',
    'app\Enums\BookingStatus.php',
    'app\Exceptions\InvalidBookingTransitionException.php',
    'app\Data\BookingPrice.php',
    'app\Models\BookingStatusHistory.php',
    'app\Services\Bookings\BookingPricing.php',
    'app\Services\Bookings\BookingStateMachine.php',
    'app\Services\Bookings\BookingAvailability.php',
    'app\Services\Bookings\BookingService.php',
    'app\Services\Bookings\SimulatedPreauthorizationGateway.php',
    'app\Contracts\PreauthorizationGateway.php',
    'app\Data\PreauthorizationResult.php',
    'app\Enums\PreauthorizationStatus.php',
    'app\Models\BookingPreauthorization.php',
    'app\Events\PreauthorizationConfirmed.php',
    'app\Events\PreauthorizationFailed.php',
    'app\Listeners\ApplyPreauthorizationResult.php',
    'app\Jobs\Bookings\AuthorizeBookingPrepayment.php',
    'app\Jobs\Bookings\CheckBookingPreauthorization.php',
    'app\Console\Commands\ExpireBookings.php',
    'app\Services\Bookings\BookingResponseService.php',
    'app\Services\Bookings\BookingQrTokenService.php',
    'app\Services\Bookings\BookingVoucherService.php',
    'app\Services\Bookings\BookingReviewService.php',
    'app\Http\Requests\Bookings\VerifyBookingQrRequest.php',
    'app\Http\Requests\Bookings\StoreBookingReviewRequest.php',
    'app\Console\Commands\CompleteBookings.php',
    'app\Console\Commands\SendBookingReviewReminders.php',
    'app\Notifications\BookingReviewReminderNotification.php',
    'database\migrations\2026_10_04_000000_add_booking_reviews_and_reminders.php',
    'database\migrations\2026_10_03_230000_extend_bookings_for_step_7.php',
    'database\migrations\2026_10_03_230100_create_booking_preauthorizations_table.php',
    'app\Exceptions\BookingUnavailableException.php',
    'app\Http\Requests\Bookings\StoreBookingRequest.php',
    'app\Http\Requests\Bookings\RespondToBookingRequest.php',
    'app\Policies\BookingPolicy.php',
    'app\Http\Resources\BookingResource.php',
    'app\Http\Controllers\Api\V1\BookingController.php',
    'app\Observers\BookingObserver.php',
    'app\Services\Chat\PhoneVisibilityService.php',
    'app\Services\Commission\CommissionCalculator.php',
    'app\Services\Commission\CommissionRate.php',
    'config\commission.php',
    'app\Services\Applications\ApplicationStateMachine.php',
    'app\Enums\ApplicationStatus.php',
    'app\Models\Listing.php',
    'app\Enums\PricePeriod.php',
    'app\Services\Reliability\ReliabilityScoreService.php',
    'app\Models\Review.php',
    'app\Providers\AppServiceProvider.php',
    'database\factories\BookingFactory.php',
    'database\migrations\2026_08_15_000004_create_listings_table.php',
    'database\migrations\2026_08_15_000010_create_bookings_table.php',
    'database\migrations\2026_08_15_000015_create_reviews_table.php',
    'database\migrations\2026_08_15_000016_create_admin_logs_table.php',
    'database\migrations\2026_10_03_230000_extend_bookings_for_step_7.php',
    'database\migrations\2026_10_03_230100_create_booking_preauthorizations_table.php',
    'routes\api.php',
    'routes\console.php',
    'bootstrap\app.php',
    'tests\Unit\Services\PhoneVisibilityServiceTest.php',
    '..\docs\decisions\0010-classification-listings-price-period.md',
    '..\docs\decisions\0035-decisions-parametres-etape6.md',
    '..\docs\decisions\0036-suspension-etape6-dependances-externes.md',
    '..\docs\decisions\0037-socle-reservations-courte-duree.md'
)

foreach ($relativePath in $files) {
    $filePath = Join-Path (Get-Location) $relativePath
    Add-Content -Path $out -Encoding utf8 -Value "`n===== $relativePath ====="

    if (Test-Path -LiteralPath $filePath -PathType Leaf) {
        Add-Content -Path $out -Encoding utf8 -Value (Get-Content -LiteralPath $filePath -Raw -Encoding utf8)
    }
    else {
        Add-Content -Path $out -Encoding utf8 -Value '[ABSENT]'
    }
}

Add-Content -Path $out -Encoding utf8 -Value "`n===== Schema reel : bookings, reviews, admin_logs, listings ====="
php artisan db:dump-columns bookings reviews admin_logs listings 2>&1 | Add-Content -Path $out -Encoding utf8
if ($LASTEXITCODE -ne 0) {
    throw 'La collecte du schema a echoue ; inputs_7.txt ne peut pas etre considere complet.'
}

Add-Content -Path $out -Encoding utf8 -Value "`n===== Planification Laravel ====="
php artisan schedule:list 2>&1 | Add-Content -Path $out -Encoding utf8
if ($LASTEXITCODE -ne 0) {
    throw 'La collecte de la planification a echoue ; inputs_7.txt ne peut pas etre considere complet.'
}

Write-Host "Fichier genere : $out"
