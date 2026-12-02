<?php

namespace App\Http\Middleware;

use App\Services\AdminAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Throwable;

class AdminAuditMiddleware
{
    public function __construct(private AdminAuditLogger $audit)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            if ($this->shouldAudit($request)) {
                $this->audit->record(
                    $request,
                    $request->route()?->getName() ?? $request->path(),
                    null,
                    $this->targetId($request),
                    'failure',
                    array_filter([
                        'exception' => class_basename($exception),
                        'target_user_ids' => $request->attributes->get('admin_audit_target_user_ids'),
                    ], fn ($value) => $value !== null)
                );
            }

            throw $exception;
        }

        if ($this->shouldAudit($request)) {
            $validationFailed = $request->hasSession() && $request->session()->has('errors');
            $this->audit->record(
                $request,
                $request->route()?->getName() ?? $request->path(),
                null,
                $this->targetId($request),
                $response->getStatusCode() < 400 && !$validationFailed ? 'success' : 'failure',
                array_filter([
                    'method' => $request->method(),
                    'status_code' => $response->getStatusCode(),
                    'submitted_fields' => array_values(array_diff(array_keys($request->all()), [
                        '_token', '_method', 'password', 'password_confirmation',
                        'current_password', 'private_key', 'secret', 'api_key',
                    ])),
                    'reason' => is_string($request->input('reason', $request->input('note')))
                        ? mb_substr($request->input('reason', $request->input('note')), 0, 300)
                        : null,
                    'target_user_ids' => $request->attributes->get('admin_audit_target_user_ids'),
                    'deleted_records' => $request->attributes->get('admin_audit_deleted_records'),
                ], fn ($value) => $value !== null)
            );
        }

        return $response;
    }

    private function shouldAudit(Request $request): bool
    {
        $routeName = (string) ($request->route()?->getName() ?? '');

        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return true;
        }

        return $routeName !== '' && (bool) preg_match(
            '/(status|ban|unban|approved|rejected|pending|balance|password|login|commission|clear|delete|bonus|withdraw)/i',
            $routeName
        );
    }

    private function targetId(Request $request): ?string
    {
        $pseudonymousTargetId = $request->attributes->get('admin_audit_target_id');
        if (is_scalar($pseudonymousTargetId)) {
            return (string) $pseudonymousTargetId;
        }

        foreach (['user', 'id', 'withdrawal', 'deposit', 'package', 'method'] as $key) {
            $value = $request->route($key);
            if (is_scalar($value)) {
                return (string) $value;
            }
        }

        return null;
    }
}
