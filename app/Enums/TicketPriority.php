<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Baixa = 'baixa';
    case Normal = 'normal';
    case Alta = 'alta';
    case Urgente = 'urgente';
    case Critica = 'critica';

    public function label(): string
    {
        return $this === self::Critica ? 'Crítica' : ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Baixa => 'secondary',
            self::Normal => 'primary',
            self::Alta => 'warning',
            self::Urgente, self::Critica => 'danger',
        };
    }
}
