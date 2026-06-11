<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\WaterReading;
use App\Services\WaterBillingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Payment::with(['tenant:id,name','unit:id,unit_number','recordedBy:id,name','apartment:id,name']);

        if ($user->isLandlord()) {
            $query->where('landlord_id', $user->id);
        } elseif ($user->isCaretaker()) {
            $aptIds = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('apartment_id', $aptIds);
        }

        if ($request->apartment_id) $query->where('apartment_id', $request->apartment_id);
        if ($request->tenant_id)    $query->where('tenant_id', $request->tenant_id);
        if ($request->period_month) $query->where('period_month', $request->period_month);
        if ($request->payment_type) $query->where('payment_type', $request->payment_type);

        return response()->json($query->latest()->paginate(25));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tenant_id'        => 'required|exists:tenants,id',
            'amount'           => 'required|numeric|min:1',
            'payment_type'     => 'required|in:rent,water,service_charge,penalty,deposit',
            'payment_mode'     => 'required|in:mpesa,cash,bank_transfer',
            'reference_number' => 'nullable|string|max:80',
            'payment_date'     => 'required|date',
            'period_month'     => 'required|string|size:7',
            'notes'            => 'nullable|string',
        ]);

        if (in_array($data['payment_mode'],['mpesa','bank_transfer']) && empty($data['reference_number'])) {
            return response()->json(['message' => 'Reference number is required for M-Pesa and Bank Transfer.'], 422);
        }
        if ($data['payment_mode'] === 'cash') $data['reference_number'] = 'N/A';

        $tenant = Tenant::with('unit.apartment')->findOrFail($data['tenant_id']);
        $data['unit_id']      = $tenant->unit_id;
        $data['apartment_id'] = $tenant->apartment_id;
        $data['landlord_id']  = $tenant->landlord_id;
        $data['recorded_by']  = $request->user()->id;

        $payment = Payment::create($data);
        return response()->json($payment->load('tenant:id,name','unit:id,unit_number','recordedBy:id,name'), 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        return response()->json($payment->load(['tenant','unit.unitType','apartment','recordedBy:id,name','landlord:id,name,phone']));
    }

    /** Data for generating the receipt PDF */
    public function receiptData(Payment $payment): JsonResponse
    {
        $payment->load(['tenant','unit.unitType','apartment','recordedBy:id,name','landlord:id,name,phone']);
        return response()->json([
            'receipt_number'     => $payment->receipt_number,
            'tenant_name'        => $payment->tenant->name,
            'tenant_phone'       => $payment->tenant->phone,
            'tenant_national_id' => $payment->tenant->national_id,
            'unit_number'        => $payment->unit->unit_number,
            'unit_type'          => $payment->unit->unitType->name ?? '',
            'apartment_name'     => $payment->apartment->name,
            'apartment_location' => $payment->apartment->location,
            'landlord_name'      => $payment->landlord->name,
            'landlord_phone'     => $payment->landlord->phone,
            'amount'             => $payment->amount,
            'payment_type'       => $payment->payment_type,
            'payment_mode'       => $payment->payment_mode,
            'reference_number'   => $payment->reference_number ?? 'N/A',
            'payment_date'       => $payment->payment_date?->format('d/m/Y'),
            'period_month'       => $payment->period_month,
            'notes'              => $payment->notes,
            'recorded_by'        => $payment->recordedBy->name,
            'generated_at'       => now()->format('d M Y H:i'),
        ]);
    }
}

class WaterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = WaterReading::with(['unit:id,unit_number','recorder:id,name','apartment:id,name']);

        if ($user->isLandlord()) $query->where('landlord_id', $user->id);
        elseif ($user->isCaretaker()) {
            $aptIds = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('apartment_id', $aptIds);
        }

        if ($request->apartment_id) $query->where('apartment_id', $request->apartment_id);
        if ($request->period_month) $query->where('period_month', $request->period_month);
        if ($request->unit_id)      $query->where('unit_id', $request->unit_id);

        return response()->json($query->latest()->get());
    }

    public function store(Request $request, WaterBillingService $service): JsonResponse
    {
        $data = $request->validate([
            'unit_id'         => 'required|exists:units,id',
            'current_reading' => 'required|numeric|min:0',
            'period_month'    => 'required|string|size:7',
            'reading_date'    => 'required|date',
        ]);

        $unit = Unit::with('apartment')->findOrFail($data['unit_id']);

        if ((float)$data['current_reading'] < (float)$unit->previous_water_reading) {
            return response()->json([
                'message' => "Current reading ({$data['current_reading']}) cannot be less than previous reading ({$unit->previous_water_reading}).",
            ], 422);
        }

        $existing = WaterReading::where('unit_id',$unit->id)->where('period_month',$data['period_month'])->first();
        if ($existing) {
            return response()->json(['message' => "A reading for period {$data['period_month']} already exists."], 422);
        }

        $reading = $service->recordReading(
            $unit,
            (float)$data['current_reading'],
            $request->user()->id,
            $data['period_month'],
            $data['reading_date']
        );

        return response()->json($reading->load('unit:id,unit_number','recorder:id,name'), 201);
    }
}
