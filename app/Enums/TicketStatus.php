<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Novo = 'novo';
    case Aberto = 'aberto';
    case Triagem = 'triagem';
    case Atendimento = 'atendimento';
    case AguardandoSolicitante = 'aguardando_solicitante';
    case AguardandoTerceiro = 'aguardando_terceiro';
    case Execucao = 'execucao';
    case Resolvido = 'resolvido';
    case Concluido = 'concluido';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Novo => 'Novo',
            self::Aberto => 'Aberto',
            self::Triagem => 'Em triagem',
            self::Atendimento => 'Em atendimento',
            self::AguardandoSolicitante => 'Aguardando solicitante',
            self::AguardandoTerceiro => 'Aguardando terceiro',
            self::Execucao => 'Em execução',
            self::Resolvido => 'Resolvido',
            self::Concluido => 'Concluído',
            self::Cancelado => 'Cancelado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Novo => 'primary',
            self::Aberto, self::Triagem, self::Atendimento, self::Execucao => 'info',
            self::AguardandoSolicitante, self::AguardandoTerceiro => 'warning',
            self::Resolvido, self::Concluido => 'success',
            self::Cancelado => 'secondary',
        };
    }

    public function isFinished(): bool
    {
        return in_array($this, [self::Concluido, self::Cancelado], true);
    }
}
