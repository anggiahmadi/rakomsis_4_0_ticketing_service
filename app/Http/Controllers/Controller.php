<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

abstract class Controller
{
    private const SEQUENCE_TOKENS = [
        '#seq_rep_in_year',
        '#seq_rep_in_year_with_4_digits',
        '#seq_rep_in_year_with_5_digits',
        '#seq_rep_in_year_with_6_digits',
    ];

    public function getPerPage($page = 10)
    {
        return $page;
    }

    public static function countLastNumberOfTable($table_name, $tenantId, $request, bool $lock = false)
    {
        $scope = ['tenant_id' => $tenantId] + self::numberingScope($table_name, $request);
        $counterQuery = DB::table('custom_last_numbers')->where($scope);
        $counter = ($lock ? $counterQuery->lockForUpdate() : $counterQuery)->first();

        if ($counter && $counter->synchronized_at !== null) {
            return (int) $counter->last_number;
        }

        $query = DB::table($table_name)->where('tenant_id', $tenantId)
            ->where('created_at', '>=', now()->startOfYear())
            ->where('created_at', '<', now()->addYear()->startOfYear());

        if ($scope['location_id'] !== 0) {
            $query->where('location_id', $scope['location_id']);
        }

        $count = 0;
        $highest = 0;
        $generator = self::customGenerator($table_name, $tenantId, $request, $lock);
        $pattern = $generator ? self::sequencePattern($generator->code_format) : null;
        if ($lock) {
            $query->lockForUpdate();
        }
        foreach ($query->select('code')->cursor() as $row) {
            $count++;
            if ($pattern && preg_match($pattern, $row->code, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return max($counter ? (int) $counter->last_number : 0, $count, $highest);
    }

    private static function numberingOption(Request $request, string $name): bool
    {
        $formats = $request->input('numbering_format');
        if (is_string($formats)) {
            $formats = json_decode($formats, true, 512, JSON_THROW_ON_ERROR);
        }
        if ($formats !== null && !is_array($formats)) {
            throw new RuntimeException('The numbering format must be an array.');
        }
        foreach ($formats ?? [] as $format) {
            if (($format['name'] ?? null) === $name) {
                $value = filter_var($format['value'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($value === null) {
                    throw new RuntimeException("Invalid value for numbering option $name.");
                }
                return $value;
            }
        }
        return false;
    }

    private static function sequencePattern(string $format): ?string
    {
        $pattern = '';
        $hasSequence = false;
        foreach (explode(' ', trim($format)) as $part) {
            if (in_array($part, self::SEQUENCE_TOKENS, true)) {
                $pattern .= $hasSequence ? '(?:\d+)' : '(\d+)';
                $hasSequence = true;
            } elseif ($part === '#year') {
                $pattern .= now()->format('Y');
            } elseif ($part === '#year_2_digits') {
                $pattern .= now()->format('y');
            } elseif (str_starts_with($part, '#')) {
                $pattern .= '.*?';
            } else {
                $pattern .= preg_quote($part, '~');
            }
        }
        return $hasSequence ? '~^'.$pattern.'$~' : null;
    }

    private static function numberingScope($table, Request $request): array
    {
        $locationId = 0;
        if (self::numberingOption($request, 'checking_location')) {
            $locationId = $request->input('location_id');
            if (!is_numeric($locationId) || (int) $locationId < 1) {
                throw ValidationException::withMessages(['location_id' => "A location_id is required for $table numbering."]);
            }
            $locationId = (int) $locationId;
        }

        return [
            'location_id' => $locationId,
            'table_name' => $table,
            'year' => now()->year,
        ];
    }

    private static function customGenerator($table, $tenantId, Request $request, bool $lock = false)
    {
        $query = DB::table('custom_code_generators')->where('tenant_id', $tenantId)
            ->where('table_name', $table);
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    public static function hasCustomCodeGenerator($table, $tenantId, Request $request): bool
    {
        return self::customGenerator($table, $tenantId, $request) !== null;
    }

    public static function createWithGeneratedCode(string $modelClass, array $attributes, string $prefix, ?Request $request = null): Model
    {
        return DB::transaction(function () use ($modelClass, $attributes, $prefix, $request) {
            $table = (new $modelClass)->getTable();
            $tenantId = $attributes['tenant_id'];
            $context = new Request(array_merge($request ? $request->all() : [], $attributes));
            $generator = self::customGenerator($table, $tenantId, $context, true);

            if ($generator) {
                $context->merge(['numbering_format' => $generator->numbering_format]);
                $scope = ['tenant_id' => $tenantId] + self::numberingScope($table, $context);
                $lastNumber = self::countLastNumberOfTable($table, $tenantId, $context, true);
                [$attributes['code'], $number] = self::generateCustomFormatCode($generator, $table, $prefix, $tenantId, $context, $lastNumber, true);

                $counter = DB::table('custom_last_numbers')->where($scope);
                if ($counter->lockForUpdate()->first()) {
                    $counter->update(['last_number' => $number, 'type' => $generator->type, 'synchronized_at' => now(), 'updated_at' => now()]);
                } else {
                    DB::table('custom_last_numbers')->insert($scope + [
                        'last_number' => $number,
                        'type' => $generator->type,
                        'synchronized_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            return $modelClass::create($attributes);
        });
    }

    /**
     * Previews the next code without reserving it; the final code is assigned on insertion.
     */
    public static function getMasterCode(string $table_name, string $prefix_name, int $tenantId, $request = null)
    {
        $request = $request ? clone $request : new Request;
        $generator = self::customGenerator($table_name, $tenantId, $request);
        if (!$generator) {
            return self::generateDefaultFormatCode($table_name, $prefix_name, $tenantId);
        }

        $request->merge(['numbering_format' => $generator->numbering_format]);
        $lastNumber = self::countLastNumberOfTable($table_name, $tenantId, $request);

        return self::generateCustomFormatCode($generator, $table_name, $prefix_name, $tenantId, $request, $lastNumber)[0];
    }

    private static function generateCustomFormatCode($generator, $table, $prefix, $tenantId, Request $request, int $lastNumber, bool $lock = false): array
    {
        $parts = explode(' ', trim($generator->code_format));
        if (!array_intersect($parts, self::SEQUENCE_TOKENS)) {
            throw new RuntimeException("The code format for $table must contain a yearly sequence.");
        }

        $offset = 0;
        do {
            $code = '';
            foreach ($parts as $part) {
                $code .= str_starts_with($part, '#')
                    ? self::generateVariableFormatCode(substr($part, 1), $table, $prefix, $offset, $request, $lastNumber)
                    : $part;
            }
            $existing = DB::table($table)->where('tenant_id', $tenantId)->where('code', $code);
            $exists = $lock ? $existing->lockForUpdate()->first(['id']) !== null : $existing->exists();
            $offset++;
        } while ($exists);

        return [$code, $lastNumber + $offset];
    }

    private static function generateDefaultFormatCode(string $table_name, string $prefix_name, int $tenantId): string
    {
        $sequence = DB::table($table_name)->where('tenant_id', $tenantId)->count() + 1;

        while (DB::table($table_name)->where('code', $prefix_name . '-' . $sequence)->where('tenant_id', $tenantId)->exists()) {
            $sequence++;
        }

        return $prefix_name . '-' . $sequence;
    }

    private static function generateVariableFormatCode(string $var, string $table_name, string $prefix_name, int $plusOnSeq, Request $request, int $lastNumber)
    {
        switch ($var) {
            case 'date':
                return now()->format('d');
            case 'employee_code':
            case 'location_code':
            case 'product_category_code':
            case 'product_code':
            case 'tenant_code':
                return self::requiredCodeVariable($request, $var, $table_name);
            case 'is_renewal':
                return $request->is_renewal ? 'RN-' : 'N-';
            case 'month':
                return now()->format('m');
            case 'month_in_romawi':
                return ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][(int) now()->format('n') - 1];
            case 'prefix':
                return $prefix_name;
            case 'seq_rep_in_year_with_4_digits':
                return self::getDigitsInNumber(1 + $lastNumber + $plusOnSeq);
            case 'seq_rep_in_year_with_5_digits':
                return self::getDigitsInNumber(1 + $lastNumber + $plusOnSeq, 5);
            case 'seq_rep_in_year_with_6_digits':
                return self::getDigitsInNumber(1 + $lastNumber + $plusOnSeq, 6);
            case 'seq_rep_in_year':
                return 1 + $lastNumber + $plusOnSeq;
            case 'year':
                return now()->format('Y');
            case 'year_2_digits':
                return now()->format('y');
            default:
                throw new RuntimeException("Unknown code variable $var for $table_name.");
        }
    }

    private static function requiredCodeVariable(Request $request, string $name, string $table): string
    {
        if (!$request->filled($name)) {
            throw ValidationException::withMessages([$name => "A $name is required for $table numbering."]);
        }

        return (string) $request->input($name);
    }

    public static function getDigitsInNumber($number, $totalNumber = 4)
    {
        return str_pad((string) $number, $totalNumber, '0', STR_PAD_LEFT);
    }
}
