<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\ShipmentNotification;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. System Configuration
        SystemSetting::setValue('delay_threshold_hours', '12', 'Minimum delay hours before a shipment is flagged as delayed.');
        SystemSetting::setValue('group_scenario_name', 'Southeast Asia -> Europe Maritime & Air Corridor', 'Active UAS group scenario configuration.');

        // 2. Demo Users (Admin, Logistics Operator, Customers)
        $admin = User::updateOrCreate(
            ['email' => 'admin@cargotrace.test'],
            [
                'name' => 'Alya Pratama (Admin)',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'phone' => '+62-811-1000-001',
                'company_name' => 'CargoTrace Global HQ',
                'is_active' => true,
            ]
        );

        $operator = User::updateOrCreate(
            ['email' => 'operator@cargotrace.test'],
            [
                'name' => 'Budi Santoso (Operator)',
                'password' => Hash::make('password'),
                'role' => User::ROLE_OPERATOR,
                'phone' => '+62-812-2000-002',
                'company_name' => 'CargoTrace Operations',
                'is_active' => true,
            ]
        );

        $customer1 = User::updateOrCreate(
            ['email' => 'customer@cargotrace.test'],
            [
                'name' => 'Siti Rahma (Customer)',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'phone' => '+62-813-3000-003',
                'company_name' => 'Nusantara Electronics Tbk',
                'is_active' => true,
            ]
        );

        $customer2 = User::updateOrCreate(
            ['email' => 'import@eurotrade.test'],
            [
                'name' => 'Lucas Meyer (Customer)',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'phone' => '+31-20-555-0192',
                'company_name' => 'EuroTrade Logistics BV',
                'is_active' => true,
            ]
        );

        // 3. Carriers
        $maersk = Carrier::updateOrCreate(
            ['code' => 'MAEU'],
            [
                'name' => 'Maersk Line',
                'mode' => 'SEA',
                'contact_email' => 'ops@maersk.example',
                'contact_phone' => '+45-3363-3363',
                'is_active' => true,
            ]
        );

        $sgAir = Carrier::updateOrCreate(
            ['code' => 'SQC'],
            [
                'name' => 'Singapore Airlines Cargo',
                'mode' => 'AIR',
                'contact_email' => 'cargo@sq.example',
                'contact_phone' => '+65-6541-6688',
                'is_active' => true,
            ]
        );

        $dhl = Carrier::updateOrCreate(
            ['code' => 'DHLG'],
            [
                'name' => 'DHL Global Forwarding',
                'mode' => 'MULTIMODAL',
                'contact_email' => 'support@dhl.example',
                'contact_phone' => '+49-228-1820',
                'is_active' => true,
            ]
        );

        // 4. Locations with Real Coordinates
        $jakarta = Location::updateOrCreate(
            ['code' => 'IDJKT'],
            [
                'name' => 'Tanjung Priok Port',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'type' => 'PORT',
                'latitude' => -6.1025,
                'longitude' => 106.8833,
            ]
        );

        $singapore = Location::updateOrCreate(
            ['code' => 'SGSIN'],
            [
                'name' => 'PSA Singapore Terminal',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'type' => 'PORT',
                'latitude' => 1.2644,
                'longitude' => 103.8220,
            ]
        );

        $suez = Location::updateOrCreate(
            ['code' => 'EGSCN'],
            [
                'name' => 'Suez Canal Transit Hub',
                'city' => 'Suez',
                'country' => 'Egypt',
                'type' => 'HUB',
                'latitude' => 29.9668,
                'longitude' => 32.5498,
            ]
        );

        $rotterdam = Location::updateOrCreate(
            ['code' => 'NLRTM'],
            [
                'name' => 'Port of Rotterdam',
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'type' => 'PORT',
                'latitude' => 51.9244,
                'longitude' => 4.4777,
            ]
        );

        $hamburg = Location::updateOrCreate(
            ['code' => 'DEHAM'],
            [
                'name' => 'Hamburg Eurogate Terminal',
                'city' => 'Hamburg',
                'country' => 'Germany',
                'type' => 'PORT',
                'latitude' => 53.5413,
                'longitude' => 9.9841,
            ]
        );

        $etaService = app(EtaService::class);

        // 5. Shipments + Items + Tracking Events + Exceptions
        // Shipment 1: IN_TRANSIT & DELAYED (Customs Hold at Suez)
        $s1 = Shipment::create([
            'shipment_number' => 'CT-20261110-00101',
            'customer_id' => $customer1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $rotterdam->id,
            'cargo_type' => 'Industrial Electronics',
            'weight_kg' => 4250.50,
            'volume_cbm' => 18.400,
            'expected_departure_at' => now()->subDays(10),
            'expected_arrival_at' => now()->addDays(4),
            'estimated_arrival_at' => now()->addDays(5)->addHours(18),
            'current_status' => 'IN_TRANSIT',
            'notes' => 'Temperature-sensitive semiconductor components.',
            'created_by' => $operator->id,
        ]);
        $etaService->syncShipmentDelay($s1);

        ShipmentItem::create(['shipment_id' => $s1->id, 'description' => 'PLC Controller Units', 'sku' => 'SKU-PLC-900', 'quantity' => 120, 'weight_kg' => 2250.50, 'declared_value_usd' => 84000]);
        ShipmentItem::create(['shipment_id' => $s1->id, 'description' => 'Power Inverter Modules', 'sku' => 'SKU-INV-450', 'quantity' => 80, 'weight_kg' => 2000.00, 'declared_value_usd' => 52000]);

        TrackingEvent::create(['shipment_id' => $s1->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'CREATED', 'location_name' => 'Tanjung Priok Port (Jakarta)', 'location_id' => $jakarta->id, 'latitude' => $jakarta->latitude, 'longitude' => $jakarta->longitude, 'description' => 'Booking manifest registered.', 'occurred_at' => now()->subDays(11), 'created_by' => $operator->id]);
        TrackingEvent::create(['shipment_id' => $s1->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'PICKED_UP', 'location_name' => 'Tanjung Priok Port (Jakarta)', 'location_id' => $jakarta->id, 'latitude' => $jakarta->latitude, 'longitude' => $jakarta->longitude, 'description' => 'Container loaded onto vessel MV Nusantara.', 'occurred_at' => now()->subDays(10), 'created_by' => $operator->id]);
        TrackingEvent::create(['shipment_id' => $s1->id, 'event_type' => 'LOCATION_SCAN', 'status' => 'IN_TRANSIT', 'location_name' => 'PSA Singapore Terminal', 'location_id' => $singapore->id, 'latitude' => $singapore->latitude, 'longitude' => $singapore->longitude, 'description' => 'Transshipment completed at Singapore hub.', 'occurred_at' => now()->subDays(7), 'created_by' => $operator->id]);
        TrackingEvent::create(['shipment_id' => $s1->id, 'event_type' => 'CUSTOMS_CLEARANCE', 'status' => 'IN_TRANSIT', 'location_name' => 'Suez Canal Transit Hub', 'location_id' => $suez->id, 'latitude' => $suez->latitude, 'longitude' => $suez->longitude, 'description' => 'Vessel arrived at Suez Canal; secondary customs inspection requested.', 'occurred_at' => now()->subDays(2), 'created_by' => $operator->id]);

        ShipmentException::create([
            'shipment_id' => $s1->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => 'INVESTIGATING',
            'title' => 'Secondary Customs Inspection at Suez Transit',
            'description' => 'Customs authority requested commercial invoice verification for HS code 8537.',
            'detected_at' => now()->subDays(2),
            'reported_by' => $operator->id,
        ]);

        // Shipment 2: DELIVERED On-Time
        $s2 = Shipment::create([
            'shipment_number' => 'CT-20261101-00088',
            'customer_id' => $customer1->id,
            'carrier_id' => $sgAir->id,
            'origin_location_id' => $singapore->id,
            'destination_location_id' => $hamburg->id,
            'cargo_type' => 'Medical Diagnostics',
            'weight_kg' => 640.00,
            'volume_cbm' => 3.200,
            'expected_departure_at' => now()->subDays(8),
            'expected_arrival_at' => now()->subDays(5),
            'estimated_arrival_at' => now()->subDays(5)->subHours(2),
            'actual_delivery_at' => now()->subDays(5)->subHours(3),
            'current_status' => 'DELIVERED',
            'notes' => 'Priority air freight.',
            'created_by' => $operator->id,
        ]);
        $etaService->syncShipmentDelay($s2);

        ShipmentItem::create(['shipment_id' => $s2->id, 'description' => 'Diagnostic Reagent Kits', 'sku' => 'MED-KIT-22', 'quantity' => 40, 'weight_kg' => 640.00, 'declared_value_usd' => 31000]);
        TrackingEvent::create(['shipment_id' => $s2->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'CREATED', 'location_name' => 'PSA Singapore Terminal', 'location_id' => $singapore->id, 'latitude' => $singapore->latitude, 'longitude' => $singapore->longitude, 'description' => 'Air waybill issued.', 'occurred_at' => now()->subDays(8), 'created_by' => $operator->id]);
        TrackingEvent::create(['shipment_id' => $s2->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'IN_TRANSIT', 'location_name' => 'Suez Air Corridor', 'latitude' => 30.0444, 'longitude' => 31.2357, 'description' => 'In flight to Frankfurt/Hamburg.', 'occurred_at' => now()->subDays(6), 'created_by' => $operator->id]);
        TrackingEvent::create(['shipment_id' => $s2->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'DELIVERED', 'location_name' => 'Hamburg Eurogate Terminal', 'location_id' => $hamburg->id, 'latitude' => $hamburg->latitude, 'longitude' => $hamburg->longitude, 'description' => 'Signed and received by consignee.', 'occurred_at' => now()->subDays(5)->subHours(3), 'created_by' => $operator->id]);

        // Shipment 3: BOOKED (Customer 2)
        $s3 = Shipment::create([
            'shipment_number' => 'CT-20261112-00115',
            'customer_id' => $customer2->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $hamburg->id,
            'cargo_type' => 'Automotive Spare Parts',
            'weight_kg' => 1850.00,
            'volume_cbm' => 9.500,
            'expected_departure_at' => now()->addDays(1),
            'expected_arrival_at' => now()->addDays(18),
            'estimated_arrival_at' => now()->addDays(18),
            'current_status' => 'BOOKED',
            'notes' => 'Palletized export.',
            'created_by' => $operator->id,
        ]);
        $etaService->syncShipmentDelay($s3);
        TrackingEvent::create(['shipment_id' => $s3->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'BOOKED', 'location_name' => 'Tanjung Priok Port (Jakarta)', 'location_id' => $jakarta->id, 'latitude' => $jakarta->latitude, 'longitude' => $jakarta->longitude, 'description' => 'Carrier space confirmed.', 'occurred_at' => now()->subHours(6), 'created_by' => $operator->id]);

        // Notifications
        ShipmentNotification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $s1->id,
            'title' => 'Delay Alert: CT-20261110-00101',
            'message' => 'Your shipment is currently experiencing a customs hold at Suez Transit (+42h ETA variance).',
            'type' => 'DELAY_ALERT',
        ]);

        ShipmentNotification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $s2->id,
            'title' => 'Delivered: CT-20261101-00088',
            'message' => 'Shipment CT-20261101-00088 was delivered on time in Hamburg.',
            'type' => 'STATUS_UPDATE',
            'read_at' => now()->subDays(4),
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'SYSTEM_SEEDED',
            'entity_type' => 'System',
            'new_values' => ['delay_threshold_hours' => 12, 'seeded_shipments' => 3],
        ]);
    }
}
