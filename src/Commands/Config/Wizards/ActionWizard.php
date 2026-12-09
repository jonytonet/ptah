<?php

namespace Ptah\Commands\Config\Wizards;

use Illuminate\Console\Command;
use Ptah\Enums\CrudConfigEnums;

class ActionWizard
{
    protected Command $command;

    public function __construct(Command $command)
    {
        $this->command = $command;
    }

    /**
     * Run interactive wizard to configure an action
     */
    public function run(?array $existingAction = null): ?array
    {
        $this->command->info('=== Action Configuration Wizard ===');
        $this->command->newLine();

        $name = $this->command->ask('Action name (e.g., approve, reject)', $existingAction['actionName'] ?? null);

        if (! $name) {
            $this->command->warn('Action name is required.');

            return null;
        }

        $label = $this->command->ask('Action label', $existingAction['actionLabel'] ?? ucfirst($name));

        $type = $this->command->choice(
            'Action type',
            CrudConfigEnums::ACTION_TYPES,
            $existingAction['actionType'] ?? 'livewire'
        );

        $value = $this->command->ask(
            'Action value (method name, URL, or JavaScript)',
            $existingAction['actionValue'] ?? $name
        );

        $icon = $this->command->ask('Icon class (e.g., bx-check, fa-check)', $existingAction['actionIcon'] ?? '');

        $color = $this->command->choice(
            'Button color',
            CrudConfigEnums::ACTION_COLORS,
            $existingAction['actionColor'] ?? 'primary'
        );

        $confirm = $this->command->confirm('Require confirmation?', $existingAction['actionConfirm'] ?? false);
        $confirmMessage = '';

        if ($confirm) {
            $confirmMessage = $this->command->ask(
                'Confirmation message',
                $existingAction['actionConfirmMessage'] ?? "Are you sure you want to {$name}?"
            );
        }

        $permission = $this->command->ask('Required permission (optional)', $existingAction['actionPermission'] ?? '');

        // actionVisibleWhen (1.70.0): "status in pending|partial; total > 0", or "@App\Class".
        $visible = (string) $this->command->ask(
            'Show only when (e.g. "status in pending|partial; total > 0" or "@App\\CrudActions\\CanSettle"; blank = always)',
            self::describeVisibleWhen($existingAction['actionVisibleWhen'] ?? null)
        );
        $visibleWhen = self::parseVisibleWhen($visible);
        $whenHidden = $visibleWhen === null ? 'hide' : $this->command->choice(
            'When it does not apply',
            ['hide', 'disable'],
            $existingAction['actionWhenHidden'] ?? 'hide'
        );
        $reason = $whenHidden === 'disable'
            ? (string) $this->command->ask('Disabled reason (tooltip, optional)', $existingAction['actionDisabledReason'] ?? '')
            : '';

        $action = [
            'actionName' => $name,
            'actionLabel' => $label,
            'actionType' => $type,
            'actionValue' => $value,
            'actionIcon' => $icon,
            'actionColor' => $color,
            'actionConfirm' => $confirm,
            'actionConfirmMessage' => $confirmMessage,
            'actionPermission' => $permission,
        ];
        if ($visibleWhen !== null) {
            $action['actionVisibleWhen'] = $visibleWhen;
            if ($whenHidden === 'disable') {
                $action['actionWhenHidden'] = 'disable';
                if (trim($reason) !== '') {
                    $action['actionDisabledReason'] = trim($reason);
                }
            }
        }

        $this->previewAction($action);

        if (! $this->command->confirm('Save this action?', true)) {
            return $this->run($action);
        }

        return $action;
    }

    /**
     * "status in pending|partial; total > 0" → the rule list; "@App\X" stays
     * the class; blank → null. A part that does not read as
     * "field condition value" is skipped.
     *
     * @return string|list<array{field: string, condition: string, value: mixed}>|null
     */
    public static function parseVisibleWhen(string $text): string|array|null
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }
        if (str_starts_with($text, '@')) {
            return $text;
        }

        $rules = [];
        foreach (explode(';', $text) as $part) {
            if (! preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s+(not in|in|==|!=|>=|<=|>|<)\s*(.*?)\s*$/i', $part, $m)) {
                continue;
            }
            $condition = strtolower($m[2]);
            $rules[] = [
                'field' => $m[1],
                'condition' => $condition,
                'value' => in_array($condition, ['in', 'not in'], true)
                    ? array_values(array_filter(array_map('trim', explode('|', $m[3])), fn ($v) => $v !== ''))
                    : $m[3],
            ];
        }

        return $rules === [] ? null : $rules;
    }

    /** The wizard's text form of an `actionVisibleWhen` (the default answer). */
    public static function describeVisibleWhen(mixed $when): string
    {
        if (is_string($when)) {
            return $when;
        }
        if (! is_array($when)) {
            return '';
        }

        return implode('; ', array_map(
            fn ($r) => is_array($r) ? trim(($r['field'] ?? '').' '.($r['condition'] ?? '==').' '.(is_array($r['value'] ?? null) ? implode('|', $r['value']) : (string) ($r['value'] ?? ''))) : '',
            array_is_list($when) ? $when : [$when]
        ));
    }

    /**
     * Preview action configuration
     */
    protected function previewAction(array $action): void
    {
        $this->command->newLine();
        $this->command->info('=== Action Preview ===');
        $this->command->table(
            ['Property', 'Value'],
            collect($action)->map(fn ($value, $key) => [
                $key,
                is_bool($value) ? ($value ? 'true' : 'false') : $value,
            ])->toArray()
        );
        $this->command->newLine();
    }
}
