@php
    /** @var \App\Models\ActivityLog $log */
    $properties = $log->properties ?? [];
    $old = is_array($properties['old'] ?? null) ? $properties['old'] : [];
    $new = is_array($properties['new'] ?? null) ? $properties['new'] : [];
    $other = \Illuminate\Support\Arr::except($properties, ['old', 'new']);
    $attributes = array_values(array_unique([...array_keys($old), ...array_keys($new)]));
    $show = fn (mixed $value): string => match (true) {
        $value === null => '—',
        is_bool($value) => $value ? 'Yes' : 'No',
        is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        default => (string) $value,
    };
@endphp

<div class="space-y-6 text-sm">
    <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
        <div><dt class="text-gray-500 dark:text-gray-400">When</dt><dd>{{ $log->created_at?->format('d M Y, h:i:s A') }}</dd></div>
        <div><dt class="text-gray-500 dark:text-gray-400">Staff</dt><dd>{{ $log->user?->name ?? 'System / customer' }}</dd></div>
        <div><dt class="text-gray-500 dark:text-gray-400">Action</dt><dd class="font-mono text-xs">{{ $log->action }}</dd></div>
        <div><dt class="text-gray-500 dark:text-gray-400">Record</dt><dd>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</dd></div>
        <div><dt class="text-gray-500 dark:text-gray-400">IP address</dt><dd>{{ $log->ip_address ?? '—' }}</dd></div>
        <div><dt class="text-gray-500 dark:text-gray-400">Device</dt><dd class="break-words">{{ $log->user_agent ?? '—' }}</dd></div>
    </dl>

    @if ($attributes !== [])
        <div class="overflow-x-auto">
            <table class="w-full text-start">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-2 pe-4 text-start font-medium">Field</th>
                        <th class="py-2 pe-4 text-start font-medium">Before</th>
                        <th class="py-2 text-start font-medium">After</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($attributes as $attribute)
                        <tr class="border-b border-gray-100 align-top last:border-0 dark:border-white/5">
                            <td class="py-2 pe-4 font-medium">{{ \Illuminate\Support\Str::headline($attribute) }}</td>
                            <td class="py-2 pe-4 whitespace-pre-wrap break-words text-danger-600 dark:text-danger-400">{{ array_key_exists($attribute, $old) ? $show($old[$attribute]) : '—' }}</td>
                            <td class="py-2 whitespace-pre-wrap break-words text-success-600 dark:text-success-400">{{ array_key_exists($attribute, $new) ? $show($new[$attribute]) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($other !== [])
        <div>
            <p class="mb-2 text-gray-500 dark:text-gray-400">Details</p>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
                @foreach ($other as $key => $value)
                    <div><dt class="text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::headline((string) $key) }}</dt><dd class="whitespace-pre-wrap break-words">{{ $show($value) }}</dd></div>
                @endforeach
            </dl>
        </div>
    @endif
</div>
