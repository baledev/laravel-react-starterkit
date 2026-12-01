<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuditLogIndexRequest;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Show the changes made to accounts and roles, newest first.
     */
    public function index(AuditLogIndexRequest $request): Response
    {
        $search = $request->search();
        $events = $request->selected('event');

        return Inertia::render('admin/audit-log/index', [
            'logs' => AuditLog::query()
                ->when($search !== '', fn (Builder $query) => $query->whereAny(
                    ['actor_name', 'actor_email', 'subject_label'],
                    'ilike',
                    $request->searchPattern(),
                ))
                ->when($events !== [], fn (Builder $query) => $query->whereIn('event', $events))
                ->orderBy($request->sortColumn(), $request->sortDirection())
                ->orderBy('id', $request->sortDirection())
                ->simplePaginate($request->perPage())
                ->withQueryString()
                ->through(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'createdAt' => $log->created_at->toIso8601String(),
                    'event' => $log->event->label(),
                    'actor' => $log->actor_id === null
                        ? null
                        : ['name' => $log->actor_name, 'email' => $log->actor_email],
                    'subject' => ['type' => $log->subject_type, 'label' => $log->subject_label],
                    'changes' => $this->changes($log),
                    'ipAddress' => $log->ip_address,
                ]),
            'query' => $request->tableState(),
            'events' => array_map(
                fn (AuditEvent $event): array => ['value' => $event->value, 'label' => $event->label()],
                AuditEvent::cases(),
            ),
        ]);
    }

    /**
     * Get the old and new value of everything a record changed.
     *
     * @return list<array{field: string, old: string|null, new: string|null}>
     */
    private function changes(AuditLog $log): array
    {
        $changes = [];
        $text = fn (string|array|null $value): ?string => is_array($value) ? implode(', ', $value) : $value;

        foreach ($log->changes ?? [] as $field => $change) {
            $changes[] = ['field' => $field, 'old' => $text($change['old']), 'new' => $text($change['new'])];
        }

        return $changes;
    }
}
