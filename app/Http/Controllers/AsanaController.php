<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Ticket;
use App\Services\AsanaImporter;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AsanaController extends Controller
{
    public function __construct(private AsanaImporter $importer) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage-platform');
        $rows = $this->rows($request);
        $existing = $rows ? Ticket::whereIn('external_id', array_column($rows, 'Task ID'))->pluck('external_id')->flip() : collect();
        $new = collect($rows)->unique('Task ID')->reject(fn ($r) => $existing->has($r['Task ID']));

        return view('asana.index', [
            'rows' => $rows,
            'new' => $new,
            'projects' => $new->groupBy(fn ($r) => $this->importer->project($r))->map(fn ($g) => [
                'total' => $g->count(), 'stores' => $g->filter(fn ($r) => $this->importer->store($r))->count(),
            ]),
            'pending' => $new->where('Completed At', ''),
            'companies' => Company::where('is_active', true)->orderBy('trade_name')->get(),
            'already' => $existing->count(),
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        Gate::authorize('manage-platform');
        $request->validate(['files' => ['required', 'array', 'max:20'], 'files.*' => ['file', 'mimes:csv,txt', 'max:5120']]);

        $dir = 'asana/envio-'.Str::random(20);
        foreach ($request->file('files') as $i => $file) {
            try {
                $this->importer->read($file->getRealPath());
            } catch (RuntimeException $e) {
                return back()->withErrors(['files' => $file->getClientOriginalName().': '.$e->getMessage()]);
            }
            $file->storeAs($dir, "{$i}.csv", 'local');
        }
        $request->session()->put('asana_dir', $dir);

        return redirect()->route('asana.index');
    }

    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('manage-platform');
        $rows = $this->rows($request);
        abort_unless($rows, 404);

        $data = $request->validate(['map' => ['required', 'array'], 'map.*' => ['required', 'string', 'max:180'], 'open' => ['array'], 'open.*' => ['string']]);
        // O formulário usa o índice como chave porque nomes de projeto têm ponto
        $names = collect($rows)->map(fn ($r) => $this->importer->project($r))->unique()->values();
        $map = [];
        foreach ($names as $name) {
            $value = $data['map'][md5($name)] ?? '';
            $map[$name] = ctype_digit($value) ? (int) $value : $name;
        }

        $result = $this->importer->import($rows, $map, $data['open'] ?? [], $request->user());
        Storage::disk('local')->deleteDirectory($request->session()->pull('asana_dir'));
        Audit::log('asana.imported', changes: $result);

        return redirect()->route('asana.index')->with('status', "Importados {$result['imported']} chamados ({$result['open']} em aberto). {$result['skipped']} já existiam.");
    }

    private function rows(Request $request): array
    {
        $dir = $request->session()->get('asana_dir');
        if (! $dir) {
            return [];
        }

        return collect(Storage::disk('local')->files($dir))
            ->flatMap(fn ($f) => $this->importer->read(Storage::disk('local')->path($f)))->all();
    }
}
