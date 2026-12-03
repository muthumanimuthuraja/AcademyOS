<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\WrittenMarkSummary;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WrittenModerationController
{
    public function index(Request $request, Tenant $tenant)
    {
        $this->authorizeExam($request);

        return response()->view('exams.written-moderation', compact('tenant'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, Tenant $tenant, WrittenMarkSummary $ledger)
    {
        $this->authorizeExam($request);
        $data = $request->validate([
            'reference' => 'required|string|max:120',
            'paper_version' => 'required|string|max:80',
            'rubric_version' => 'required|string|max:80',
            'maximum' => 'required|string|max:16',
            'rubric_approved' => 'sometimes|accepted',
            'paper_hold' => 'nullable|string|max:500',
            'sections' => 'required|array|max:12',
            'sections.*' => 'array:code,maximum,hold',
            'sections.*.code' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,12}\z/', 'distinct:ignore_case'],
            'sections.*.maximum' => 'required|string|max:16',
            'sections.*.hold' => 'nullable|string|max:500',
            'items' => 'required|array|max:100',
            'items.*' => 'array:section,question,maximum,status,award,evidence,reason',
            'items.*.section' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,12}\z/'],
            'items.*.question' => ['required', 'string', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]{0,23}\z/'],
            'items.*.maximum' => 'required|string|max:16',
            'items.*.status' => 'required|in:confirmed,proposed,pending',
            'items.*.award' => 'nullable|string|max:16',
            'items.*.evidence' => 'nullable|string|max:500',
            'items.*.reason' => 'nullable|string|max:500',
        ]);

        $maximum = $this->units($data['maximum'], 'maximum');
        $sections = [];
        foreach ($data['sections'] as $index => $section) {
            $sections[strtoupper($section['code'])] = [
                'maximum' => $this->units($section['maximum'], "sections.$index.maximum"),
                'items' => [],
                'hold' => $section['hold'] ?? null,
            ];
        }

        $awards = [];
        foreach ($data['items'] as $index => $item) {
            $section = strtoupper($item['section']);
            if (!isset($sections[$section])) {
                throw ValidationException::withMessages(["items.$index.section" => "Add section $section before assigning questions to it."]);
            }

            $question = strtoupper($item['question']);
            $id = "$section/$question";
            if (isset($awards[$id])) {
                throw ValidationException::withMessages(["items.$index.question" => "Question $id appears more than once."]);
            }

            $sections[$section]['items'][$id] = $this->units($item['maximum'], "items.$index.maximum");
            if ($item['status'] === 'pending') {
                if (isset($item['award'])) {
                    throw ValidationException::withMessages(["items.$index.award" => "Clear the award on pending question $id."]);
                }
                $awards[$id] = ['status' => 'pending', 'reason' => $item['reason'] ?? ''];

                continue;
            }

            if (!isset($item['award'], $item['evidence'])) {
                throw ValidationException::withMessages(["items.$index.award" => "Enter both marks and an evidence reference for $id."]);
            }
            $awards[$id] = [
                'status' => $item['status'],
                'units' => $this->units($item['award'], "items.$index.award"),
                'evidence' => $item['evidence'],
            ];
        }

        try {
            $summary = $ledger->summarize(
                $maximum, $sections, $awards, isset($data['rubric_approved']),
                isset($data['paper_hold']) ? [$data['paper_hold']] : [],
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['items' => $exception->getMessage()]);
        }

        return response()->view('exams.written-moderation', compact('tenant', 'data', 'summary'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function units(string $value, string $field): int
    {
        $scale = WrittenMarkSummary::UNITS_PER_MARK;
        if (preg_match('/\A([0-9]{1,4})(?:\.([0-9]{1,2}))?\z/', $value, $decimal)) {
            $denominator = isset($decimal[2]) ? 10 ** strlen($decimal[2]) : 1;
            $numerator = (int) $decimal[1] * $denominator + (int) ($decimal[2] ?? 0);
        } elseif (preg_match('/\A([0-9]{1,5})\/([1-9][0-9]?)\z/', $value, $fraction)) {
            $numerator = (int) $fraction[1];
            $denominator = (int) $fraction[2];
        } else {
            throw ValidationException::withMessages([$field => 'Use whole marks, a decimal such as 0.5, or a fraction such as 2/3.']);
        }

        if (($numerator * $scale) % $denominator !== 0) {
            throw ValidationException::withMessages([$field => 'Use a fraction that the mark scale can represent exactly, such as 1/2, 1/3 or 1/4.']);
        }

        return intdiv($numerator * $scale, $denominator);
    }

    private function authorizeExam(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('tenantMembership')->role, ['owner', 'org_admin'], true), 403);
    }
}
