@php
    // Presentation only: never rewrite session/error bags, enum values or API responses.
    $source = is_scalar($message ?? null) || ($message ?? null) instanceof \Stringable ? (string) $message : '';
    $monitoringScope = $monitoringPresentation ?? request()->routeIs('portal.monitoring.*');
    $presented = $source;
    $recognized = false;
    $technicalCode = null;
    if ($monitoringScope) {
        $exactMessages = [
            'Збережено. Нове спостереження починається UNKNOWN.' => 'saved',
            'Ліміт ручних перевірок досягнуто.' => 'manual_cap',
            'Monitoring Settings збережено.' => 'settings_saved',
            'Credentials revoked.' => 'revoked',
            'Primary slot тільки HTTP.' => 'primary_http',
            'Тип і slot незмінні. Створіть інший Monitor.' => 'immutable_type',
            'Потрібен активний Admin/PM із підключеним Access-ботом.' => 'recipient_eligibility',
            'Critical має бути менше Warning.' => 'ssl_threshold',
        ];
        if (isset($exactMessages[$source])) {
            $presented = __('portal.monitoring.messages.'.$exactMessages[$source]);
            $recognized = true;
        } elseif (preg_match('/\AManual: (UP|[a-z_]+)( \(quota: detail не збережено\))?\z/u', $source, $manualParts) === 1
            && ($manualParts[1] === 'UP' || \Illuminate\Support\Facades\Lang::has('portal.monitoring.causes.'.$manualParts[1]))) {
            $technicalCode = $manualParts[1];
            $result = $technicalCode === 'UP' ? __('portal.monitoring.status.up') : __('portal.monitoring.causes.'.$technicalCode);
            $presented = __('portal.monitoring.messages.manual_result', ['result' => $result]);
            if (! empty($manualParts[2])) {
                $presented .= ' '.__('portal.monitoring.messages.detail_quota');
            }
            $recognized = true;
        } else {
            // Supported Laravel templates are anchored; attributes must be in this module's allowlist.
            $templates = [
                ['~\AThe (?<attribute>.+) field is required\.\z~u', 'required'],
                ['~\AThe (?<attribute>.+) field must be present\.\z~u', 'present'],
                ['~\AThe selected (?<attribute>.+) is invalid\.\z~u', 'invalid'],
                ['~\AThe (?<attribute>.+) field must be an integer\.\z~u', 'integer'],
                ['~\AThe (?<attribute>.+) field must be true or false\.\z~u', 'boolean'],
                ['~\AThe (?<attribute>.+) field must be a string\.\z~u', 'string'],
                ['~\AThe (?<attribute>.+) field must be an array\.\z~u', 'array'],
                ['~\AThe (?<attribute>.+) field must be a valid URL\.\z~u', 'url'],
                ['~\AThe (?<attribute>.+) field format is invalid\.\z~u', 'format'],
                ['~\AThe (?<attribute>.+) field has a duplicate value\.\z~u', 'distinct'],
                ['~\AThe (?<attribute>.+) field must be between (?<min>[0-9]+) and (?<max>[0-9]+)\.\z~u', 'between'],
                ['~\AThe (?<attribute>.+) field must not be greater than (?<max>[0-9]+) characters\.\z~u', 'max_string'],
                ['~\AThe (?<attribute>.+) field must not have more than (?<max>[0-9]+) items\.\z~u', 'max_array'],
                ['~\AThe (?<attribute>.+) field must not be greater than (?<max>[0-9]+)\.\z~u', 'max_numeric'],
                ['~\AThe (?<attribute>.+) field must have at least (?<min>[0-9]+) items\.\z~u', 'min_array'],
            ];
            $attributes = __('portal.monitoring.attributes');
            foreach ($templates as [$template, $translation]) {
                if (preg_match($template, $source, $parts) !== 1) {
                    continue;
                }
                $attributeKey = str_replace(' ', '_', $parts['attribute']);
                $attributeKey = str_starts_with($attributeKey, 'config.') ? substr($attributeKey, 7) : $attributeKey;
                $position = null;
                if (preg_match('/\A(recipient_ids|status_codes)\.([0-9]+)\z/', $attributeKey, $itemParts) === 1) {
                    $attributeKey = $itemParts[1];
                    $position = (int) $itemParts[2] + 1;
                }
                if (! is_array($attributes) || ! isset($attributes[$attributeKey])) {
                    continue;
                }
                $caption = $attributes[$attributeKey];
                if ($position !== null) {
                    $caption = __('portal.monitoring.validation.item', ['attribute' => $caption, 'position' => $position]);
                }
                $presented = __('portal.monitoring.validation.'.$translation, [
                    'attribute' => $caption, 'min' => $parts['min'] ?? '', 'max' => $parts['max'] ?? '',
                ]);
                $recognized = true;
                break;
            }
        }
    }
@endphp
@if($monitoringScope && ! $recognized && $source !== '')
    <span class="portal-message-original">{{ __('portal.monitoring.messages.original') }}: {{ $source }}</span>
@else
    <span>{{ $presented }}</span>@if($technicalCode !== null) <code>{{ $technicalCode }}</code>@endif
@endif
