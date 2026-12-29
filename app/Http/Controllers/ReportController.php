<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Services\Reports;
use App\Support\CurrentCompany;
use App\Support\Staff;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request, CurrentCompany $current, Reports $reports, string $format = 'tela'): Response|\Illuminate\View\View
    {
        Gate::authorize('viewAny', Equipment::class); // gestor, suporte e master

        $data = $request->validate(['de' => ['nullable', 'date_format:Y-m-d'], 'ate' => ['nullable', 'date_format:Y-m-d']]);
        $tz = config('ideiadesk.timezone');
        $from = CarbonImmutable::parse($data['de'] ?? now($tz)->subDays(29)->toDateString(), $tz);
        $to = CarbonImmutable::parse($data['ate'] ?? now($tz)->toDateString(), $tz);

        $tickets = $reports->tickets($request->user(), Staff::managedCompanyIds($request->user(), $current->ids()), $from, $to);
        $period = $from->format('d/m/Y').' a '.$to->format('d/m/Y');
        $file = 'chamados-'.$from->format('Ymd').'-'.$to->format('Ymd');

        if ($format === 'csv') {
            return $this->csv($tickets, "{$file}.csv");
        }

        $view = ['report' => $reports->build($tickets), 'from' => $from, 'to' => $to, 'period' => $period, 'company' => $current->get()?->trade_name];

        return $format === 'pdf'
            ? Pdf::loadView('reports.pdf', $view + ['tickets' => $tickets])->setPaper('a4')->download("{$file}.pdf")
            : view('reports.index', $view);
    }

    /** CSV com ponto e vírgula e BOM: abre direto no Excel em português. */
    private function csv($tickets, string $name): Response
    {
        $tz = config('ideiadesk.timezone');
        // Célula que começa com = + - @ viraria fórmula no Excel
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($tickets, $tz, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Número', 'Aberto em', 'Loja', 'Título', 'Categoria', 'Prioridade', 'Status', 'Solicitante', 'Responsável', 'Resolvido em', 'Minutos'], ';', '"', '');
            foreach ($tickets as $t) {
                fputcsv($out, array_map($safe, [
                    $t->number, $t->created_at->timezone($tz)->format('d/m/Y H:i'), $t->company->trade_name, $t->title, $t->category?->name,
                    $t->priority->label(), $t->status->label(), $t->requester->name, $t->assignee?->name,
                    $t->resolved_at?->timezone($tz)->format('d/m/Y H:i'), (int) $t->time_entries_sum_minutes,
                ]), ';', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
