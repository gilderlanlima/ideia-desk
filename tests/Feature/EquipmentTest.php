<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Equipment;
use App\Models\Ticket;
use Tests\TestCase;

class EquipmentTest extends TestCase
{
    private Company $a;

    private Company $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Company::factory()->create(['trade_name' => 'Loja Alfa', 'legal_name' => 'Alfa']);
        $this->b = Company::factory()->create(['trade_name' => 'Loja Beta', 'legal_name' => 'Beta']);
    }

    private function machine(Company $company, string $name = 'PC Caixa', string $anydesk = '123 456 789'): Equipment
    {
        return Equipment::create(['company_id' => $company->id, 'type' => 'computador', 'name' => $name, 'anydesk' => $anydesk]);
    }

    public function test_master_registers_equipment_and_sees_codes_and_charts(): void
    {
        $this->actingAs($this->master());

        $this->post('/equipamentos', [
            'company_id' => $this->a->id, 'type' => 'impressora', 'name' => 'Cupom', 'status' => 'em_uso',
            'anydesk' => '987 654 321', 'teamviewer' => '111 222 333',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $item = Equipment::firstOrFail();
        $this->get('/equipamentos')->assertOk()->assertSee('987 654 321')->assertSee('anydesk:987654321', false);
        $this->get("/equipamentos/{$item->id}")->assertOk()->assertSee('111 222 333');
        $this->get("/equipamentos/{$item->id}/edit")->assertOk();
        $this->get('/equipamentos/create')->assertOk();
        $this->get('/')->assertOk()->assertSee('Equipamentos por tipo')->assertSee('Chamados por mês');
    }

    public function test_equipment_is_isolated_and_remote_codes_are_restricted(): void
    {
        $item = $this->machine($this->a);

        $this->actingAs($this->member($this->b, 'support'));
        $this->get('/equipamentos')->assertDontSee('PC Caixa');
        $this->get("/equipamentos/{$item->id}")->assertNotFound();
        $this->get("/equipamentos/{$item->id}/edit")->assertNotFound();

        $this->actingAs($this->member($this->a, 'manager'));
        $this->get("/equipamentos/{$item->id}")->assertOk()->assertDontSee('123 456 789');
        $this->get("/equipamentos/{$item->id}/edit")->assertForbidden();

        $this->actingAs($this->member($this->a, 'requester'));
        $this->get('/equipamentos')->assertForbidden();
        $this->get("/equipamentos/{$item->id}")->assertNotFound();
        $this->get('/chamados/novo')->assertOk()->assertSee('PC Caixa')->assertDontSee('123 456 789');
    }

    public function test_ticket_only_accepts_equipment_of_its_own_store(): void
    {
        $mine = $this->machine($this->a);
        $other = $this->machine($this->b, 'PC Beta', '999');
        $data = ['company_id' => $this->a->id, 'title' => 't', 'description' => 'd', 'urgent' => 0];
        $this->actingAs($this->member($this->a, 'requester'));

        $this->post('/chamados', $data + ['equipment_id' => $other->id])->assertSessionHasErrors('equipment_id');
        $this->post('/chamados', $data + ['equipment_id' => $mine->id])->assertSessionHasNoErrors();

        $ticket = Ticket::firstOrFail();
        $this->get("/chamados/{$ticket->id}")->assertSee('PC Caixa')->assertDontSee('123 456 789');
        $this->actingAs($this->member($this->a, 'support'))->get("/chamados/{$ticket->id}")->assertSee('123 456 789')->assertDontSee('PC Beta');
    }
}
