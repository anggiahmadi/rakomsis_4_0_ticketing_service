<?php

namespace App\Http\Requests;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use App\Traits\ConsumesExternalService;
use App\Traits\FileHelper;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class ProblemRequest extends FormRequest
{
    use FileHelper, ConsumesExternalService;

    public $baseUri, $secret;
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer'],
            'parent_id' => ['nullable', 'exists:problems,id'],
            'division_id' => ['nullable', 'integer'],
            'code' => [$this->isMethod('POST') && $this->hasGenerator() ? 'nullable' : 'required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'desc' => ['nullable', 'string', 'max:500'],
            'picture_path' => ['nullable', 'string']
        ];
    }

    private function hasGenerator(): bool
    {
        return is_numeric($this->input('tenant_id'))
            && Controller::hasCustomCodeGenerator('problems', (int) $this->input('tenant_id'), $this);
    }

    public function store()
    {
        if (!$this->hasGenerator()) {
            $this->validate([
                'code' => Rule::unique('problems')->where('tenant_id', $this->tenant_id)
            ]);
        }

        if (!empty($this->picture_path) && $this->checkBase64($this->picture_path)) {
            $this->baseUri = config('services.files.base_uri');

            $this->secret = config('services.files.secret');

            $uploadFiles = [
                "file_base64" => $this->picture_path,
                "file_purpose" => "problem",
                "tenant_id" => $this->tenant_id
            ];

            $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

            $picturePath = $returnRequest->data;

            $this->merge(['picture_path' => $picturePath->data]);
        }

        $problem = Controller::createWithGeneratedCode(Problem::class, $this->all(), 'PRB', $this);

        return $problem;
    }

    public function update($id)
    {

        $problem = Problem::findOrFail($id);

         $this->validate([
            'code' => Rule::unique('problems')->where('tenant_id', $this->tenant_id)->ignore($problem->id)
        ]);

        if (!empty($this->picture_path) && $this->checkBase64($this->picture_path)) {
            $this->baseUri = config('services.files.base_uri');

            $this->secret = config('services.files.secret');

            $uploadFiles = [
                "file_base64" => $this->picture_path,
                "file_purpose" => "problem",
                "tenant_id" => $this->tenant_id,
                "existing_file" => ($problem->picture_path != null) ? $problem->picture_path : ""
            ];

            $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

            $picturePath = $returnRequest->data;

            $this->merge(['picture_path' => $picturePath->data]);
        }

        $problem->update($this->all());

        return $problem;
    }
}
