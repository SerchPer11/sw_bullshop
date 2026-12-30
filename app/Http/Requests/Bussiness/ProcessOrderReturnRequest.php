<?php

namespace App\Http\Requests\Bussiness;

use App\Models\Bussiness\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProcessOrderReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.staff.return') ?? false;
    }

    public function rules(): array
    {
        return [
            'package_received' => ['accepted'],
            'criteria' => ['required', 'array:unused,clean,unmodified,packaging_complete'],
            'criteria.unused' => ['required', 'boolean'],
            'criteria.clean' => ['required', 'boolean'],
            'criteria.unmodified' => ['required', 'boolean'],
            'criteria.packaging_complete' => ['required', 'boolean'],
            'inspection_notes' => ['nullable', 'string', 'max:2000'],
            'refund_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $criteria = $this->input('criteria', []);
                $meetsAllCriteria = collect($criteria)
                    ->every(fn ($value): bool => filter_var($value, FILTER_VALIDATE_BOOLEAN));

                if ($meetsAllCriteria) {
                    return;
                }

                if (blank($this->input('inspection_notes'))) {
                    $validator->errors()->add('inspection_notes', 'Describe qué criterio de devolución no se cumplió.');
                }

                if (! $this->filled('refund_amount')) {
                    $validator->errors()->add('refund_amount', 'Indica el monto parcial que se devolverá.');

                    return;
                }

                $orderTotal = Order::query()
                    ->where('order_number', $this->route('orderNumber'))
                    ->value('total_amount');

                if ($orderTotal !== null && bccomp((string) $this->input('refund_amount'), (string) $orderTotal, 2) >= 0) {
                    $validator->errors()->add('refund_amount', 'El reembolso parcial debe ser menor al total pagado.');
                }
            },
        ];
    }
}
