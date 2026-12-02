<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KnowledgeBase\StoreDamageRequest;
use App\Http\Requests\KnowledgeBase\StoreRuleRequest;
use App\Http\Requests\KnowledgeBase\StoreSymptomRequest;
use App\Models\Damage;
use App\Models\Rule;
use App\Models\Symptom;
use App\Services\KnowledgeBaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule as ValidationRule;
use Illuminate\View\View;

class KnowledgeBaseController extends Controller
{
    public function __construct(
        private readonly KnowledgeBaseService $kbService
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'rules')->toString();
        $symptoms = Symptom::orderBy('code')->get();
        $damages = Damage::orderBy('code')->get();
        $rules = Rule::with(['damage', 'ruleDetails.symptom'])
            ->orderBy('priority')
            ->orderBy('code')
            ->get();

        return view('admin.knowledge-base.index', compact('tab', 'symptoms', 'damages', 'rules'));
    }

    public function storeSymptom(StoreSymptomRequest $request): RedirectResponse
    {
        $symptom = $this->kbService->createSymptom($request->validated());

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'symptoms'])
            ->with('success', "Gejala {$symptom->code} berhasil ditambahkan.");
    }

    public function updateSymptom(StoreSymptomRequest $request, Symptom $symptom): RedirectResponse
    {
        $this->kbService->updateSymptom($symptom, $request->validated());

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'symptoms'])
            ->with('success', "Gejala {$symptom->code} berhasil diperbarui.");
    }

    public function destroySymptom(Symptom $symptom): RedirectResponse
    {
        $code = $symptom->code;
        $this->kbService->deleteSymptom($symptom);

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'symptoms'])
            ->with('success', "Gejala {$code} berhasil dihapus.");
    }

    public function storeDamage(StoreDamageRequest $request): RedirectResponse
    {
        $damage = $this->kbService->createDamage($request->validated());

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'damages'])
            ->with('success', "Kerusakan {$damage->code} berhasil ditambahkan.");
    }

    public function updateDamage(StoreDamageRequest $request, Damage $damage): RedirectResponse
    {
        $this->kbService->updateDamage($damage, $request->validated());

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'damages'])
            ->with('success', "Kerusakan {$damage->code} berhasil diperbarui.");
    }

    public function destroyDamage(Damage $damage): RedirectResponse
    {
        $code = $damage->code;
        $this->kbService->deleteDamage($damage);

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'damages'])
            ->with('success', "Kerusakan {$code} berhasil dihapus.");
    }

    public function storeRule(StoreRuleRequest $request): RedirectResponse
    {
        $rule = $this->kbService->createRule($request->validated());

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'rules'])
            ->with('success', "Rule {$rule->code} berhasil dibuat (status: {$rule->approval_status}).");
    }

    public function updateRule(StoreRuleRequest $request, Rule $rule): RedirectResponse
    {
        $this->kbService->updateRule($rule, $request->validated());

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'rules'])
            ->with('success', "Rule {$rule->code} berhasil diperbarui.");
    }

    public function updateRuleApproval(Request $request, Rule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'approval_status' => ['required', ValidationRule::in([
                Rule::STATUS_DRAFT,
                Rule::STATUS_REVIEW,
                Rule::STATUS_APPROVED,
                Rule::STATUS_REJECTED,
            ])],
            'expert_reference' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->kbService->updateRuleApproval(
            $rule,
            $validated['approval_status'],
            $validated['expert_reference'] ?? null
        );

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'rules'])
            ->with('success', "Status validasi rule {$rule->code} diubah menjadi {$validated['approval_status']}.");
    }

    public function toggleRuleActive(Request $request, Rule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $this->kbService->toggleRuleActive($rule, (bool) $validated['is_active']);

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'rules'])
            ->with('success', "Status aktif rule {$rule->code} berhasil diperbarui.");
    }

    public function destroyRule(Rule $rule): RedirectResponse
    {
        $code = $rule->code;
        $this->kbService->deleteRule($rule);

        return redirect()
            ->route('admin.knowledge-base.index', ['tab' => 'rules'])
            ->with('success', "Rule {$code} berhasil dihapus.");
    }
}
