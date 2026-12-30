<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerAddressResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'street' => $this->street,
            'outdoor_number' => $this->outdoor_number,
            'indoor_number' => $this->indoor_number,
            'colony' => $this->colony,
            'city' => $this->city,
            'state' => $this->state,
            'postal_code' => $this->postal_code,
            'references' => $this->references,
        ];
    }
}
