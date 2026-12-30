<?php

namespace App\Http\Resources\Bussiness;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderReturnResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $return = [
            'id' => $this->id,
            'received_at' => $this->dateFormat($this->received_at),
            'refund_amount' => $this->refund_amount,
            'refund_status' => $this->refund_status,
            'processed_at' => $this->dateFormat($this->processed_at),
        ];

        if ($request->routeIs('order.staff.*')) {
            $inspector = $this->inspectedBy;
            $return += [
                'criteria' => $this->criteria,
                'inspection_notes' => $this->inspection_notes,
                'inspected_by' => $inspector
                    ? trim($inspector->name.' '.$inspector->lastname)
                    : null,
            ];
        }

        return $return;
    }

    /**
     * @return array{raw: string, formatted: string, human: string}|null
     */
    private function dateFormat(?CarbonInterface $date): ?array
    {
        if (! $date) {
            return null;
        }

        return [
            'raw' => $date->toDateString(),
            'formatted' => $date->format('d-m-Y'),
            'human' => $date->translatedFormat('j \d\e F \d\e Y'),
        ];
    }
}
