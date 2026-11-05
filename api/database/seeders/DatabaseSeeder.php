<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\LeaseStatus;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $owner = $this->user('demo.owner@immoafrica.test', 'Propriétaire Démo', 'owner', '+237690000001');
        $tenant = $this->user('demo.tenant@immoafrica.test', 'Locataire Démo', 'seeker', '+237690000002');
        $agent = $this->user('demo.agent@immoafrica.test', 'Agent Démo Certifié', 'agent', '+237690000003');
        $inspector = $this->user('demo.inspector@immoafrica.test', 'Inspecteur Démo', 'agent', '+237690000004');
        $mediator = $this->user('demo.mediator@immoafrica.test', 'Médiateur Démo', 'mediator', '+237690000005');
        $admin = $this->user('demo.admin@immoafrica.test', 'Administrateur Démo', 'admin', '+237690000006');

        $agent->forceFill([
            'agent_certification_status' => 'certified',
            'agent_certified_at' => now(),
            'agent_certification_documents' => ['status' => 'verified'],
        ])->save();

        $longStay = Listing::query()->updateOrCreate(
            ['owner_id' => $owner->id, 'title' => 'Appartement démo Bonapriso'],
            [
                'owner_id' => $owner->id,
                'usage_class' => 'residential',
                'property_type' => 'apartment',
                'price_period' => 'month',
                'price' => 250000,
                'city' => 'Douala',
                'neighborhood' => 'Bonapriso',
                'lat' => 4.0228,
                'lng' => 9.7043,
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        Listing::query()->updateOrCreate(
            ['owner_id' => $owner->id, 'title' => 'Bureau démo Akwa'],
            [
                'owner_id' => $owner->id,
                'usage_class' => 'business',
                'property_type' => 'office',
                'price_period' => 'month',
                'price' => 500000,
                'city' => 'Douala',
                'neighborhood' => 'Akwa',
                'lat' => 4.0511,
                'lng' => 9.6915,
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $shortStay = Listing::query()->updateOrCreate(
            ['owner_id' => $owner->id, 'title' => 'Salle évènementielle démo Bonamoussadi'],
            [
                'owner_id' => $owner->id,
                'usage_class' => 'event',
                'property_type' => 'event_hall',
                'price_period' => 'day',
                'price' => 150000,
                'city' => 'Douala',
                'neighborhood' => 'Bonamoussadi',
                'lat' => 4.0927,
                'lng' => 9.7357,
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $lease = Lease::query()->updateOrCreate(
            ['listing_id' => $longStay->id, 'tenant_id' => $tenant->id],
            [
                'landlord_id' => $owner->id,
                'monthly_rent' => 250000,
                'monthly_charges' => 15000,
                'deposit_amount' => 500000,
                'starts_at' => Carbon::parse('2026-01-01'),
                'duration_months' => 12,
                'ends_at' => Carbon::parse('2026-12-31'),
                'signed_at' => Carbon::parse('2025-12-20'),
                'status' => LeaseStatus::Active,
                'deposit_status' => 'held',
                'first_rent_status' => 'held',
                'tenant_notice_days' => 30,
                'landlord_notice_days' => 90,
            ]
        );

        $booking = Booking::query()->updateOrCreate(
            ['reference' => 'DEMO-BOOKING-001'],
            [
                'listing_id' => $shortStay->id,
                'seeker_id' => $tenant->id,
                'status' => BookingStatus::Accepted,
                'start_at' => Carbon::parse('2026-12-10'),
                'end_at' => Carbon::parse('2026-12-12'),
                'guests_count' => 20,
                'accepted_at' => now(),
                'total_amount' => 300000,
            ]
        );

        Dispute::query()->updateOrCreate(
            ['disputable_type' => Booking::class, 'disputable_id' => $booking->id],
            [
                'opened_by' => $tenant->id,
                'claimant_id' => $tenant->id,
                'respondent_id' => $owner->id,
                'mediator_id' => $mediator->id,
                'reason' => 'Litige de démonstration sur une réservation courte durée.',
                'status' => 'open',
            ]
        );

        Partner::query()->updateOrCreate(
            ['name' => 'Banque séquestre Démo'],
            [
                'type' => 'bank',
                'contact_phone' => '+237690000099',
                'contact_email' => 'escrow@immoafrica.test',
                'coverage_cities' => ['Douala'],
                'status' => 'active',
                'notes' => 'Compte de démonstration, aucun flux réel.',
            ]
        );

        $this->command?->info('Comptes démo créés avec le mot de passe local: password');
        $this->command?->info("DEMO_LEASE_ID={$lease->id}; DEMO_BOOKING_ID={$booking->id}; DEMO_ADMIN_ID={$admin->id}; DEMO_MEDIATOR_ID={$mediator->id}; DEMO_INSPECTOR_ID={$inspector->id}; DEMO_AGENT_ID={$agent->id}");
    }

    private function user(string $email, string $name, string $role, string $phone): User
    {
        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => $phone,
                'role' => $role,
                'password' => 'password',
                'phone_verified_at' => now(),
            ]
        );
    }
}
