<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BookingUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Bookings\RespondToBookingRequest;
use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Http\Requests\Bookings\StoreBookingReviewRequest;
use App\Http\Requests\Bookings\VerifyBookingQrRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Listing;
use App\Services\Bookings\BookingAvailability;
use App\Services\Bookings\BookingQrTokenService;
use App\Services\Bookings\BookingResponseService;
use App\Services\Bookings\BookingReviewService;
use App\Services\Bookings\BookingService;
use App\Services\Bookings\BookingVoucherService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly BookingAvailability $availability,
        private readonly BookingResponseService $responses,
        private readonly BookingVoucherService $vouchers,
        private readonly BookingQrTokenService $qrTokens,
        private readonly BookingReviewService $reviews,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Booking::query()->with('listing');

        if ($user->role === 'seeker') {
            $query->where('seeker_id', $user->getKey());
        } elseif ($user->role === 'owner') {
            $query->whereHas('listing', fn ($listings) => $listings->where('owner_id', $user->getKey()));
        } elseif ($user->role !== 'admin') {
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN']], 403);
        }

        $bookings = $query->latest()->paginate(20);

        return response()->json([
            'success' => true,
            'data' => BookingResource::collection($bookings),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $seeker = $request->user();
        if (! $seeker->can('create', Booking::class)) {
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN']], 403);
        }

        try {
            $booking = $this->bookings->request(
                $seeker,
                $request->integer('listing_id'),
                $request->string('start_at')->toString(),
                $request->string('end_at')->toString(),
                $request->filled('guests_count') ? $request->integer('guests_count') : null,
                $request->string('idempotency_key')->toString(),
            );
        } catch (BookingUnavailableException $exception) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'BOOKING_UNAVAILABLE', 'message' => $exception->getMessage()],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'data' => new BookingResource($booking->load('listing')),
        ], $booking->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        if (! $request->user()->can('view', $booking)) {
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN']], 403);
        }

        return response()->json([
            'success' => true,
            'data' => new BookingResource($booking->load('listing')),
        ]);
    }

    public function respond(RespondToBookingRequest $request, Booking $booking): JsonResponse
    {
        $owner = $request->user();
        if (! $owner->can('respond', $booking)) {
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN']], 403);
        }

        try {
            $updated = $this->responses->respond(
                $booking,
                $owner,
                $request->string('decision')->toString() === 'accept',
            );
        } catch (BookingUnavailableException $exception) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'BOOKING_UNAVAILABLE', 'message' => $exception->getMessage()],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'data' => new BookingResource($updated->load('listing')),
        ]);
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->can('cancel', $booking)) {
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN']], 403);
        }

        try {
            $updated = $this->responses->cancel($booking, $actor);
        } catch (BookingUnavailableException $exception) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'BOOKING_UNAVAILABLE', 'message' => $exception->getMessage()],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'data' => new BookingResource($updated->load('listing')),
        ]);
    }

    public function qrCode(Request $request, Booking $booking): JsonResponse
    {
        if (! $request->user()->can('view', $booking)) {
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN']], 403);
        }

        try {
            $voucher = $this->vouchers->issue($booking);
        } catch (\LogicException $exception) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'QR_UNAVAILABLE', 'message' => $exception->getMessage()],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'reference' => $booking->reference,
                'token' => $voucher['token'],
                'qr_svg' => $voucher['svg'],
            ],
        ]);
    }

    public function verifyQr(VerifyBookingQrRequest $request): JsonResponse
    {
        try {
            $booking = $this->qrTokens->resolve($request->string('token')->toString());
        } catch (\LogicException $exception) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'QR_UNAVAILABLE', 'message' => $exception->getMessage()],
            ], 409);
        }

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_BOOKING_QR'],
            ], 422);
        }

        if (! $request->user()->can('verifyQr', $booking)) {
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN']], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'reference' => $booking->reference,
                'start_at' => $booking->start_at->toDateString(),
                'end_at' => $booking->end_at->toDateString(),
                'status' => $booking->status->value,
            ],
        ]);
    }

    public function review(StoreBookingReviewRequest $request, Booking $booking): JsonResponse
    {
        try {
            $review = $this->reviews->submit(
                $booking,
                $request->user(),
                $request->integer('rating'),
                $request->string('comment')->toString() ?: null,
            );
        } catch (BookingUnavailableException $exception) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'BOOKING_REVIEW_UNAVAILABLE', 'message' => $exception->getMessage()],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'data' => $review,
        ], 201);
    }

    public function listingAvailability(Request $request, Listing $listing): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_DATES', 'details' => $validator->errors()],
            ], 422);
        }

        $timezone = (string) config('bookings.timezone', 'Africa/Douala');
        $start = CarbonImmutable::parse($request->query('start_at'), $timezone)->setTimezone($timezone)->startOfDay();
        $end = CarbonImmutable::parse($request->query('end_at'), $timezone)->setTimezone($timezone)->startOfDay();

        if ($end->lte($start)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_DATES', 'message' => 'La date de fin doit suivre la date de début.'],
            ], 422);
        }

        $blockedRanges = $this->availability->overlappingBookings($listing, $start, $end)
            ->map(static fn (Booking $booking): array => [
                'start_at' => $booking->start_at->toDateString(),
                'end_at' => $booking->end_at->toDateString(),
            ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'listing_id' => $listing->getKey(),
                'available' => $blockedRanges->isEmpty(),
                'blocked_ranges' => $blockedRanges,
            ],
        ]);
    }
}
