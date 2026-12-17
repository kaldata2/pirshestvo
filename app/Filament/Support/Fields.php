<?php

namespace App\Filament\Support;

use App\Support\Lang;
use App\Support\Money;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/** Общи полета за админ панела. */
class Fields
{
    /**
     * Поле с превод: раздел за всеки език (с флагче). Задължителен е само основният език;
     * празен превод показва текста на основния език.
     *
     * @param  array<string, array{0: string, 1: string}>  $fields  ключ => [етикет, 'text'|'textarea']
     */
    public static function translated(string $id, array $fields): Tabs
    {
        $tabs = [];
        foreach (Lang::all() as $code => $lang) {
            $inputs = [];
            foreach ($fields as $key => [$label, $type]) {
                $input = $type === 'textarea'
                    ? Textarea::make("$key.$code")->rows(3)->autosize()
                    : TextInput::make("$key.$code")->maxLength(255);
                $input->label($label);
                if ($code === Lang::default() && $key === array_key_first($fields)) {
                    $input->required();
                }
                $inputs[] = $input;
            }
            $tabs[] = Tab::make($lang['name'])->key("$id-$code")->schema($inputs);
        }

        return Tabs::make($id)->tabs($tabs)->contained(false);
    }

    /** Сума в евро в полето, в центове в базата. */
    public static function money(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->suffix('€')
            ->inputMode('decimal')
            ->formatStateUsing(fn ($state) => $state === null ? null : rtrim(rtrim(number_format($state / 100, 2, ',', ''), '0'), ','))
            ->dehydrateStateUsing(fn ($state) => Money::toCents($state));
    }

    /** Папка за качване по дата: products/2026/12/17. */
    public static function datedDir(string $base): \Closure
    {
        return fn () => $base.'/'.now()->format('Y/m/d');
    }
}
