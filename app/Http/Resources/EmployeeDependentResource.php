<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeDependentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'czn_id' => $this->czn_id,
            'gender' => $this->gender,
            'birth' => $this->birth,
            'relation' => $this->relation,
            'social_status' => $this->social_status,
            'is_deceased' => $this->is_deceased,
            'life_status' => $this->life_status,
            'status' => $this->status,
        ];
    }
}
