<?php

namespace App\Policies;

use App\Models\Obra;
use App\Models\User;

class ObraPolicy
{
    /**
     * Un socio solo puede ver/operar una obra en la que participa.
     */
    public function view(User $user, Obra $obra): bool
    {
        return $this->esParticipante($user, $obra);
    }

    /**
     * Operar sobre la obra (registrar movimientos, cambiar estado).
     */
    public function update(User $user, Obra $obra): bool
    {
        return $this->esParticipante($user, $obra);
    }

    private function esParticipante(User $user, Obra $obra): bool
    {
        return $obra->participantes()->whereKey($user->id)->exists();
    }
}
