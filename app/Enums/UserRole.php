<?php

namespace App\Enums;

enum UserRole: string
{
    case Paciente = 'paciente';
    case Medico = 'medico';
}
