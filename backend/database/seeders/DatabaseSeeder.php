<?php
namespace Database\Seeders;

use App\Models\User;
use App\Models\Apartment;
use App\Models\UnitType;
use App\Models\Unit;
use App\Models\Tenant;
use App\Models\Payment;
use App\Models\WaterReading;
use App\Models\MaintenanceRequest;
use App\Models\Inspection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    private int $receiptSeq = 1000;

    private function receipt(): string
    {
        return 'RCPT-' . ++$this->receiptSeq;
    }

    public function run(): void
    {
        // ── Super Admin ──────────────────────────────────────────────────────
        User::create([
            'name'      => 'ARMS Super Admin',
            'email'     => 'admin@arms.co.ke',
            'phone'     => '0700000000',
            'role'      => 'super_admin',
            'password'  => Hash::make('admin1234'),
            'is_active' => true,
        ]);

        // ── Landlord ─────────────────────────────────────────────────────────
        $landlord = User::create([
            'name'      => 'James Kamau',
            'email'     => 'james@arms.co.ke',
            'phone'     => '0712345678',
            'role'      => 'landlord',
            'password'  => Hash::make('password'),
            'is_active' => true,
        ]);

        // ── Caretakers ────────────────────────────────────────────────────────
        $peter = User::create([
            'name'        => 'Peter Njoroge',
            'email'       => 'peter@arms.co.ke',
            'phone'       => '0723456789',
            'role'        => 'caretaker',
            'password'    => Hash::make('password'),
            'is_active'   => true,
            'landlord_id' => $landlord->id,
        ]);

        $mary = User::create([
            'name'        => 'Mary Wanjiku',
            'email'       => 'mary@arms.co.ke',
            'phone'       => '0734567890',
            'role'        => 'caretaker',
            'password'    => Hash::make('password'),
            'is_active'   => true,
            'landlord_id' => $landlord->id,
        ]);

        // ════════════════════════════════════════════════════════════════════
        // APARTMENT 1 — Sunrise Apartments, Kasarani
        // ════════════════════════════════════════════════════════════════════
        $apt1 = Apartment::create([
            'landlord_id' => $landlord->id,
            'name'        => 'Sunrise Apartments',
            'location'    => 'Kasarani, Nairobi',
            'address'     => 'Plot 45, Mwiki Road, Kasarani',
            'water_rate'  => 60.00,
            'is_active'   => true,
        ]);
        $apt1->caretakers()->attach($peter->id);

        $bsSr   = UnitType::create(['apartment_id'=>$apt1->id,'name'=>'Bedsitter','description'=>'Self-contained bedsitter','rent_amount'=>9000]);
        $oneSr  = UnitType::create(['apartment_id'=>$apt1->id,'name'=>'1 Bedroom','description'=>'One bedroom apartment','rent_amount'=>16500]);
        $twoSr  = UnitType::create(['apartment_id'=>$apt1->id,'name'=>'2 Bedroom','description'=>'Spacious two bedroom apartment','rent_amount'=>22000]);

        // Units
        $a1 = Unit::create(['apartment_id'=>$apt1->id,'unit_type_id'=>$bsSr->id, 'unit_number'=>'A1','floor'=>'Ground','status'=>'occupied','water_meter_number'=>'MTR-A1','previous_water_reading'=>0]);
        $a2 = Unit::create(['apartment_id'=>$apt1->id,'unit_type_id'=>$bsSr->id, 'unit_number'=>'A2','floor'=>'Ground','status'=>'occupied','water_meter_number'=>'MTR-A2','previous_water_reading'=>0]);
        $a3 = Unit::create(['apartment_id'=>$apt1->id,'unit_type_id'=>$bsSr->id, 'unit_number'=>'A3','floor'=>'Ground','status'=>'vacant', 'water_meter_number'=>'MTR-A3','previous_water_reading'=>0]);
        $b1 = Unit::create(['apartment_id'=>$apt1->id,'unit_type_id'=>$oneSr->id,'unit_number'=>'B1','floor'=>'1st',   'status'=>'occupied','water_meter_number'=>'MTR-B1','previous_water_reading'=>0]);
        $b2 = Unit::create(['apartment_id'=>$apt1->id,'unit_type_id'=>$oneSr->id,'unit_number'=>'B2','floor'=>'1st',   'status'=>'occupied','water_meter_number'=>'MTR-B2','previous_water_reading'=>0]);
        $c1 = Unit::create(['apartment_id'=>$apt1->id,'unit_type_id'=>$twoSr->id,'unit_number'=>'C1','floor'=>'2nd',   'status'=>'occupied','water_meter_number'=>'MTR-C1','previous_water_reading'=>0]);
        $c2 = Unit::create(['apartment_id'=>$apt1->id,'unit_type_id'=>$twoSr->id,'unit_number'=>'C2','floor'=>'2nd',   'status'=>'vacant', 'water_meter_number'=>'MTR-C2','previous_water_reading'=>0]);

        // Tenants — Apt 1
        $t1 = Tenant::create([
            'unit_id'=>$a1->id,'apartment_id'=>$apt1->id,'landlord_id'=>$landlord->id,
            'name'=>'Grace Wambui','phone'=>'0711223344','email'=>'grace.wambui@gmail.com',
            'national_id'=>'28445610','next_of_kin_name'=>'John Wambui','next_of_kin_phone'=>'0722334455',
            'move_in_date'=>'2025-01-01','lease_end_date'=>'2026-12-31',
            'deposit_amount'=>18000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t2 = Tenant::create([
            'unit_id'=>$a2->id,'apartment_id'=>$apt1->id,'landlord_id'=>$landlord->id,
            'name'=>'Michael Odhiambo','phone'=>'0733445566','email'=>'m.odhiambo@gmail.com',
            'national_id'=>'32156780','next_of_kin_name'=>'Atieno Odhiambo','next_of_kin_phone'=>'0744556677',
            'move_in_date'=>'2025-03-01','lease_end_date'=>'2027-02-28',
            'deposit_amount'=>18000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t3 = Tenant::create([
            'unit_id'=>$b1->id,'apartment_id'=>$apt1->id,'landlord_id'=>$landlord->id,
            'name'=>'Fatuma Hassan','phone'=>'0755667788','email'=>'fatuma.h@gmail.com',
            'national_id'=>'25789340','next_of_kin_name'=>'Ahmed Hassan','next_of_kin_phone'=>'0766778899',
            'move_in_date'=>'2024-09-01','lease_end_date'=>'2026-08-31',
            'deposit_amount'=>33000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t4 = Tenant::create([
            'unit_id'=>$b2->id,'apartment_id'=>$apt1->id,'landlord_id'=>$landlord->id,
            'name'=>'David Kipchoge','phone'=>'0777889900','email'=>'d.kipchoge@gmail.com',
            'national_id'=>'30123456','next_of_kin_name'=>'Chebet Kipchoge','next_of_kin_phone'=>'0788990011',
            'move_in_date'=>'2025-06-01','lease_end_date'=>'2027-05-31',
            'deposit_amount'=>33000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t5 = Tenant::create([
            'unit_id'=>$c1->id,'apartment_id'=>$apt1->id,'landlord_id'=>$landlord->id,
            'name'=>'Sarah Mutua','phone'=>'0799001122','email'=>'sarah.mutua@gmail.com',
            'national_id'=>'27890123','next_of_kin_name'=>'Paul Mutua','next_of_kin_phone'=>'0700112233',
            'move_in_date'=>'2024-07-01','lease_end_date'=>'2026-06-30',
            'deposit_amount'=>44000,'deposit_status'=>'held','status'=>'active',
        ]);

        // ════════════════════════════════════════════════════════════════════
        // APARTMENT 2 — Greenview Estate, Ruaka
        // ════════════════════════════════════════════════════════════════════
        $apt2 = Apartment::create([
            'landlord_id' => $landlord->id,
            'name'        => 'Greenview Estate',
            'location'    => 'Ruaka, Kiambu',
            'address'     => 'Off Limuru Road, Ruaka Town',
            'water_rate'  => 65.00,
            'is_active'   => true,
        ]);
        $apt2->caretakers()->attach($mary->id);

        $stGv    = UnitType::create(['apartment_id'=>$apt2->id,'name'=>'Studio','description'=>'Compact studio unit','rent_amount'=>8500]);
        $oneGv   = UnitType::create(['apartment_id'=>$apt2->id,'name'=>'1 Bedroom','description'=>'One bedroom unit','rent_amount'=>15000]);
        $twoGv   = UnitType::create(['apartment_id'=>$apt2->id,'name'=>'2 Bedroom','description'=>'Two bedroom unit','rent_amount'=>25000]);
        $threeGv = UnitType::create(['apartment_id'=>$apt2->id,'name'=>'3 Bedroom','description'=>'Three bedroom penthouse','rent_amount'=>35000]);

        // Units
        $u101 = Unit::create(['apartment_id'=>$apt2->id,'unit_type_id'=>$stGv->id,   'unit_number'=>'101','floor'=>'Ground','status'=>'occupied','water_meter_number'=>'GV-101','previous_water_reading'=>0]);
        $u102 = Unit::create(['apartment_id'=>$apt2->id,'unit_type_id'=>$stGv->id,   'unit_number'=>'102','floor'=>'Ground','status'=>'vacant', 'water_meter_number'=>'GV-102','previous_water_reading'=>0]);
        $u201 = Unit::create(['apartment_id'=>$apt2->id,'unit_type_id'=>$oneGv->id,  'unit_number'=>'201','floor'=>'1st',   'status'=>'occupied','water_meter_number'=>'GV-201','previous_water_reading'=>0]);
        $u202 = Unit::create(['apartment_id'=>$apt2->id,'unit_type_id'=>$oneGv->id,  'unit_number'=>'202','floor'=>'1st',   'status'=>'occupied','water_meter_number'=>'GV-202','previous_water_reading'=>0]);
        $u301 = Unit::create(['apartment_id'=>$apt2->id,'unit_type_id'=>$twoGv->id,  'unit_number'=>'301','floor'=>'2nd',   'status'=>'occupied','water_meter_number'=>'GV-301','previous_water_reading'=>0]);
        $u302 = Unit::create(['apartment_id'=>$apt2->id,'unit_type_id'=>$twoGv->id,  'unit_number'=>'302','floor'=>'2nd',   'status'=>'vacant', 'water_meter_number'=>'GV-302','previous_water_reading'=>0]);
        $u401 = Unit::create(['apartment_id'=>$apt2->id,'unit_type_id'=>$threeGv->id,'unit_number'=>'401','floor'=>'3rd',   'status'=>'occupied','water_meter_number'=>'GV-401','previous_water_reading'=>0]);

        // Tenants — Apt 2
        $t6 = Tenant::create([
            'unit_id'=>$u101->id,'apartment_id'=>$apt2->id,'landlord_id'=>$landlord->id,
            'name'=>'John Kariuki','phone'=>'0701234567','email'=>'john.kariuki@gmail.com',
            'national_id'=>'26543210','next_of_kin_name'=>'Jane Kariuki','next_of_kin_phone'=>'0712345678',
            'move_in_date'=>'2025-02-01','lease_end_date'=>'2027-01-31',
            'deposit_amount'=>17000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t7 = Tenant::create([
            'unit_id'=>$u201->id,'apartment_id'=>$apt2->id,'landlord_id'=>$landlord->id,
            'name'=>'Agnes Akinyi','phone'=>'0713456789','email'=>'agnes.akinyi@gmail.com',
            'national_id'=>'29876543','next_of_kin_name'=>'Otieno Akinyi','next_of_kin_phone'=>'0724567890',
            'move_in_date'=>'2024-11-01','lease_end_date'=>'2026-10-31',
            'deposit_amount'=>30000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t8 = Tenant::create([
            'unit_id'=>$u202->id,'apartment_id'=>$apt2->id,'landlord_id'=>$landlord->id,
            'name'=>'Robert Kambo','phone'=>'0725678901','email'=>'r.kambo@gmail.com',
            'national_id'=>'31234567','next_of_kin_name'=>'Susan Kambo','next_of_kin_phone'=>'0736789012',
            'move_in_date'=>'2025-04-01','lease_end_date'=>'2027-03-31',
            'deposit_amount'=>30000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t9 = Tenant::create([
            'unit_id'=>$u301->id,'apartment_id'=>$apt2->id,'landlord_id'=>$landlord->id,
            'name'=>'Joyce Mwende','phone'=>'0737890123','email'=>'joyce.mwende@gmail.com',
            'national_id'=>'24567890','next_of_kin_name'=>'Dennis Mwende','next_of_kin_phone'=>'0748901234',
            'move_in_date'=>'2024-05-01','lease_end_date'=>'2026-04-30',
            'deposit_amount'=>50000,'deposit_status'=>'held','status'=>'active',
        ]);
        $t10 = Tenant::create([
            'unit_id'=>$u401->id,'apartment_id'=>$apt2->id,'landlord_id'=>$landlord->id,
            'name'=>'Brian Otieno','phone'=>'0749012345','email'=>'brian.otieno@gmail.com',
            'national_id'=>'33456789','next_of_kin_name'=>'Linda Otieno','next_of_kin_phone'=>'0750123456',
            'move_in_date'=>'2025-01-01','lease_end_date'=>'2026-12-31',
            'deposit_amount'=>70000,'deposit_status'=>'held','status'=>'active',
        ]);

        // ════════════════════════════════════════════════════════════════════
        // PAYMENTS — 4 months: Mar, Apr, May, Jun 2026
        // David Kipchoge (t4/B2) is a defaulter — skipped Apr, May, Jun
        // ════════════════════════════════════════════════════════════════════
        $payments = [
            // Grace Wambui — A1 — Bedsitter — 9,000
            [$t1,$a1,$apt1,'2026-03-03','2026-03','rent',9000,'mpesa','QB3X4E5R'],
            [$t1,$a1,$apt1,'2026-04-02','2026-04','rent',9000,'mpesa','QC4Y5F6S'],
            [$t1,$a1,$apt1,'2026-05-04','2026-05','rent',9000,'mpesa','QD5Z6G7T'],
            [$t1,$a1,$apt1,'2026-06-02','2026-06','rent',9000,'mpesa','QE6Z7G8U'],

            // Michael Odhiambo — A2 — Bedsitter — 9,000
            [$t2,$a2,$apt1,'2026-03-05','2026-03','rent',9000,'cash',null],
            [$t2,$a2,$apt1,'2026-04-05','2026-04','rent',9000,'cash',null],
            [$t2,$a2,$apt1,'2026-05-06','2026-05','rent',9000,'mpesa','QF7A8H9V'],
            [$t2,$a2,$apt1,'2026-06-04','2026-06','rent',9000,'cash',null],

            // Fatuma Hassan — B1 — 1BR — 16,500
            [$t3,$b1,$apt1,'2026-03-01','2026-03','rent',16500,'mpesa','QG8B9I0W'],
            [$t3,$b1,$apt1,'2026-04-01','2026-04','rent',16500,'mpesa','QH9C0J1X'],
            [$t3,$b1,$apt1,'2026-05-02','2026-05','rent',16500,'bank_transfer','TXN-MAY-338'],
            [$t3,$b1,$apt1,'2026-06-01','2026-06','rent',16500,'mpesa','QI0D1K2Y'],

            // David Kipchoge — B2 — 1BR — 16,500 — defaulter (paid Mar only)
            [$t4,$b2,$apt1,'2026-03-02','2026-03','rent',16500,'mpesa','QJ1E2L3Z'],

            // Sarah Mutua — C1 — 2BR — 22,000
            [$t5,$c1,$apt1,'2026-03-01','2026-03','rent',22000,'bank_transfer','TXN-MAR-101'],
            [$t5,$c1,$apt1,'2026-04-01','2026-04','rent',22000,'bank_transfer','TXN-APR-102'],
            [$t5,$c1,$apt1,'2026-05-01','2026-05','rent',22000,'bank_transfer','TXN-MAY-103'],
            [$t5,$c1,$apt1,'2026-06-01','2026-06','rent',22000,'bank_transfer','TXN-JUN-104'],

            // John Kariuki — 101 — Studio — 8,500
            [$t6,$u101,$apt2,'2026-03-04','2026-03','rent',8500,'mpesa','QK2F3M4A'],
            [$t6,$u101,$apt2,'2026-04-03','2026-04','rent',8500,'mpesa','QL3G4N5B'],
            [$t6,$u101,$apt2,'2026-05-03','2026-05','rent',8500,'cash',null],
            [$t6,$u101,$apt2,'2026-06-03','2026-06','rent',8500,'mpesa','QM4H5O6C'],

            // Agnes Akinyi — 201 — 1BR — 15,000
            [$t7,$u201,$apt2,'2026-03-02','2026-03','rent',15000,'mpesa','QN5I6P7D'],
            [$t7,$u201,$apt2,'2026-04-02','2026-04','rent',15000,'mpesa','QO6J7Q8E'],
            [$t7,$u201,$apt2,'2026-05-05','2026-05','rent',15000,'mpesa','QP7K8R9F'],
            [$t7,$u201,$apt2,'2026-06-02','2026-06','rent',15000,'mpesa','QQ8L9S0G'],

            // Robert Kambo — 202 — 1BR — 15,000
            [$t8,$u202,$apt2,'2026-03-06','2026-03','rent',15000,'cash',null],
            [$t8,$u202,$apt2,'2026-04-07','2026-04','rent',15000,'cash',null],
            [$t8,$u202,$apt2,'2026-05-08','2026-05','rent',15000,'mpesa','QR9M0T1H'],
            [$t8,$u202,$apt2,'2026-06-05','2026-06','rent',15000,'cash',null],

            // Joyce Mwende — 301 — 2BR — 25,000
            [$t9,$u301,$apt2,'2026-03-01','2026-03','rent',25000,'bank_transfer','TXN-MAR-201'],
            [$t9,$u301,$apt2,'2026-04-01','2026-04','rent',25000,'bank_transfer','TXN-APR-202'],
            [$t9,$u301,$apt2,'2026-05-02','2026-05','rent',25000,'bank_transfer','TXN-MAY-203'],
            [$t9,$u301,$apt2,'2026-06-01','2026-06','rent',25000,'bank_transfer','TXN-JUN-204'],

            // Brian Otieno — 401 — 3BR — 35,000
            [$t10,$u401,$apt2,'2026-03-03','2026-03','rent',35000,'bank_transfer','TXN-MAR-301'],
            [$t10,$u401,$apt2,'2026-04-03','2026-04','rent',35000,'bank_transfer','TXN-APR-302'],
            [$t10,$u401,$apt2,'2026-05-03','2026-05','rent',35000,'bank_transfer','TXN-MAY-303'],
            [$t10,$u401,$apt2,'2026-06-03','2026-06','rent',35000,'bank_transfer','TXN-JUN-304'],
        ];

        foreach ($payments as [$tenant, $unit, $apt, $date, $period, $type, $amount, $mode, $ref]) {
            Payment::create([
                'tenant_id'        => $tenant->id,
                'unit_id'          => $unit->id,
                'apartment_id'     => $apt->id,
                'landlord_id'      => $landlord->id,
                'recorded_by'      => $landlord->id,
                'receipt_number'   => $this->receipt(),
                'amount'           => $amount,
                'payment_type'     => $type,
                'payment_mode'     => $mode,
                'reference_number' => $ref,
                'payment_date'     => $date,
                'period_month'     => $period,
            ]);
        }

        // ════════════════════════════════════════════════════════════════════
        // WATER READINGS — Mar, Apr, May 2026
        // [unit, apartment, caretaker, prev, curr, rate, period, date, is_paid]
        // ════════════════════════════════════════════════════════════════════
        $waterData = [
            // Sunrise Apartments — recorded by Peter (rate 60/m³)
            [$a1,$apt1,$peter,  100,116, 60,'2026-03','2026-03-28',true],
            [$a1,$apt1,$peter,  116,133, 60,'2026-04','2026-04-27',true],
            [$a1,$apt1,$peter,  133,150, 60,'2026-05','2026-05-29',false],

            [$a2,$apt1,$peter,   85,103, 60,'2026-03','2026-03-28',true],
            [$a2,$apt1,$peter,  103,122, 60,'2026-04','2026-04-27',true],
            [$a2,$apt1,$peter,  122,140, 60,'2026-05','2026-05-29',false],

            [$b1,$apt1,$peter,  200,228, 60,'2026-03','2026-03-28',true],
            [$b1,$apt1,$peter,  228,257, 60,'2026-04','2026-04-27',true],
            [$b1,$apt1,$peter,  257,285, 60,'2026-05','2026-05-29',false],

            [$b2,$apt1,$peter,  180,206, 60,'2026-03','2026-03-28',true],
            [$b2,$apt1,$peter,  206,232, 60,'2026-04','2026-04-27',false],
            [$b2,$apt1,$peter,  232,258, 60,'2026-05','2026-05-29',false],

            [$c1,$apt1,$peter,  300,348, 60,'2026-03','2026-03-28',true],
            [$c1,$apt1,$peter,  348,395, 60,'2026-04','2026-04-27',true],
            [$c1,$apt1,$peter,  395,442, 60,'2026-05','2026-05-29',false],

            // Greenview Estate — recorded by Mary (rate 65/m³)
            [$u101,$apt2,$mary,  50, 65, 65,'2026-03','2026-03-30',true],
            [$u101,$apt2,$mary,  65, 81, 65,'2026-04','2026-04-28',true],
            [$u101,$apt2,$mary,  81, 96, 65,'2026-05','2026-05-31',false],

            [$u201,$apt2,$mary, 120,148, 65,'2026-03','2026-03-30',true],
            [$u201,$apt2,$mary, 148,177, 65,'2026-04','2026-04-28',true],
            [$u201,$apt2,$mary, 177,206, 65,'2026-05','2026-05-31',false],

            [$u202,$apt2,$mary, 140,167, 65,'2026-03','2026-03-30',true],
            [$u202,$apt2,$mary, 167,195, 65,'2026-04','2026-04-28',true],
            [$u202,$apt2,$mary, 195,224, 65,'2026-05','2026-05-31',false],

            [$u301,$apt2,$mary, 260,308, 65,'2026-03','2026-03-30',true],
            [$u301,$apt2,$mary, 308,355, 65,'2026-04','2026-04-28',true],
            [$u301,$apt2,$mary, 355,402, 65,'2026-05','2026-05-31',false],

            [$u401,$apt2,$mary, 400,460, 65,'2026-03','2026-03-30',true],
            [$u401,$apt2,$mary, 460,522, 65,'2026-04','2026-04-28',true],
            [$u401,$apt2,$mary, 522,584, 65,'2026-05','2026-05-31',false],
        ];

        foreach ($waterData as [$unit, $apt, $caretaker, $prev, $curr, $rate, $period, $date, $paid]) {
            $used   = $curr - $prev;
            $billed = $used * $rate;
            WaterReading::create([
                'unit_id'          => $unit->id,
                'apartment_id'     => $apt->id,
                'landlord_id'      => $landlord->id,
                'recorded_by'      => $caretaker->id,
                'previous_reading' => $prev,
                'current_reading'  => $curr,
                'units_used'       => $used,
                'rate_per_unit'    => $rate,
                'amount_billed'    => $billed,
                'period_month'     => $period,
                'reading_date'     => $date,
                'is_paid'          => $paid,
            ]);

            // Record water payment for paid readings
            if ($paid) {
                Payment::create([
                    'tenant_id'        => $unit->activeTenant?->id ?? $unit->tenants()->latest()->first()?->id,
                    'unit_id'          => $unit->id,
                    'apartment_id'     => $apt->id,
                    'landlord_id'      => $landlord->id,
                    'recorded_by'      => $landlord->id,
                    'receipt_number'   => $this->receipt(),
                    'amount'           => $billed,
                    'payment_type'     => 'water',
                    'payment_mode'     => 'mpesa',
                    'reference_number' => null,
                    'payment_date'     => $date,
                    'period_month'     => $period,
                ]);
            }
        }

        // ════════════════════════════════════════════════════════════════════
        // MAINTENANCE REQUESTS
        // ════════════════════════════════════════════════════════════════════
        $maintenanceData = [
            [$a1->id,$apt1->id,'Leaking kitchen tap','The kitchen tap drips constantly, wasting water.','medium','resolved',$peter->id,$landlord->id,'2026-03-10',1500,'Replaced tap washer and tightened fittings.','2026-03-12'],
            [$b1->id,$apt1->id,'Broken window latch','Bedroom window latch is broken, security risk.','high','resolved',$peter->id,$landlord->id,'2026-04-02',800,'Replaced window latch mechanism.','2026-04-03'],
            [$c1->id,$apt1->id,'Electrical fault in living room','Power outlet sparking intermittently.','urgent','resolved',$peter->id,$landlord->id,'2026-04-15',3500,'Replaced faulty wiring and outlet. Certified by electrician.','2026-04-16'],
            [$b2->id,$apt1->id,'Blocked drainage in bathroom','Bathroom drain is slow, causing flooding when showering.','medium','in_progress',$peter->id,$landlord->id,'2026-05-20',null,null,null],
            [$a2->id,$apt1->id,'Broken door lock','Main door lock is jammed and hard to open.','high','pending',$peter->id,$landlord->id,'2026-06-01',null,null,null],
            [$u201->id,$apt2->id,'Ceiling paint peeling','Large patches of paint peeling in the bedroom ceiling.','low','resolved',$mary->id,$landlord->id,'2026-03-20',2200,'Ceiling repainted — two coats applied.','2026-03-25'],
            [$u301->id,$apt2->id,'Water pressure too low','Water pressure drops significantly in the morning.','medium','resolved',$mary->id,$landlord->id,'2026-04-10',5000,'Replaced pressure booster pump on 2nd floor riser.','2026-04-14'],
            [$u401->id,$apt2->id,'Air conditioning unit faulty','AC unit making loud noise and not cooling properly.','high','in_progress',$mary->id,$landlord->id,'2026-05-18',null,null,null],
            [$u101->id,$apt2->id,'Cracked bathroom tiles','Two floor tiles cracked near shower area.','low','pending',$mary->id,$landlord->id,'2026-06-03',null,null,null],
        ];

        foreach ($maintenanceData as [$unitId,$aptId,$title,$desc,$priority,$status,$reportedBy,$landlordId,$createdAt,$cost,$notes,$resolvedDate]) {
            MaintenanceRequest::create([
                'unit_id'          => $unitId,
                'apartment_id'     => $aptId,
                'landlord_id'      => $landlordId,
                'reported_by'      => $reportedBy,
                'assigned_to'      => $reportedBy,
                'title'            => $title,
                'description'      => $desc,
                'priority'         => $priority,
                'status'           => $status,
                'repair_cost'      => $cost,
                'resolved_date'    => $resolvedDate,
                'resolution_notes' => $notes,
                'created_at'       => $createdAt,
                'updated_at'       => $createdAt,
            ]);
        }

        // ════════════════════════════════════════════════════════════════════
        // INSPECTIONS — check-in for each tenant
        // ════════════════════════════════════════════════════════════════════
        $inspectionData = [
            [$a1->id,$t1->id,$apt1->id,'2025-01-01','good','good','good','good','good','good','good','good'],
            [$a2->id,$t2->id,$apt1->id,'2025-03-01','good','good','good','good','good','good','good','good'],
            [$b1->id,$t3->id,$apt1->id,'2024-09-01','good','fair','good','good','good','good','good','good'],
            [$b2->id,$t4->id,$apt1->id,'2025-06-01','good','good','good','good','good','good','good','good'],
            [$c1->id,$t5->id,$apt1->id,'2024-07-01','good','good','good','good','good','good','good','fair'],
            [$u101->id,$t6->id,$apt2->id,'2025-02-01','good','good','good','good','good','good','good','good'],
            [$u201->id,$t7->id,$apt2->id,'2024-11-01','fair','good','good','good','good','good','good','good'],
            [$u202->id,$t8->id,$apt2->id,'2025-04-01','good','good','good','good','good','good','good','good'],
            [$u301->id,$t9->id,$apt2->id,'2024-05-01','good','good','good','good','good','good','good','good'],
            [$u401->id,$t10->id,$apt2->id,'2025-01-01','good','good','good','good','good','good','good','good'],
        ];

        foreach ($inspectionData as [$unitId,$tenantId,$aptId,$date,$walls,$windows,$doors,$floor,$sink,$toilet,$electrical,$water]) {
            Inspection::create([
                'unit_id'       => $unitId,
                'tenant_id'     => $tenantId,
                'apartment_id'  => $aptId,
                'landlord_id'   => $landlord->id,
                'conducted_by'  => $landlord->id,
                'type'          => 'check_in',
                'inspection_date' => $date,
                'walls'         => $walls,
                'windows'       => $windows,
                'doors'         => $doors,
                'floor'         => $floor,
                'sink'          => $sink,
                'toilet'        => $toilet,
                'electrical'    => $electrical,
                'water_system'  => $water,
                'is_complete'   => true,
                'created_at'    => $date,
                'updated_at'    => $date,
            ]);
        }
    }
}
