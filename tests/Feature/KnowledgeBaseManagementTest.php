<?php

namespace Tests\Feature;

use App\Models\Damage;
use App\Models\Rule;
use App\Models\Symptom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeBaseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_is_forbidden_from_knowledge_base_endpoints(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->get(route('admin.knowledge-base.index'))->assertStatus(403);
        $this->actingAs($user)->post(route('admin.knowledge-base.symptoms.store'), [
            'code' => 'G999',
            'name' => 'Hack',
            'question_text' => 'Hack?',
        ])->assertStatus(403);
    }

    public function test_admin_can_crud_symptoms_and_duplicate_code_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.knowledge-base.symptoms.store'), [
            'code' => 'g201',
            'name' => 'Mesin brebet',
            'question_text' => 'Apakah mesin terasa brebet saat digas?',
        ])->assertRedirect();

        $symptom = Symptom::where('code', 'G201')->firstOrFail();

        // Duplicate code rejected
        $this->actingAs($admin)->post(route('admin.knowledge-base.symptoms.store'), [
            'code' => 'G201',
            'name' => 'Duplicate',
            'question_text' => 'Duplicate?',
        ])->assertSessionHasErrors('code');

        // Update
        $this->actingAs($admin)->put(route('admin.knowledge-base.symptoms.update', $symptom), [
            'code' => 'G201',
            'name' => 'Mesin brebet parah',
            'question_text' => 'Apakah mesin brebet di putaran rendah?',
            'is_active' => true,
        ])->assertRedirect();
        $this->assertSame('Mesin brebet parah', $symptom->fresh()->name);

        // Delete unused symptom succeeds
        $this->actingAs($admin)->delete(route('admin.knowledge-base.symptoms.destroy', $symptom))->assertRedirect();
        $this->assertDatabaseMissing('symptoms', ['id' => $symptom->id]);
    }

    public function test_admin_can_crud_damages_and_duplicate_code_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.knowledge-base.damages.store'), [
            'code' => 'K201',
            'name' => 'Indikasi Injektor Kotor',
            'system_category' => 'Bahan Bakar',
            'severity' => 'medium',
            'recommended_action' => 'Periksa dan bersihkan injektor di bengkel.',
        ])->assertRedirect();

        $this->assertDatabaseHas('damages', ['code' => 'K201']);

        $this->actingAs($admin)->post(route('admin.knowledge-base.damages.store'), [
            'code' => 'K201',
            'name' => 'Duplikat',
            'system_category' => 'Bahan Bakar',
            'severity' => 'low',
        ])->assertSessionHasErrors('code');
    }

    public function test_rule_creation_rejects_missing_conditions_duplicates_and_invalid_references(): void
    {
        $expert = User::factory()->expert()->create();
        $symptom = Symptom::factory()->create(['code' => 'G301']);
        $damage = Damage::factory()->create(['code' => 'K301']);

        // Missing conditions
        $this->actingAs($expert)->post(route('admin.knowledge-base.rules.store'), [
            'code' => 'R301',
            'name' => 'Empty Rule',
            'damage_id' => $damage->id,
            'conditions' => [],
        ])->assertSessionHasErrors('conditions');

        // Duplicate symptom in same rule
        $this->actingAs($expert)->post(route('admin.knowledge-base.rules.store'), [
            'code' => 'R302',
            'name' => 'Dup Cond',
            'damage_id' => $damage->id,
            'conditions' => [
                ['symptom_id' => $symptom->id, 'expected_answer' => 'yes'],
                ['symptom_id' => $symptom->id, 'expected_answer' => 'no'],
            ],
        ])->assertSessionHasErrors('conditions.0.symptom_id');

        // Invalid references
        $this->actingAs($expert)->post(route('admin.knowledge-base.rules.store'), [
            'code' => 'R303',
            'name' => 'Invalid Ref',
            'damage_id' => 999999,
            'conditions' => [
                ['symptom_id' => 999999, 'expected_answer' => 'yes'],
            ],
        ])->assertSessionHasErrors(['damage_id', 'conditions.0.symptom_id']);
    }

    public function test_rule_approval_workflow_and_active_guard_br002(): void
    {
        $expert = User::factory()->expert()->create();
        $s1 = Symptom::factory()->create(['code' => 'G401']);
        $s2 = Symptom::factory()->create(['code' => 'G402']);
        $damage = Damage::factory()->create(['code' => 'K401']);

        // Create draft rule
        $this->actingAs($expert)->post(route('admin.knowledge-base.rules.store'), [
            'code' => 'R401',
            'name' => 'Rule Pengapian Uji',
            'damage_id' => $damage->id,
            'priority' => 15,
            'conditions' => [
                ['symptom_id' => $s1->id, 'expected_answer' => 'yes'],
                ['symptom_id' => $s2->id, 'expected_answer' => 'no'],
            ],
        ])->assertRedirect();

        $rule = Rule::where('code', 'R401')->firstOrFail();
        $this->assertSame(Rule::STATUS_DRAFT, $rule->approval_status);
        $this->assertFalse($rule->is_active);
        $this->assertCount(2, $rule->ruleDetails);

        // Cannot activate draft rule (BR-002)
        $this->actingAs($expert)->patch(route('admin.knowledge-base.rules.toggle', $rule), [
            'is_active' => true,
        ])->assertSessionHasErrors('is_active');
        $this->assertFalse($rule->fresh()->is_active);
        $this->assertFalse(Rule::inferable()->where('id', $rule->id)->exists());

        // Cannot approve without expert_reference
        $this->actingAs($expert)->patch(route('admin.knowledge-base.rules.approval', $rule), [
            'approval_status' => Rule::STATUS_APPROVED,
            'expert_reference' => '',
        ])->assertSessionHasErrors('expert_reference');

        // Approve with reference -> then activate
        $this->actingAs($expert)->patch(route('admin.knowledge-base.rules.approval', $rule), [
            'approval_status' => Rule::STATUS_APPROVED,
            'expert_reference' => 'Validasi Mekanik Senior Bintang Motor 2026',
        ])->assertSessionHasNoErrors();

        $this->assertSame(Rule::STATUS_APPROVED, $rule->fresh()->approval_status);
        $this->assertNotNull($rule->fresh()->approved_at);

        $this->actingAs($expert)->patch(route('admin.knowledge-base.rules.toggle', $rule), [
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($rule->fresh()->is_active);
        $this->assertTrue(Rule::inferable()->where('id', $rule->id)->exists());

        // Deactivate -> excluded from inferable
        $this->actingAs($expert)->patch(route('admin.knowledge-base.rules.toggle', $rule), [
            'is_active' => false,
        ])->assertSessionHasNoErrors();
        $this->assertFalse(Rule::inferable()->where('id', $rule->id)->exists());

        // Deleting a symptom used by a rule is safely prevented
        $this->actingAs($expert)->delete(route('admin.knowledge-base.symptoms.destroy', $s1))
            ->assertSessionHasErrors('symptom');
    }
}
