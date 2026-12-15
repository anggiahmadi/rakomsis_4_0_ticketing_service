<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponser;
use App\Traits\ConsumesExternalService;
use App\Traits\FileHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class TicketingRequest extends FormRequest
{
    use FileHelper, ConsumesExternalService, ApiResponser;

    public string $baseUri;

    public string $secret;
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
        $rules = [
            'tenant_id' => 'required|integer',
            'asset_type_id' => 'nullable|integer',
            'asset_id' => 'nullable|integer',
            'division_id' => ['nullable', 'integer', Rule::requiredIf(fn () => $this->input('created_to') === 'employee' && !$this->filled('employee_id'))],
            'location_id' => 'nullable|integer',
            'warehouse_id' => 'nullable|integer',
            'floor_id' => 'nullable|integer',
            'room_id' => 'nullable|integer',
            'receive_order_id' => 'nullable|integer',
            'customer_id' => ['nullable', 'integer', 'required_if:created_from,customer', 'required_if:created_to,customer'],
            'employee_id' => ['nullable', 'integer', Rule::requiredIf(fn () => $this->input('created_from') === 'employee' || ($this->input('created_to') === 'employee' && !$this->filled('division_id')))],
            'vendor_id' => ['nullable', 'integer', 'required_if:created_from,vendor', 'required_if:created_to,vendor'],
            'previous_id' => 'nullable|integer',
            'created_from' => 'required|in:customer,employee,vendor',
            'created_to' => 'required|in:customer,employee,vendor|different:created_from',
            'allotment' => 'required|in:location,floor,room,asset,receive_order',
            'status' => 'required|in:open,on progress,resolved,closed,pending,rejected',
            'is_reopen' => 'boolean',
            'code' => $this->isMethod('POST') && $this->hasGenerator() ? 'nullable|string' : 'required|string',
            'source' => 'nullable|string',
            'subject' => 'required|string',
            'desc' => 'required|string',
            'picture_1' => 'nullable|string',
            'picture_2' => 'nullable|string',
            'picture_3' => 'nullable|string',
            'timezone' => 'required|string',
            'rating' => 'nullable|numeric',
            'feedback' => 'nullable|string',
            'is_finish' => 'boolean',
            'total_reopen' => 'integer',
            'rejected_reason' => 'nullable|string',
            'problem_ticketing' => 'required|array',
        ];

        return $rules;
    }

    private function hasGenerator(): bool
    {
        return is_numeric($this->input('tenant_id'))
            && Controller::hasCustomCodeGenerator('ticketings', (int) $this->input('tenant_id'), $this);
    }

    public function store()
    {
        $this->validate([
            'code' => Rule::unique('ticketings')->where('tenant_id', $this->tenant_id),
        ]);

        DB::beginTransaction();

        try {
            if (!empty($this->picture_1) && $this->checkBase64($this->picture_1)) {
                $this->baseUri = config('services.files.base_uri');

                $this->secret = config('services.files.secret');

                $uploadFiles = [
                    "file_base64" => $this->picture_1,
                    "file_purpose" => "ticketing",
                    "tenant_id" => $this->tenant_id
                ];

                $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

                if ($returnRequest->status_code === 201) {
                    $picturePath = $returnRequest->data;

                    $this->merge(['picture_1' => $picturePath->data]);
                } else {
                    $this->merge(['picture_1' => null]);

                    Log::error($returnRequest->data->message);

                    return $this->errorResponse($returnRequest->data->message, $returnRequest->status_code);
                }
            }

            if (!empty($this->picture_2) && $this->checkBase64($this->picture_2)) {
                $this->baseUri = config('services.files.base_uri');

                $this->secret = config('services.files.secret');

                $uploadFiles = [
                    "file_base64" => $this->picture_2,
                    "file_purpose" => "ticketing",
                    "tenant_id" => $this->tenant_id
                ];

                $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

                if ($returnRequest->status_code === 201) {
                    $picturePath = $returnRequest->data;
                    $this->merge(['picture_2' => $picturePath->data]);
                } else {
                    $this->merge(['picture_2' => null]);
                    Log::error($returnRequest->data->message);
                    return $this->errorResponse($returnRequest->data->message, $returnRequest->status_code);
                }
            }

            if (!empty($this->picture_3) && $this->checkBase64($this->picture_3)) {
                $this->baseUri = config('services.files.base_uri');

                $this->secret = config('services.files.secret');

                $uploadFiles = [
                    "file_base64" => $this->picture_3,
                    "file_purpose" => "ticketing",
                    "tenant_id" => $this->tenant_id
                ];

                $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

                if ($returnRequest->status_code === 201) {
                    $picturePath = $returnRequest->data;
                    $this->merge(['picture_3' => $picturePath->data]);
                } else {
                    $this->merge(['picture_3' => null]);
                    Log::error($returnRequest->data->message);
                    return $this->errorResponse($returnRequest->data->message, $returnRequest->status_code);
                }
            }

            $ticketing = Controller::createWithGeneratedCode(\App\Models\Ticketing::class, $this->all(), 'TCK', $this);

            $problemTicketing = $this->input('problem_ticketing', []);

            $ticketing->problems()->sync($problemTicketing);

            \App\Services\TicketingEventPublisher::publish('ticketing.created', $ticketing->load('problems')->toArray());

            DB::commit();

            return $this->successResponse($ticketing, 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }

    public function update(\App\Models\Ticketing $ticketing)
    {
        $this->validate([
            'code' => Rule::unique('ticketings')->where('tenant_id', $this->tenant_id)->ignore($ticketing->id),
        ]);

        DB::beginTransaction();

        try {
            if (!empty($this->picture_1) && $this->checkBase64($this->picture_1)) {
                $this->baseUri = config('services.files.base_uri');

                $this->secret = config('services.files.secret');

                $uploadFiles = [
                    "file_base64" => $this->picture_1,
                    "file_purpose" => "ticketing",
                    "tenant_id" => $this->tenant_id,
                    "exising_file" => ($ticketing->picture_1 != null) ? $ticketing->picture_1 : ""
                ];

                $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

                if ($returnRequest->status_code === 201) {
                    $picturePath = $returnRequest->data;

                    $this->merge(['picture_1' => $picturePath->data]);
                } else {
                    $this->merge(['picture_1' => null]);

                    Log::error($returnRequest->data->message);

                    return $this->errorResponse($returnRequest->data->message, $returnRequest->status_code);
                }
            }

            if (!empty($this->picture_2) && $this->checkBase64($this->picture_2)) {
                $this->baseUri = config('services.files.base_uri');

                $this->secret = config('services.files.secret');

                $uploadFiles = [
                    "file_base64" => $this->picture_2,
                    "file_purpose" => "ticketing",
                    "tenant_id" => $this->tenant_id,
                    "exising_file" => ($ticketing->picture_2 != null) ? $ticketing->picture_2 : ""
                ];

                $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

                if ($returnRequest->status_code === 201) {
                    $picturePath = $returnRequest->data;
                    $this->merge(['picture_2' => $picturePath->data]);
                } else {
                    $this->merge(['picture_2' => null]);
                    Log::error($returnRequest->data->message);
                    return $this->errorResponse($returnRequest->data->message, $returnRequest->status_code);
                }
            }

            if (!empty($this->picture_3) && $this->checkBase64($this->picture_3)) {
                $this->baseUri = config('services.files.base_uri');

                $this->secret = config('services.files.secret');

                $uploadFiles = [
                    "file_base64" => $this->picture_3,
                    "file_purpose" => "ticketing",
                    "tenant_id" => $this->tenant_id,
                    "exising_file" => ($ticketing->picture_3 != null) ? $ticketing->picture_3 : ""
                ];

                $returnRequest = (object) $this->performRequest('POST', '/api/uploads', $uploadFiles);

                if ($returnRequest->status_code === 201) {
                    $picturePath = $returnRequest->data;
                    $this->merge(['picture_3' => $picturePath->data]);
                } else {
                    $this->merge(['picture_3' => null]);
                    Log::error($returnRequest->data->message);
                    return $this->errorResponse($returnRequest->data->message, $returnRequest->status_code);
                }
            }

            $wasResolved = $ticketing->status === 'resolved';

            $ticketing->update($this->all());

            $problemTicketing = $this->input('problem_ticketing', []);

            $ticketing->problems()->sync($problemTicketing);

            if (!$wasResolved && $ticketing->status === 'resolved') {
                \App\Services\TicketingEventPublisher::publish('ticketing.resolved', $ticketing->load('problems')->toArray());
            }

            DB::commit();

            return $this->successResponse($ticketing, 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }
}
