<?php

namespace App\Enums;

enum EstadoPresupuesto: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case Aprobado = 'aprobado';
}
