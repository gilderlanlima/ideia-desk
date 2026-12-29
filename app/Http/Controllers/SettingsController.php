<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Models\Category;
use App\Services\Sla;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class SettingsController extends Controller
{
    private const MAIL = ['smtp_host', 'smtp_port', 'smtp_user', 'mail_from', 'imap_host', 'imap_port', 'imap_user'];

    public function edit(Sla $sla): View
    {
        Gate::authorize('manage-platform');

        return view('settings.edit', [
            'hours' => $sla->hours(),
            'policies' => DB::table('sla_policies')->get()->keyBy('priority'),
            'priorities' => array_reverse(TicketPriority::cases()),
            'categories' => Category::orderBy('name')->get(),
            'emails' => DB::table('email_messages')->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    public function sla(Request $request): RedirectResponse
    {
        Gate::authorize('manage-platform');
        $data = $request->validate([
            'work_start' => ['required', 'date_format:H:i'],
            'work_end' => ['required', 'date_format:H:i', 'after:work_start'],
            'work_days' => ['required', 'array'], 'work_days.*' => ['integer', 'between:1,7'],
            'response' => ['required', 'array'], 'response.*' => ['required', 'numeric', 'min:0.25', 'max:1000'],
            'resolve' => ['required', 'array'], 'resolve.*' => ['required', 'numeric', 'min:0.25', 'max:5000'],
        ]);

        Settings::set('work_start', $data['work_start']);
        Settings::set('work_end', $data['work_end']);
        Settings::set('work_days', implode(',', $data['work_days']));
        foreach (TicketPriority::cases() as $p) {
            DB::table('sla_policies')->where('priority', $p->value)->update([
                'response_minutes' => (int) round($data['response'][$p->value] * 60),
                'resolve_minutes' => (int) round($data['resolve'][$p->value] * 60),
            ]);
        }
        Audit::log('settings.sla');

        return back()->with('status', 'Horário e prazos salvos. Valem para os próximos chamados.');
    }

    public function category(Request $request, ?Category $category = null): RedirectResponse
    {
        Gate::authorize('manage-platform');

        if ($category) {
            $category->update(['is_active' => ! $category->is_active]);
        } else {
            Category::create($request->validate(['name' => ['required', 'string', 'max:80', 'unique:categories,name']]));
        }

        return back()->with('status', 'Categorias atualizadas.');
    }

    public function mail(Request $request): RedirectResponse
    {
        Gate::authorize('manage-platform');
        $data = $request->validate([
            'smtp_host' => ['nullable', 'string', 'max:120'], 'smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'smtp_user' => ['nullable', 'string', 'max:180'], 'smtp_password' => ['nullable', 'string', 'max:200'],
            'mail_from' => ['nullable', 'email', 'max:180'],
            'imap_host' => ['nullable', 'string', 'max:120'], 'imap_port' => ['nullable', 'integer', 'between:1,65535'],
            'imap_user' => ['nullable', 'string', 'max:180'], 'imap_password' => ['nullable', 'string', 'max:200'],
        ]);

        foreach (self::MAIL as $key) {
            Settings::set($key, isset($data[$key]) ? (string) $data[$key] : null);
        }
        // Senha em branco mantém a que já está salva
        foreach (['smtp_password', 'imap_password'] as $key) {
            if (! empty($data[$key])) {
                Settings::set($key, $data[$key]);
            }
        }
        Audit::log('settings.mail');

        return back()->with('status', 'E-mail salvo. Envie um teste para conferir.');
    }

    public function mailTest(Request $request): RedirectResponse
    {
        Gate::authorize('manage-platform');

        if (! Settings::mailReady()) {
            return back()->withErrors(['smtp_host' => 'Preencha e salve o servidor de envio primeiro.']);
        }

        try {
            Mail::raw('Teste de envio do Ideia Desk.', fn ($m) => $m->to($request->user()->email)->subject('Ideia Desk: teste de e-mail'));
        } catch (Throwable $e) {
            return back()->withErrors(['smtp_host' => 'Não enviou: '.mb_substr($e->getMessage(), 0, 250)]);
        }

        return back()->with('status', 'E-mail de teste enviado para '.$request->user()->email.'.');
    }

    public function turnstile(Request $request): RedirectResponse
    {
        Gate::authorize('manage-platform');
        $data = $request->validate([
            'turnstile_site_key' => ['nullable', 'string', 'max:100'],
            'turnstile_secret' => ['nullable', 'string', 'max:200'],
        ]);

        Settings::set('turnstile_site_key', $data['turnstile_site_key'] ?? null);
        if (! empty($data['turnstile_secret'])) {
            Settings::set('turnstile_secret', $data['turnstile_secret']);
        }
        if (empty($data['turnstile_site_key'])) {
            Settings::set('turnstile_secret', null);
        }
        Audit::log('settings.turnstile');

        return back()->with('status', 'Verificação atualizada. Teste o login em uma janela anônima antes de sair.');
    }
}
