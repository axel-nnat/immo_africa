<?php

namespace App\Http\Requests;

use App\Models\InspectionCriterion;
use App\Models\Listing;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Soumission complète d'une inspection (Tome II 2.3) : les 47 critères
 * sont notés en un seul envoi — pas de remplissage partiel, category_scores
 * est NOT NULL en base (migration Étape 0), une évaluation n'existe donc
 * qu'une fois complète.
 */
class StoreListingEvaluationRequest extends FormRequest
{
    private ?array $criterionIds = null;

    public function authorize(): bool
    {
        return $this->route('listing') instanceof Listing
            && $this->user() !== null
            && $this->user()->can('inspect', Listing::class);
    }

    public function rules(): array
    {
        return [
            'scores' => ['required', 'array', 'size:'.count($this->criterionIds())],
            'scores.*' => ['required', 'integer', 'between:0,5'],
            'risk_flags' => ['nullable', 'array'],
            'risk_flags.*.category' => ['required_with:risk_flags', Rule::in(['esthetique', 'securite'])],
            'risk_flags.*.description' => ['required_with:risk_flags', 'string', 'max:500'],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            $submitted = array_map('intval', array_keys($this->input('scores', [])));
            $expected = $this->criterionIds();

            $missing = array_diff($expected, $submitted);
            $unknown = array_diff($submitted, $expected);

            if ($missing !== []) {
                $validator->errors()->add('scores', sprintf('Il manque la note de %d critère(s).', count($missing)));
            }

            if ($unknown !== []) {
                $validator->errors()->add('scores', 'Certains identifiants de critère sont inconnus.');
            }
        });
    }

    /**
     * @return list<int>
     */
    private function criterionIds(): array
    {
        return $this->criterionIds ??= InspectionCriterion::pluck('id')->all();
    }
}
