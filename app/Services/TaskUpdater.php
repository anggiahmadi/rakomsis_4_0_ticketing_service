<?php

namespace App\Services;

use App\Models\Ticketing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use JsonException;

class TaskUpdater
{
    public function handle(string $payload): void
    {
        try {
            $message = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            Log::warning('Received invalid custom form update JSON.');

            return;
        }

        $source = data_get($message, 'data.source');
        if (! is_string($source) || $source === '') {
            Log::warning('Task update is missing its source.');

            return;
        }

        if ($source !== 'ticketings') {
            return;
        }

        $validator = Validator::make($message, [
            'task_id' => 'required|integer|min:1',
            'data.id' => 'required|integer|min:1|same:task_id',
            'data.tenant_id' => 'required|integer|min:1',
            'data.source_id' => 'required|integer|min:1',
            'data.form_template_id' => 'required|integer|min:1',
            'data.status' => 'required|in:open,on progress,resolved,pending,reassign',
        ]);

        if ($validator->fails()) {
            Log::warning('Received invalid task update.', [
                'fields' => array_keys($validator->errors()->messages()),
            ]);

            return;
        }

        $data = $validator->validated();

        $form = $data['data'];

        if ($form['source'] === 'ticketings') {
            $query = DB::table('ticketings')
                ->where('id', $form['source_id'])
                ->where('tenant_id', $form['tenant_id'])
                ->whereNull('deleted_at');

            switch ($form['status']) {
                case 'open':
                case 'on progress':
                case 'pending':

                    if ($query->update(['status' => $form['status']]) === 0 && ! $query->exists()) {
                        Log::warning('Task update did not match a checklist result.', [
                            'task_id' => $data['task_id'],
                            'ticketing_id' => $form['source_id'],
                            'tenant_id' => $form['tenant_id'],
                        ]);
                    }
                break;

                case 'reassign':

                    if ($query->update(['status' => 'on progress']) === 0 && ! $query->exists()) {
                        Log::warning('Task update did not match a checklist result.', [
                            'task_id' => $data['task_id'],
                            'ticketing_id' => $form['source_id'],
                            'tenant_id' => $form['tenant_id'],
                        ]);
                    }
                break;

                case 'resolved':

                    $updated = $query->update(['status' => 'resolved']);

                    if ($updated === 0 && ! $query->exists()) {
                        Log::warning('Task update did not match a checklist result.', [
                            'task_id' => $data['task_id'],
                            'ticketing_id' => $form['source_id'],
                            'tenant_id' => $form['tenant_id'],
                        ]);
                    }

                    if ($updated > 0) {
                        $ticketing = Ticketing::with('problems')->find($form['source_id']);

                        if ($ticketing) {
                            TicketingEventPublisher::publish('ticketing.resolved', $ticketing->toArray());
                        }
                    }
                break;
            }
        }
    }
}
